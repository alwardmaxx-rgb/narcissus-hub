<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'admin' => 'المدير العام',
        'manager' => 'مدير مرفق',
        'accountant' => 'المحاسب',
        'reception' => 'الاستقبال',
        'supervisor' => 'مشرف التدبير',
        'housekeeping' => 'عامل نظافة',
        'restaurant' => 'المطعم والكافيتريا',
        'room_service' => 'خدمة الغرف',
    ];

    /** Which roles may do what. Admin can do everything. */
    public const PERMISSIONS = [
        'payments.review' => ['accountant'],
        'bookings.manage' => ['reception', 'manager'],
        'settings.manage' => [],
        // The office panel (/admin). Housekeeping and supervisors use the staff app only.
        'admin.panel' => ['accountant', 'reception', 'manager'],
        // Staff app: see tasks and room board, mark rooms ready.
        'staff.app' => ['reception', 'manager', 'supervisor', 'housekeeping'],
        // Hand tasks to a specific worker (manager -> supervisor -> worker).
        'tasks.assign' => ['manager', 'supervisor', 'reception'],
        // Guest food orders from the QR menu: see and move orders along.
        'orders.manage' => ['restaurant', 'reception', 'manager'],
        // Menu items, prices and availability.
        'menu.manage' => ['restaurant', 'manager'],
        // Guests' room-service requests (towels, food to the room, maintenance).
        'requests.handle' => ['reception', 'manager', 'supervisor', 'housekeeping', 'room_service'],
    ];

    /** Where each role lands after signing in (website and staff app). */
    public function homeRoute(): string
    {
        return match (true) {
            $this->hasPermission('admin.panel') => 'admin.dashboard',
            $this->hasPermission('orders.manage') => 'admin.orders',
            $this->hasPermission('staff.app') => 'staff.tasks',
            $this->hasPermission('requests.handle') => 'staff.requests',
            default => 'admin.login',
        };
    }

    /** Changing the password or the role signs the person out of the staff app on every phone. */
    protected static function booted(): void
    {
        static::updated(function (User $user): void {
            if ($user->wasChanged(['password', 'role'])) {
                $user->appTokens()->delete();
            }
        });
    }

    public function appTokens(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AppToken::class);
    }

    public function hasPermission(string $ability): bool
    {
        return $this->role === 'admin' || in_array($this->role, self::PERMISSIONS[$ability] ?? [], true);
    }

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
        ];
    }
}
