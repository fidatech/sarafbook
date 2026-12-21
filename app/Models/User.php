<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'locale',
        'is_active',
        'phone',
        'notify_prefs',
        'last_seen_at',
        'staff_role',
        'calendar',
    ];

    /** Notification kinds a user can switch off in their profile. */
    public const NOTIFY_EVENTS = ['created', 'edited', 'voided', 'restored', 'hawala_pending', 'subscription'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'notify_prefs' => 'array',
            'last_seen_at' => 'datetime',
        ];
    }

    public function wantsNotification(string $event): bool
    {
        // Everything is on by default; each user can switch kinds off in their profile.
        return (bool) (($this->notify_prefs ?? [])[$event] ?? true);
    }
}
