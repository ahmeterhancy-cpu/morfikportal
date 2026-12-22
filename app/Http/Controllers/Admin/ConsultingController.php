<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Booking\CancelAppointment;
use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AvailabilityException;
use App\Models\AvailabilityRule;
use App\Models\ConsultingPackage;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ConsultingController extends Controller
{
    // --- Randevular ---
    public function appointments(Request $request)
    {
        $user = $request->user();
        $appointments = Appointment::with(['user', 'instructor'])
            ->when(! $user->hasAnyRole(['yonetici', 'asistan']), fn ($q) => $q->where('instructor_id', $user->id))
            ->when($request->query('durum'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('starts_at')->paginate(25)->withQueryString();

        return view('admin.consulting.appointments', ['appointments' => $appointments, 'durum' => $request->query('durum')]);
    }

    public function updateAppointment(Request $request, Appointment $appointment)
    {
        $this->authorizeAppointment($request->user(), $appointment);
        $data = $request->validate(['status' => ['required', 'in:scheduled,completed,no_show'], 'meeting_url' => ['nullable', 'url', 'max:500'], 'notes' => ['nullable', 'string', 'max:2000']]);

        if ($appointment->status === AppointmentStatus::Cancelled) {
            return back()->with('error', __('İptal edilmiş randevu değiştirilemez.'));
        }
        $appointment->update($data);

        return back()->with('status', __('Kaydedildi.'));
    }

    public function cancelAppointment(Request $request, Appointment $appointment, CancelAppointment $cancel)
    {
        $this->authorizeAppointment($request->user(), $appointment);

        try {
            $cancel->handle($appointment, forceRefund: $request->boolean('iade', true));
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('Randevu iptal edildi.'));
    }

    // --- Paketler (yalnız yönetici) ---
    public function packages(Request $request)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);

        return view('admin.consulting.packages', ['packages' => ConsultingPackage::orderBy('category')->orderBy('sort_order')->orderBy('id')->get(), 'instructors' => \App\Models\User::role(['egitmen', 'yonetici'])->orderBy('name')->pluck('name', 'id')->all()]);
    }

    public function storePackage(Request $request)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        $data = $this->packageData($request);
        ConsultingPackage::create($data + ['slug' => $this->slug($data['title'])]);

        return back()->with('status', __('Paket eklendi.'));
    }

    public function updatePackage(Request $request, ConsultingPackage $package)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        $package->update($this->packageData($request, $package));

        return back()->with('status', __('Kaydedildi.'));
    }

    /** Satılmış paket silinmez, pasife alınır. */
    public function destroyPackage(Request $request, ConsultingPackage $package)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);

        if ($package->hasMany(\App\Models\ConsultingCredit::class)->exists()) {
            $package->update(['is_active' => false]);

            return back()->with('status', __('Paket satılmış olduğu için pasife alındı.'));
        }
        $package->delete();

        return back()->with('status', __('Paket silindi.'));
    }

    // --- Müsaitlik ---
    public function availability(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole(['yonetici', 'egitmen']), 403);
        $instructors = $user->hasRole('yonetici') ? User::role(['egitmen', 'yonetici'])->orderBy('name')->get() : collect([$user]);
        $instructor = $instructors->firstWhere('id', (int) $request->query('egitmen')) ?? $instructors->first();

        return view('admin.consulting.availability', [
            'instructors' => $instructors, 'instructor' => $instructor,
            'rules' => AvailabilityRule::where('instructor_id', $instructor->id)->orderBy('weekday')->orderBy('start_time')->get(),
            'exceptions' => AvailabilityException::where('instructor_id', $instructor->id)->where('date', '>=', now()->toDateString())->orderBy('date')->get(),
        ]);
    }

    public function storeRule(Request $request)
    {
        $instructor = $this->targetInstructor($request);
        $data = $request->validate(['weekday' => ['required', 'integer', 'between:1,7'], 'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i', 'after:start_time'], 'slot_minutes' => ['required', 'integer', 'between:15,240']], [], ['start_time' => 'başlangıç', 'end_time' => 'bitiş']);
        AvailabilityRule::create($data + ['instructor_id' => $instructor->id]);

        return back()->with('status', __('Müsaitlik eklendi.'));
    }

    public function destroyRule(Request $request, AvailabilityRule $rule)
    {
        $this->ownsInstructor($request->user(), $rule->instructor_id);
        $rule->delete();

        return back()->with('status', __('Silindi.'));
    }

    public function storeException(Request $request)
    {
        $instructor = $this->targetInstructor($request);
        $data = $request->validate(['date' => ['required', 'date', 'after_or_equal:today'], 'is_available' => ['required', 'boolean'], 'start_time' => ['nullable', 'date_format:H:i'], 'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'], 'note' => ['nullable', 'string', 'max:200']]);
        if ($data['is_available'] && (empty($data['start_time']) || empty($data['end_time']))) {
            return back()->withErrors(['start_time' => __('Ek mesai için saat aralığı girin.')]);
        }
        AvailabilityException::create($data + ['instructor_id' => $instructor->id]);

        return back()->with('status', __('İstisna eklendi.'));
    }

    public function destroyException(Request $request, AvailabilityException $exception)
    {
        $this->ownsInstructor($request->user(), $exception->instructor_id);
        $exception->delete();

        return back()->with('status', __('Silindi.'));
    }

    private function targetInstructor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole(['yonetici', 'egitmen']), 403);
        $id = $user->hasRole('yonetici') ? (int) $request->input('instructor_id', $user->id) : $user->id;

        return User::role(['egitmen', 'yonetici'])->findOrFail($id);
    }

    private function ownsInstructor(User $user, int $instructorId): void
    {
        abort_unless($user->hasRole('yonetici') || ($user->hasRole('egitmen') && $user->id === $instructorId), 403);
    }

    private function authorizeAppointment(User $user, Appointment $appointment): void
    {
        abort_unless($user->hasRole('yonetici') || ($user->hasRole('egitmen') && $appointment->instructor_id === $user->id), 403);
    }

    private function packageData(Request $request, ?ConsultingPackage $package = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'], 'description' => ['nullable', 'string', 'max:2000'],
            'sessions_count' => ['required', 'integer', 'between:1,100'], 'duration_minutes' => ['required', 'integer', 'between:15,480'],
            'price' => ['required', 'string', 'max:20'], 'validity_days' => ['required', 'integer', 'between:1,1000'],
            'delivery' => ['nullable', \Illuminate\Validation\Rule::enum(\App\Enums\ConsultingDelivery::class)],
            'category' => ['nullable', \Illuminate\Validation\Rule::enum(\App\Enums\ConsultingCategory::class)],
            'subgroup' => ['nullable', 'string', 'max:80'],
            'locations' => ['nullable', 'string', 'max:300'], 'session_plan' => ['nullable', 'string', 'max:3000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [], ['title' => 'paket adı', 'sessions_count' => 'görüşme sayısı', 'price' => 'fiyat', 'locations' => 'şehirler', 'image' => 'görsel']);

        $delivery = \App\Enums\ConsultingDelivery::from($data['delivery'] ?? 'online');
        $locations = array_values(array_filter(array_map('trim', explode(',', (string) ($data['locations'] ?? '')))));
        if ($delivery->allowsInPerson() && ! $locations) {
            throw \Illuminate\Validation\ValidationException::withMessages(['locations' => __('Yüz yüze görüşme için en az bir şehir yazın.')]);
        }
        $plan = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($data['session_plan'] ?? '')))));

        $image = [];
        if ($request->hasFile('image')) {
            \App\Support\ImageUpload::delete($package?->image_path);
            $image = ['image_path' => \App\Support\ImageUpload::store($request->file('image'), 'danismanlik', 1200)];
        }

        return $image + [
            'category' => $data['category'] ?? ($package?->category?->value ?? 'danismanlik'),
            'subgroup' => trim((string) ($data['subgroup'] ?? '')) ?: null,
            'delivery' => $delivery, 'locations' => $delivery->allowsInPerson() ? $locations : null, 'session_plan' => $plan ?: null,
            'title' => $data['title'], 'description' => $data['description'] ?? null,
            'sessions_count' => $data['sessions_count'], 'duration_minutes' => $data['duration_minutes'],
            'price' => Money::parse($data['price']), 'validity_days' => $data['validity_days'],
            'is_active' => $request->boolean('is_active'),
            'instructor_id' => $request->filled('instructor_id') ? (int) $request->validate(['instructor_id' => ['exists:users,id']])['instructor_id'] : null,
        ] + \App\Support\Shares::fromRequest($request);
    }

    private function slug(string $title): string
    {
        $base = Str::slug($title, '-', 'tr') ?: 'paket';
        $slug = $base;
        for ($i = 2; ConsultingPackage::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
