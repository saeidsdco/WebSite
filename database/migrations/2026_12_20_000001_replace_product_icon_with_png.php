<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * آیکن محصول از «نام آیکن» به «فایل PNG بارگذاری‌شده» تغییر کرد:
 * ستون icon حذف و icon_path (مسیر نسبی داخل public/uploads) اضافه می‌شود.
 * محصولاتی که از قبل وجود دارند icon_path خالی دارند (تا اولین ویرایش، آیکن پیش‌فرض نشان داده می‌شود؛ آپلود آیکن در ویرایش اجباری است).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'icon')) {
                $table->dropColumn('icon');
            }
            $table->string('icon_path', 255)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('icon_path');
            $table->string('icon', 40)->default('inventory_2')->after('description');
        });
    }
};
