<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Tüm hesaplar tek yerden: liste, bilgiler, rol, parola, e-posta doğrulama ve silme. */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);
        $q = trim((string) $request->query('q'));
        $role = Role::tryFrom((string) $request->query('rol'));

        $users = User::query()
            ->with('roles')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")))
            ->when($role, fn ($query) => $query->role($role->value))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'q' => $q,
            'role' => $role,
            'counts' => collect(Role::cases())->mapWithKeys(fn (Role $r) => [$r->value => User::role($r->value)->count()]),
            'total' => User::count(),
        ]);
    }

    public function create(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.users.create', ['roles' => collect(Role::cases())->mapWithKeys(fn (Role $r) => [$r->value => $r->label()])->all()]);
    }

    /** Yönetici hesap açar: parola girilmezse kullanıcıya parola belirleme bağlantısı gider. */
    public function store(Request $request)
    {
        $this->adminOnly($request);
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['nullable', 'confirmed', PasswordRule::min(8)],
        ], [], ['name' => 'ad soyad', 'email' => 'e-posta', 'phone' => 'telefon', 'password' => 'parola']);

        $user = DB::transaction(function () use ($v) {
            $user = User::create([
                'name' => $v['name'], 'email' => $v['email'], 'phone' => $v['phone'] ?? null,
                'password' => $v['password'] ?? Str::random(40),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([$v['role']]);
            if ($v['role'] === Role::Instructor->value) {
                InstructorProfile::create(['user_id' => $user->id, 'slug' => $this->slug($user->name), 'is_public' => false]);
            }

            return $user;
        });

        $note = __('Kullanıcı eklendi.');
        if (empty($v['password'])) {
            try {
                Password::sendResetLink(['email' => $user->email]);
                $note = __('Kullanıcı eklendi; parola belirleme bağlantısı e-postayla gönderilecek.');
            } catch (\Throwable $e) {
                report($e);
                $note = __('Kullanıcı eklendi; e-posta kuyruğa alınamadı, bağlantıyı bu sayfadan yeniden gönderin.');
            }
        }

        return redirect()->route('admin.users.edit', $user)->with('status', $note);
    }

    public function edit(Request $request, User $user)
    {
        $this->adminOnly($request);

        return view('admin.users.edit', [
            'user' => $user->load(['roles', 'instructorProfile'])->loadCount(['orders', 'enrollments', 'taughtCourses']),
            'roles' => collect(Role::cases())->mapWithKeys(fn (Role $r) => [$r->value => $r->label()])->all(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->adminOnly($request);
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'email_verified' => ['boolean'],
        ], [], ['name' => 'ad soyad', 'email' => 'e-posta', 'phone' => 'telefon']);

        $user->fill(['name' => $v['name'], 'email' => $v['email'], 'phone' => $v['phone'] ?? null]);
        $verified = $request->boolean('email_verified');
        if ($verified && ! $user->email_verified_at) {
            $user->email_verified_at = now();
        } elseif (! $verified) {
            $user->email_verified_at = null;
        }
        $user->save();

        return back()->with('status', __('Hesap bilgileri kaydedildi.'));
    }

    public function updateRole(Request $request, User $user)
    {
        $this->adminOnly($request);
        $data = $request->validate(['role' => ['required', Rule::enum(Role::class)]]);
        $new = Role::from($data['role']);
        $current = Role::tryFrom((string) $user->roles->first()?->name);

        if ($user->is($request->user()) && $new !== Role::Admin) {
            return back()->withErrors(['role' => __('Kendi yönetici yetkinizi kaldıramazsınız.')]);
        }
        if ($current === Role::Admin && $new !== Role::Admin && User::role(Role::Admin->value)->count() <= 1) {
            return back()->withErrors(['role' => __('Son yönetici hesabının yetkisi kaldırılamaz.')]);
        }
        if ($current === Role::Instructor && $new !== Role::Instructor && $user->taughtCourses()->exists()) {
            return back()->withErrors(['role' => __('Bu eğitmenin kursları/etkinlikleri var; önce bunları başka eğitmene atayın.')]);
        }

        DB::transaction(function () use ($user, $new, $current) {
            $user->syncRoles([$new->value]);
            if ($new === Role::Instructor && ! $user->instructorProfile) {
                // Yayında olmayan boş profil: bilgiler Eğitmenler sayfasından tamamlanır
                InstructorProfile::create(['user_id' => $user->id, 'slug' => $this->slug($user->name), 'is_public' => false]);
            } elseif ($current === Role::Instructor && $new !== Role::Instructor && $user->instructorProfile) {
                $user->instructorProfile->update(['is_public' => false, 'is_featured' => false]);
            }
        });

        return back()->with('status', __(':name artık :role.', ['name' => $user->name, 'role' => $new->label()]));
    }

    /** Parola sıfırlama bağlantısı (kuyrukta; SMTP hatası 500 vermez). */
    public function sendReset(Request $request, User $user)
    {
        $this->adminOnly($request);
        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['password' => __('E-posta kuyruğa alınamadı.')]);
        }

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __('Parola sıfırlama bağlantısı :email adresine gönderilecek.', ['email' => $user->email]))
            : back()->withErrors(['password' => __('Bağlantı az önce gönderildi; biraz sonra tekrar deneyin.')]);
    }

    /** Yönetici yeni parolayı doğrudan belirler; açık oturumlar kapanır. */
    public function setPassword(Request $request, User $user)
    {
        $this->adminOnly($request);
        $v = $request->validate(['password' => ['required', 'confirmed', PasswordRule::min(8)]], [], ['password' => 'parola']);

        $user->forceFill(['password' => $v['password'], 'remember_token' => Str::random(60)])->save();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return back()->with('status', __('Yeni parola kaydedildi.'));
    }

    public function destroy(Request $request, User $user)
    {
        $this->adminOnly($request);
        if ($user->is($request->user())) {
            return back()->withErrors(['delete' => __('Kendi hesabınızı silemezsiniz.')]);
        }
        if ($user->hasRole(Role::Admin->value) && User::role(Role::Admin->value)->count() <= 1) {
            return back()->withErrors(['delete' => __('Son yönetici hesabı silinemez.')]);
        }
        if ($user->taughtCourses()->exists()) {
            return back()->withErrors(['delete' => __('Bu eğitmenin kursları/etkinlikleri var; önce bunları başka eğitmene atayın.')]);
        }

        $user->instructorProfile?->update(['is_public' => false, 'is_featured' => false]);
        $user->delete(); // yumuşak silme: siparişler ve faturalar korunur

        return redirect()->route('admin.users.index')->with('status', __(':name silindi.', ['name' => $user->name]));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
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
