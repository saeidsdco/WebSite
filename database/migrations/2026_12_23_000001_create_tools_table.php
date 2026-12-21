<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ابزارها و پیش‌نیازها (مدیریت ← معرفی ابزار)؛ منبع صفحه‌ی عمومی /tools و «ابزار مورد نیاز» پنل کاربر
        Schema::create('tools', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('description', 500)->nullable();
            $table->string('badge', 50)->nullable();            // برچسب کارت (مثلاً «الزامی»)
            $table->string('tone', 20)->default('slate');       // رنگ کارت: orange | blue | emerald | slate
            $table->string('icon', 40)->default('build');       // نام آیکن (Tool::ICONS)
            $table->string('version', 60)->nullable();
            $table->string('size', 80)->nullable();             // حجم و سیستم‌عامل
            $table->string('btn_label', 50)->default('دانلود ابزار');
            $table->string('file_path')->nullable();            // فایل بارگذاری‌شده: tools/<uuid>.<ext> روی دیسک uploads
            $table->string('file_name')->nullable();            // نام اصلی فایل برای دانلود
            $table->string('url', 1000)->nullable();            // لینک مستقیم دانلود
            $table->boolean('show_public')->default(true);      // صفحه‌ی عمومی سایت
            $table->boolean('show_portal')->default(true);      // پنل کاربر
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // ابزارهای نمونه‌ی config/site.php (که تا امروز در /tools دیده می‌شدند) به جدول منتقل می‌شوند؛ دسته‌بندی ثابت → تگ
        // (در تست‌ها جدول خالی می‌ماند تا شمارش‌های هر تست فقط داده‌ی خودش باشد)
        if (app()->runningUnitTests()) {
            return;
        }

        $now = now();
        $categories = (array) config('site.tool_categories', []);
        $tagIds = [];
        foreach (array_values((array) config('site.tools', [])) as $order => $tool) {
            $id = DB::table('tools')->insertGetId([
                'title' => $tool['title'],
                'description' => $tool['description'] ?? null,
                'badge' => $tool['badge'] ?? null,
                'tone' => $tool['tone'] ?? 'slate',
                'icon' => $tool['icon'] ?? 'build',
                'version' => $tool['version'] ?? null,
                'size' => $tool['size'] ?? null,
                'btn_label' => $tool['btn_label'] ?? 'دانلود ابزار',
                'url' => $tool['url'] ?? null,
                'show_public' => (bool) ($tool['show_public'] ?? true),
                'show_portal' => (bool) ($tool['show_portal'] ?? true),
                'sort_order' => $order + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $name = $categories[$tool['category'] ?? ''] ?? null;
            if ($name) {
                $tagIds[$name] ??= DB::table('tags')->insertGetId(['scope' => 'tool', 'name' => $name, 'created_at' => $now, 'updated_at' => $now]);
                DB::table('taggables')->insert(['tag_id' => $tagIds[$name], 'taggable_type' => 'tool', 'taggable_id' => $id]);
            }
        }
    }

    public function down(): void
    {
        DB::table('taggables')->where('taggable_type', 'tool')->delete();
        DB::table('tags')->where('scope', 'tool')->delete();
        Schema::dropIfExists('tools');
    }
};
