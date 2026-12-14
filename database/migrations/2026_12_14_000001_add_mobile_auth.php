<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('company_name')->nullable()->after('name');
            $table->string('mobile', 11)->nullable()->unique()->after('company_name');
            $table->timestamp('mobile_verified_at')->nullable()->after('mobile');
            $table->string('role', 20)->default('user')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->string('email')->nullable()->change();
        });

        Schema::create('otp_challenges', function (Blueprint $table) {
            $table->id();
            $table->string('mobile', 11)->index();
            $table->string('purpose', 20);
            $table->string('code_hash');
            $table->text('payload')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('resend_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_challenges');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['mobile']);
            $table->dropColumn(['company_name', 'mobile', 'mobile_verified_at', 'role', 'is_active']);
        });
    }
};
