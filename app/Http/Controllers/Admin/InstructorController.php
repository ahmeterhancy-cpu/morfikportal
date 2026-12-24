<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InstructorProfile;
use App\Models\User;
use App\Support\ImageUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Yönetici tüm eğitmenleri yönetir; eğitmen yalnız kendi profilini ("Profilim") düzenler. */
class InstructorController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);
        $instructors = User::role('egitmen')->with('instructorProfile.user')->withCount('taughtCourses as courses_count')->orderBy('name')->get();

        return view('admin.instructors.index', ['instructors' => $instructors]);
    }

    public function create(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.instructors.form', ['profile' => null, 'user' => null, 'mine' => false]);
    }

    public function store(Request $request)
    {
        $this->adminOnly($request);
        $v = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190', 'unique:users,email']] + $this->profileRules(), [], $this->names());

        $user = DB::transaction(function () use ($v, $request) {
            $user = User::create(['name' => $v['name'], 'email' => $v['email'], 'password' => Hash::make(Str::random(40)), 'email_verified_at' => now()]);
            $user->syncRoles(['egitmen']);
            $this->saveProfile($user, $request, $v, new InstructorProfile(['user_id' => $user->id, 'slug' => $this->slug($v['name'])]));

            return $user;
        });

        // Eğitmen parolasını kendisi belirler: sıfırlama bağlantısı kuyruğa alınır, SMTP hatası kullanıcıya yansımaz.
        try {
            Password::sendResetLink(['email' => $user->email]);
            $note = __('Eğitmen eklendi; parola belirleme bağlantısı e-postayla gönderilecek.');
        } catch (\Throwable $e) {
            report($e);
            $note = __('Eğitmen eklendi; ancak e-posta kuyruğa alınamadı. "Parolamı unuttum" ile bağlantı isteyebilir.');
        }

        return redirect()->route('admin.instructors.edit', $user->instructorProfile)->with('status', $note);
    }

    public function edit(Request $request, InstructorProfile $profile)
    {
        $this->adminOnly($request);

        return view('admin.instructors.form', ['profile' => $profile->load('user'), 'user' => $profile->user, 'mine' => false]);
    }

    public function update(Request $request, InstructorProfile $profile)
    {
        $this->adminOnly($request);
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($profile->user_id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ] + $this->profileRules(), [], $this->names());

        $profile->user->update(['name' => $v['name'], 'email' => $v['email']]);
        $profile->fill([
            'is_public' => $request->boolean('is_public'), 'is_featured' => $request->boolean('is_featured'), 'sort_order' => (int) ($v['sort_order'] ?? 0),
        ]);
        $this->saveProfile($profile->user, $request, $v, $profile);

        return back()->with('status', __('Kaydedildi.'));
    }

    public function destroy(Request $request, InstructorProfile $profile)
    {
        $this->adminOnly($request);
        if ($profile->user->taughtCourses()->exists()) {
            return back()->with('error', __('Bu eğitmenin kursları/etkinlikleri var; önce bunları başka eğitmene atayın.'));
        }
        $user = $profile->user;
        ImageUpload::delete($profile->photo_path);
        $profile->delete();
        $user->removeRole('egitmen'); // hesap silinmez; yalnız eğitmen yetkisi kalkar

        return redirect()->route('admin.instructors.index')->with('status', __('Eğitmen yetkisi kaldırıldı.'));
    }

    /** Eğitmenin kendi profili. */
    public function mine(Request $request)
    {
        $user = $this->self($request);
        $profile = $user->instructorProfile ?? InstructorProfile::create(['user_id' => $user->id, 'slug' => $this->slug($user->name)]);

        return view('admin.instructors.form', ['profile' => $profile, 'user' => $user, 'mine' => true]);
    }

    public function updateMine(Request $request)
    {
        $user = $this->self($request);
        $v = $request->validate($this->profileRules(), [], $this->names());
        $profile = $user->instructorProfile ?? new InstructorProfile(['user_id' => $user->id, 'slug' => $this->slug($user->name)]);
        $this->saveProfile($user, $request, $v, $profile);

        return back()->with('status', $profile->is_public ? __('Profiliniz kaydedildi.') : __('Profiliniz kaydedildi. Yönetici yayınlayınca Eğitmenler sayfasında görünür.'));
    }

    private function saveProfile(User $user, Request $request, array $v, InstructorProfile $profile): void
    {
        $profile->fill([
            'headline' => $v['headline'] ?? null, 'bio' => $v['bio'] ?? null, 'specialties' => $v['specialties'] ?? null,
            'website' => $v['website'] ?? null, 'linkedin' => $v['linkedin'] ?? null, 'instagram' => $v['instagram'] ?? null, 'youtube' => $v['youtube'] ?? null,
        ]);
        if ($request->boolean('remove_photo')) {
            ImageUpload::delete($profile->photo_path);
            $profile->photo_path = null;
        }
        if ($request->hasFile('photo')) {
            ImageUpload::delete($profile->photo_path);
            $profile->photo_path = ImageUpload::store($request->file('photo'), 'instructors', 900);
        }
        $profile->save();
    }

    private function profileRules(): array
    {
        $url = ['nullable', 'url:http,https', 'max:300'];

        return [
            'headline' => ['nullable', 'string', 'max:160'], 'bio' => ['nullable', 'string', 'max:10000'], 'specialties' => ['nullable', 'string', 'max:300'],
            'website' => $url, 'linkedin' => $url, 'instagram' => $url, 'youtube' => $url,
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    private function names(): array
    {
        return ['name' => 'ad soyad', 'email' => 'e-posta', 'headline' => 'unvan', 'bio' => 'biyografi', 'specialties' => 'uzmanlık alanları', 'website' => 'web sitesi', 'photo' => 'fotoğraf'];
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }

    private function self(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->hasRole('egitmen'), 403);

        return $user;
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name, '-', 'tr') ?: 'egitmen';
        $slug = $base;
        for ($i = 2; InstructorProfile::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
