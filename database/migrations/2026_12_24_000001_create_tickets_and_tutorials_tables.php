<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // تیکت‌های پشتیبانی (مدیریت ← پاسخگویی به تیکت‌ها)
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject', 200);
            $table->string('priority', 10)->default('normal');   // normal | urgent
            $table->string('status', 20)->default('waiting')->index(); // waiting | review | answered | closed
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_staff')->default(false);         // پاسخ کارشناس پشتیبانی
            $table->text('body');
            $table->timestamps();
        });

        // آموزش‌ها (مدیریت ← مدیریت آموزش‌ها)؛ منبع صفحه‌ی عمومی /training و «آموزش‌ها»ی پنل کاربر
        Schema::create('tutorials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 200);
            $table->string('kind', 10)->default('video');        // video | article
            $table->string('duration', 30)->nullable();          // مدت ویدیو یا زمان مطالعه
            $table->string('url', 1000)->nullable();             // آدرس ویدیو در آپارات
            $table->string('file_path')->nullable();             // فایل ZIP بارگذاری‌شده: tutorials/<uuid>.zip روی دیسک uploads
            $table->string('file_name')->nullable();
            $table->mediumText('content')->nullable();           // توضیح خلاصه یا متن کامل مقاله (HTML پاک‌سازی‌شده)
            $table->boolean('show_public')->default(true);
            $table->boolean('show_portal')->default(true);
            $table->timestamps();
        });

        // آموزش‌های نمونه‌ی config/site.php (که تا امروز در /training دیده می‌شدند) به جدول منتقل می‌شوند
        if (app()->runningUnitTests()) {
            return;
        }

        $now = now();
        $products = DB::table('products')->pluck('id', 'name');
        foreach (array_values((array) config('site.tutorials', [])) as $i => $item) {
            DB::table('tutorials')->insert([
                'product_id' => $products[$item['product'] ?? ''] ?? null,
                'title' => $item['title'],
                'kind' => ($item['kind'] ?? 'video') === 'article' ? 'article' : 'video',
                'duration' => $item['duration'] ?? null,
                'url' => $item['url'] ?? null,
                'content' => '<p>'.e($item['content'] ?? '').'</p>',
                'show_public' => (bool) ($item['show_public'] ?? true),
                'show_portal' => (bool) ($item['show_portal'] ?? true),
                'created_at' => $now->copy()->subMinutes($i),
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tutorials');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
    }
};
