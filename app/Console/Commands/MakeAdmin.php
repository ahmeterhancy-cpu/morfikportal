<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

/**
 * Siteye normal yoldan kayıt olmuş bir kullanıcıyı yönetici yapar (ilk kurulum).
 * Kullanıcı yoksa ve OPS_ADMIN_PASSWORD verilmişse hesap oluşturulur (parola hash'lenir, çıktıya yazılmaz).
 *
 * Remote MySQL ile: php artisan morfik:make-admin eposta@ornek.com --env=remote
 * SSH'sız: .env'de OPS_ADMIN_EMAIL + OPS_TOKEN → POST /_ops/make-admin → ikisini de boşalt.
 */
class MakeAdmin extends Command
{
    protected $signature = 'morfik:make-admin {email? : Kullanıcının e-postası (boşsa OPS_ADMIN_EMAIL)} {--role=yonetici : yonetici|egitmen|asistan}';

    protected $description = 'Kayıtlı bir kullanıcıya yönetici (veya eğitmen/asistan) rolü verir';

    public function handle(): int
    {
        $email = trim((string) ($this->argument('email') ?: config('morfik.ops.admin_email')));
        $role = (string) $this->option('role');

        if ($email === '') {
            $this->error('E-posta verilmedi (argüman veya OPS_ADMIN_EMAIL).');

            return self::FAILURE;
        }
        if (! in_array($role, ['yonetici', 'egitmen', 'asistan'], true)) {
            $this->error("Geçersiz rol: {$role}");

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            // İlk kurulumda kayıt, yasal metinler yayımlanana kadar kapalı olduğundan ilk yönetici burada oluşturulur:
            // geçici parola yalnız OPS_ADMIN_PASSWORD ile verilir (işten sonra .env'den silinir, panelden değiştirilir).
            $password = (string) config('morfik.ops.admin_password');
            if (strlen($password) < 10) {
                $this->error("Bu e-postayla kayıtlı kullanıcı yok: {$email}. Kullanıcıyı oluşturmak için .env'de en az 10 karakterlik OPS_ADMIN_PASSWORD verin.");

                return self::FAILURE;
            }
            $user = User::create(['name' => (string) config('morfik.ops.admin_name', 'Yönetici'), 'email' => strtolower($email), 'password' => \Illuminate\Support\Facades\Hash::make($password)]);
            $this->info("Kullanıcı oluşturuldu: {$email}");
        }

        Role::findOrCreate($role, 'web');
        $user->assignRole($role);
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $this->info("{$email} → {$role} rolü verildi.");

        return self::SUCCESS;
    }
}
