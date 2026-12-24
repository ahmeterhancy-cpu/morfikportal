<?php

namespace App\Actions\Certificates;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Str;

/** Sertifika üretir. İdempotent: (kullanıcı, kurs) için tek sertifika. Modül kapalıysa veya kurs izin vermiyorsa üretmez. */
class IssueCertificate
{
    public function handle(User $user, Course $course, bool $force = false): ?Certificate
    {
        if (! $force && (! feature('certificates') || ! $course->certificate_enabled)) {
            return null;
        }
        if ($existing = Certificate::where('user_id', $user->id)->where('course_id', $course->id)->first()) {
            return $existing;
        }

        $certificate = Certificate::create([
            'user_id' => $user->id, 'course_id' => $course->id, 'issued_at' => now(),
            'number' => 'T'.Str::upper(Str::random(12)), // geçici; id'den üretilir
            'verification_code' => $this->uniqueCode(),
            // Şablonun anlık görüntüsü: kursun şablonu sonradan değişse de bu sertifika aynı görünür
            'certificate_template_id' => app(\App\Services\Learning\CertificatePdf::class)->templateFor($course)->id,
        ]);
        $certificate->update(['number' => sprintf('MP-%s-%06d', now()->format('Y'), $certificate->id)]);

        event(new \App\Events\CertificateIssued($certificate));

        return $certificate;
    }

    private function uniqueCode(): string
    {
        do {
            $code = strtoupper(Str::random(12));
        } while (Certificate::where('verification_code', $code)->exists());

        return $code;
    }
}
