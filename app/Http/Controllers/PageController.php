<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Tool;
use App\Models\Tutorial;
use App\Support\Fa;
use Illuminate\Contracts\View\View;

/**
 * صفحه‌های عمومی سایت. محتوای هر صفحه فعلاً از config/site.php می‌آید
 * و در مرحله بعد از دیتابیس خوانده می‌شود (سوالات متداول از دیتابیس است).
 */
class PageController extends Controller
{
    public function purchase(): View
    {
        return view('purchase');
    }

    public function tools(): View
    {
        // از دیتابیس (مدیریت ← معرفی ابزار)؛ فقط ابزارهایی که «صفحه عمومی سایت» برایشان روشن است
        $rows = Tool::with('tags')->where('show_public', true)->orderBy('sort_order')->orderBy('id')->get();
        $tools = $rows->map->toPublicArray()->all();

        // دکمه‌های فیلتر = تگ (دسته‌بندی) ابزارها
        $filters = [['value' => 'all', 'label' => 'همه ابزارها ('.Fa::digits(count($tools)).')']];
        foreach ($rows->pluck('tags')->flatten()->groupBy('id')->sortBy(fn ($group) => $group->first()->name) as $id => $group) {
            $filters[] = ['value' => (string) $id, 'label' => $group->first()->name.' ('.Fa::digits($group->count()).')'];
        }

        return view('tools', compact('tools', 'filters'));
    }

    public function training(): View
    {
        // آموزش‌ها بر اساس تاریخ انتشار مرتب می‌شوند و گروه‌بندی از تگ‌های تعریف‌شده می‌آید.
        $rows = Tutorial::with(['product', 'tags'])
            ->where('show_public', true)
            ->orderByRaw('published_at IS NULL')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();
        $tutorials = $rows->map->toPublicArray()->all();

        $filters = [['value' => 'all', 'label' => 'همه آموزش‌ها ('.Fa::digits(count($tutorials)).')']];
        foreach ($rows->pluck('tags')->flatten()->groupBy('id')->sortBy(fn ($group) => $group->first()->name) as $id => $group) {
            $filters[] = ['value' => (string) $id, 'label' => $group->first()->name.' ('.Fa::digits($group->count()).')'];
        }

        return view('training', compact('tutorials', 'filters'));
    }

    public function faq(): View
    {
        // از دیتابیس (مدیریت ← معرفی سوالات متداول)؛ جدیدترین اول
        $rows = Faq::with(['files', 'tags'])->orderByDesc('id')->get();
        $faqs = $rows->map->toPublicArray()->all();

        // دکمه‌های فیلتر = تگ‌های سوالات (هر سوال می‌تواند زیر چند تگ بیاید)
        $filters = [['value' => 'all', 'label' => 'همه سوالات ('.Fa::digits(count($faqs)).')']];
        foreach ($rows->pluck('tags')->flatten()->groupBy('id')->sortBy(fn ($group) => $group->first()->name) as $id => $group) {
            $filters[] = ['value' => (string) $id, 'label' => $group->first()->name.' ('.Fa::digits($group->count()).')'];
        }

        return view('faq', compact('faqs', 'filters'));
    }

    public function contact(): View
    {
        return view('contact');
    }
}
