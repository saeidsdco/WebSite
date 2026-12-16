<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // بخش «مدیریت» پنل: فقط کاربری که role او admin است (مجوزهای ریزتر هر صفحه‌ی مدیریت بعداً اضافه می‌شود)
        Gate::define('admin', fn (User $user) => $user->isAdmin());
    }
}
