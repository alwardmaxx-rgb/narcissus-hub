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
    ];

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
