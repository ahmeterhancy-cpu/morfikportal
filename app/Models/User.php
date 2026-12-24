<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\QueuedResetPassword($token));
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function consultingCredits()
    {
        return $this->hasMany(ConsultingCredit::class);
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function instructorProfile()
    {
        return $this->hasOne(InstructorProfile::class);
    }

    public function availabilityRules()
    {
        return $this->hasMany(AvailabilityRule::class, 'instructor_id');
    }

    /** Eğitmenlerinden biri olduğu kurslar (sorumlu veya ortak; çöptekiler hariç). */
    public function taughtCourses()
    {
        return $this->belongsToMany(Course::class, 'course_instructor')->withPivot(['share_pct', 'sort_order'])->withTimestamps();
    }
    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function consents()
    {
        return $this->hasMany(Consent::class);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_verification_expires_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'anonymized_at' => 'datetime',
            'password' => 'hashed',
            'payout_iban' => 'encrypted',
        ];
    }
}
