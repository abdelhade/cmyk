<?php

namespace App\Models;

use App\Support\AdminPermissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const STAFF_ROLES = [
        'admin',
        'staff',
        'sales',
        'design',
        'production',
        'inventory',
        'accounting',
    ];

    protected $fillable = [
        'name',
        'username',
        'email',
        'role',
        'permissions',
        'is_active',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'permissions' => 'array',
        ];
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->role === 'customer') {
            return false;
        }

        // توافق مؤقت: المدير القديم يملك كل الصلاحيات إن لم تُضبط بعد
        if ($this->role === 'admin' && empty($this->permissions)) {
            return true;
        }

        return in_array($permission, $this->permissions ?? [], true);
    }

    public function hasAnyPermission(string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function hasScreenAccess(string $screen): bool
    {
        return $this->hasAnyPermission(...AdminPermissions::keysForScreen($screen));
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function portalNotifications(): HasMany
    {
        return $this->hasMany(PortalNotification::class)->latest();
    }

    public function isStaff(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public const ROLE_LABELS = [
        'admin' => 'مدير النظام',
        'staff' => 'موظف',
        'sales' => 'المبيعات',
        'design' => 'التصميم وما قبل الطباعة',
        'production' => 'الإنتاج والتشغيل',
        'inventory' => 'المخازن والمشتريات',
        'accounting' => 'الحسابات',
        'customer' => 'عميل',
    ];

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? 'عميل';
    }
}
