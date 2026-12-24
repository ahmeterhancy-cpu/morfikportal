<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

/**
 * Danışmanlık randevuları. Yönetici hepsini yönetir; eğitmen yalnız kendi randevularını;
 * asistan listeyi ve takvimi görür, değiştiremez. Öğrenci yalnız kendi randevusunu görür/değiştirir.
 */
class AppointmentPolicy
{
    /** Yönetim listesi / takvim / dışa aktarma. */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['yonetici', 'egitmen', 'asistan']);
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $appointment->user_id === $user->id || $user->hasAnyRole(['yonetici', 'asistan'])
            || ($user->hasRole('egitmen') && $appointment->instructor_id === $user->id);
    }

    /** Elle randevu: yönetici herkes için, eğitmen kendisi için. */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['yonetici', 'egitmen']);
    }

    /** Durum, not, bağlantı, erteleme, iptal (yönetim tarafı). */
    public function manage(User $user, Appointment $appointment): bool
    {
        return $user->hasRole('yonetici') || ($user->hasRole('egitmen') && $appointment->instructor_id === $user->id);
    }

    /** Öğrencinin kendi randevusunu iptal/ertelemesi (süre kuralı aksiyonda). */
    public function change(User $user, Appointment $appointment): bool
    {
        return $appointment->user_id === $user->id;
    }
}
