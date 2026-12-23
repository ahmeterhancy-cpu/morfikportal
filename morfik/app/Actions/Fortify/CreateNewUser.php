<?php

namespace App\Actions\Fortify;

use App\Enums\ConsentType;
use App\Models\Consent;
use App\Models\User;
use App\Services\Auth\EmailVerificationCode;
use App\Support\Legal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Kaydı doğrular ve oluşturur: öğrenci rolü, onay kayıtları (KVKK zorunlu, ETK isteğe bağlı),
     * 6 haneli e-posta doğrulama kodu (kuyruklu e-posta).
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        if (! Legal::registrationOpen()) {
            throw ValidationException::withMessages(['email' => __('Kayıt şu an kapalı.')]);
        }

        Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190', Rule::unique(User::class)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => $this->passwordRules(),
            'kvkk' => ['accepted'],
        ], [], ['name' => 'ad soyad', 'email' => 'e-posta', 'phone' => 'telefon', 'password' => 'parola', 'kvkk' => 'KVKK onayı'])->validate();

        $user = DB::transaction(function () use ($input) {
            $user = User::create([
                'name' => $input['name'],
                'email' => strtolower($input['email']),
                'phone' => $input['phone'] ?? null,
                'password' => Hash::make($input['password']),
            ]);
            $user->assignRole('ogrenci');

            $record = fn (ConsentType $type, bool $granted) => Consent::create([
                'user_id' => $user->id, 'type' => $type, 'granted' => $granted,
                'version' => (string) Legal::version('kvkk'),
                'ip' => request()->ip(), 'user_agent' => substr((string) request()->userAgent(), 0, 250),
            ]);
            $record(ConsentType::Kvkk, true);
            $record(ConsentType::Etk, ! empty($input['etk']));

            return $user;
        });

        app(EmailVerificationCode::class)->send($user);

        return $user;
    }
}
