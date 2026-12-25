<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'company_name', 'mobile', 'mobile_verified_at', 'email', 'national_id', 'city', 'address', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'mobile_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /** مدیر کامل سایت. */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** اعضای تیم پشتیبانی و مدیران. */
    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'support'], true);
    }

    /** امکان ورود به بخش عمومی مدیریت. */
    public function canAccessAdminPanel(): bool
    {
        return $this->isStaff() && (bool) $this->is_active;
    }

    public function tickets(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** محصولات تخصیص‌داده‌شده به کاربر (نسخه‌ها/لایسنس‌ها) */
    public function userProducts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserProduct::class);
    }

    /** آیا کاربر حداقل یک محصول فعال دارد؟ */
    public function hasActiveProducts(): bool
    {
        return $this->userProducts()->where('is_active', true)->exists();
    }

    /** محصولات فعال تخصیص‌داده‌شده به کاربر (مرتب‌شده بر اساس نام). */
    public function activeProducts(): \Illuminate\Support\Collection
    {
        return $this->userProducts()
            ->where('is_active', true)
            ->with('product')
            ->get()
            ->pluck('product')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    /** دسترسی به بخش‌های مشتری در پنل. */
    public function canAccessCustomerSections(): bool
    {
        return $this->isStaff() || $this->hasActiveProducts();
    }
}
