<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\Auth\EmailVerificationCode;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Ad, telefon ve e-posta güncellenir. E-posta değişirse doğrulama kodu yeniden gönderilir.
     *
     * @param  array<string, mixed>  $input
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'string', 'email:rfc', 'max:190', Rule::unique('users')->ignore($user->id)],
        ], [], ['name' => 'ad soyad', 'phone' => 'telefon', 'email' => 'e-posta'])->validateWithBag('updateProfileInformation');

        $email = strtolower($input['email']);
        $changed = $email !== $user->email;

        $user->forceFill([
            'name' => $input['name'],
            'phone' => $input['phone'] ?? null,
            'email' => $email,
            'email_verified_at' => $changed ? null : $user->email_verified_at,
        ])->save();

        if ($changed) {
            app(EmailVerificationCode::class)->send($user);
        }
    }
}
