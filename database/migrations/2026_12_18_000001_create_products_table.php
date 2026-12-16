<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();      // «کلید محصول»؛ مدیر دستی وارد می‌کند (فقط عدد، یکتا)
            $table->string('name', 150)->unique();
            $table->string('description', 300)->nullable();
            $table->boolean('is_public')->default(true); // عمومی: در سایت دیده می‌شود | خصوصی: فقط برای مشتری تخصیص‌داده‌شده
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
