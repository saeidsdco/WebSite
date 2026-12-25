<?php

namespace App\Providers;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // بخش‌های عمومی مدیریت برای مدیر و پشتیبان؛ بخش‌های حساس با Gate جداگانه محدود می‌شوند.
        Gate::define('admin', fn (User $user) => $user->canAccessAdminPanel());
        Gate::define('admin.full', fn (User $user) => $user->isAdmin() && (bool) $user->is_active);

        Relation::morphMap([
            'faq' => Faq::class,
            'tool' => \App\Models\Tool::class,
            'tutorial' => \App\Models\Tutorial::class,
        ]);
    }
}
