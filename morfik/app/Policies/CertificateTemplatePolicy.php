<?php

namespace App\Policies;

use App\Models\CertificateTemplate;
use App\Models\User;

/** Sertifika şablonlarını yalnız yönetici yönetir (eğitmen kursunda şablon seçebilir). */
class CertificateTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('yonetici');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('yonetici');
    }

    public function update(User $user, CertificateTemplate $template): bool
    {
        return $user->hasRole('yonetici');
    }

    public function delete(User $user, CertificateTemplate $template): bool
    {
        return $user->hasRole('yonetici');
    }
}
