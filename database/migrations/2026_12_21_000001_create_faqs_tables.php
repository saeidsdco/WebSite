<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30)->index();  // کلیدهای config('site.faq_categories') به‌جز all
            $table->string('question', 300);
            $table->text('answer');
            $table->timestamps();
        });

        // فایل‌های پیوست هر سوال: یا فایل بارگذاری‌شده (path روی دیسک uploads) یا لینک مستقیم (url)
        Schema::create('faq_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faq_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);              // عنوان نمایشی
            $table->string('name');                    // نام فایل برای نمایش/دانلود (مثلاً Fix-SQL-Port-1433.bat)
            $table->string('size', 50)->nullable();    // برچسب حجم (مثلاً «۳.۲ مگابایت»)
            $table->string('path')->nullable();        // فایل بارگذاری‌شده: faq/<uuid>.<ext>
            $table->string('url', 1000)->nullable();   // لینک مستقیم بیرونی
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_files');
        Schema::dropIfExists('faqs');
    }
};
