<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Notifications\VerificationCodeNotification;
use Illuminate\Support\Facades\Hash;

/**
 * 6 haneli e-posta doğrulama kodu. Kod veritabanında hash'li saklanır, 15 dakika geçerlidir,
 * 5 yanlış denemeden sonra yenisi istenmelidir.
 */
class EmailVerificationCode
{
    public const TTL_MINUTES = 15;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 60;

    public function send(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->forceFill([
            'email_verification_code' => Hash::make($code),
            'email_verification_expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'email_verification_attempts' => 0,
        ])->save();

        $user->notify(new VerificationCodeNotification($code, self::TTL_MINUTES));
    }

    /** @return 'ok'|'invalid'|'expired'|'locked' */
    public function verify(User $user, string $input): string
    {
        if ($user->hasVerifiedEmail()) {
            return 'ok';
        }
        if (! $user->email_verification_code || ! $user->email_verification_expires_at || $user->email_verification_expires_at->isPast()) {
            return 'expired';
        }
        if ($user->email_verification_attempts >= self::MAX_ATTEMPTS) {
            return 'locked';
        }

        if (! Hash::check(trim($input), $user->email_verification_code)) {
            $user->increment('email_verification_attempts');

            return 'invalid';
        }

        $user->forceFill(['email_verification_code' => null, 'email_verification_expires_at' => null, 'email_verification_attempts' => 0])->save();
        $user->markEmailAsVerified();

        return 'ok';
    }

    public function canResend(User $user): bool
    {
        $sentAt = $user->email_verification_expires_at?->copy()->subMinutes(self::TTL_MINUTES);

        return ! $sentAt || $sentAt->copy()->addSeconds(self::RESEND_SECONDS)->isPast();
    }
}
