<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

/**
 * Siteye normal yoldan kayıt olmuş bir kullanıcıyı yönetici yapar (ilk kurulum).
 * Parola hiçbir yerde yazılmaz: kişi kendi parolasıyla kayıt olur, bu komut yalnız rol verir.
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
            $this->error("Bu e-postayla kayıtlı kullanıcı yok: {$email}. Önce siteden kayıt olun.");

            return self::FAILURE;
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
