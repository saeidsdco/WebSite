<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // جزئیات لایسنس هر محصولِ کاربر (مدیریت ← کاربران ← محصولات کاربر)
        Schema::table('user_products', function (Blueprint $table) {
            $table->unsignedTinyInteger('group_no')->default(0)->after('product_id'); // ۰ = عمومی، ۱ تا ۲۰
            $table->unsignedSmallInteger('install_limit')->default(1)->after('group_no');
            $table->string('config', 1000)->nullable()->after('support_expires_at');
        });

        // نشست‌های نصب هر محصولِ کاربر؛ با حذف محصولِ کاربر (یا خودِ کاربر) حذف می‌شوند
        Schema::create('product_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_product_id')->constrained()->cascadeOnDelete();
            $table->string('api_key', 64)->unique();
            $table->string('system_id', 100);
            $table->boolean('is_active')->default(true);
            $table->string('computer_name', 100)->nullable();
            $table->string('username', 100)->nullable();
            $table->string('version', 20)->nullable();
            $table->unsignedInteger('login_count')->default(0);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_sessions');
        Schema::table('user_products', function (Blueprint $table) {
            $table->dropColumn(['group_no', 'install_limit', 'config']);
        });
    }
};
