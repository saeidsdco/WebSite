<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // تنظیمات نوار تبلیغات بالای منوی اصلی (تک‌ردیف؛ نبودِ ردیف = پیش‌فرض config/site.php)
        Schema::create('promo_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(true);
            $table->string('before_text', 120)->nullable();
            $table->string('badge_text', 12)->nullable();
            $table->string('after_text', 120)->nullable();
            $table->string('ribbon_color', 10)->default('red');   // red | orange | emerald
            $table->string('phones_text', 80)->nullable();
            $table->timestamps();
        });

        // مشتریان و شرکت‌های همکار (نوار مشتریان صفحه اصلی)
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('logo_path')->nullable();              // clients/<uuid>.<ext> روی دیسک uploads
            $table->string('icon', 40)->default('apartment');     // آیکون جایگزین وقتی لوگو نیست
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // فایل‌های نصبی هر محصول (به تفکیک نسخه و گروه) و آپدیت‌های هر فایل نصبی؛ فایل‌ها روی دیسک خصوصی local
        Schema::create('release_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('version', 12);                        // major.minor با ارقام لاتین
            $table->unsignedTinyInteger('group_no')->default(0);  // 0 = عمومی، 1..5 = گروه
            $table->string('description', 1000);
            $table->string('file_path');
            $table->string('file_name');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'version', 'group_no']);
        });

        Schema::create('release_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('release_file_id')->constrained()->cascadeOnDelete();
            $table->string('version', 12);
            $table->boolean('is_required')->default(false);       // ضروری / اختیاری
            $table->string('description', 1000);
            $table->string('file_path');
            $table->string('file_name');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
            $table->unique(['release_file_id', 'version']);
        });

        // محصولات تخصیص‌داده‌شده به هر کاربر (نسخه‌ها/لایسنس‌ها)؛ منبع گزارش‌ها. صفحه‌ی مدیریت آن هنوز ساخته نشده.
        Schema::create('user_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_demo')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->date('support_expires_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
        });

        // شمارنده‌ی بازدید صفحه‌های عمومی سایت (یک ردیف برای هر روز)
        Schema::create('site_visits', function (Blueprint $table) {
            $table->date('day')->primary();
            $table->unsignedBigInteger('views')->default(0);
        });

        // مشتریان نمونه‌ی config/site.php (که تا امروز در صفحه اصلی دیده می‌شدند) به جدول منتقل می‌شوند
        if (app()->runningUnitTests()) {
            return;
        }

        $now = now();
        foreach (array_values((array) config('site.clients', [])) as $i => $item) {
            DB::table('clients')->insert([
                'name' => $item['name'],
                'icon' => $item['icon'] ?? 'apartment',
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
        Schema::dropIfExists('user_products');
        Schema::dropIfExists('release_updates');
        Schema::dropIfExists('release_files');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('promo_settings');
    }
};
