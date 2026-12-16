<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** فیلدهای صفحه «تنظیمات حساب»: شناسه ملی/کد اقتصادی، شهر و نشانی (همه اختیاری). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('national_id', 14)->nullable()->after('email');
            $table->string('city', 100)->nullable()->after('national_id');
            $table->string('address', 500)->nullable()->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['national_id', 'city', 'address']);
        });
    }
};
