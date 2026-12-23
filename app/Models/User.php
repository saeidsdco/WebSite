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

    /** مدیر سایت (دسترسی به بخش «مدیریت» پنل) */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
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
}
