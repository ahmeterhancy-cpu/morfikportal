<?php

namespace App\Policies;

use App\Models\CalendarEvent;
use App\Models\User;

/** Takvimi tüm yönetim rolleri görür; elle kayıt ekleme/düzenleme yönetici ve asistanda. */
class CalendarEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['yonetici', 'egitmen', 'asistan']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['yonetici', 'asistan']);
    }

    public function update(User $user, CalendarEvent $event): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, CalendarEvent $event): bool
    {
        return $this->create($user);
    }
}
