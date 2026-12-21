<?php

namespace App\Providers;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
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

        // نام کوتاه مدل‌های تگ‌پذیر (HasTags): هم در taggables.taggable_type ذخیره می‌شود و هم scope تگ‌های آن بخش است
        Relation::morphMap(['faq' => Faq::class, 'tool' => \App\Models\Tool::class]);
    }
}
