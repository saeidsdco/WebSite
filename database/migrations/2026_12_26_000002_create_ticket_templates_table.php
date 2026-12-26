<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_templates', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 150)->unique();
            $table->text('template_text');
            $table->timestamps();
        });

        // حفظ سه پاسخ آماده‌ی قبلی هنگام انتقال از کد ثابت به پایگاه‌داده
        $now = now();
        DB::table('ticket_templates')->insert([
            [
                'subject' => 'بروزرسانی نسخه',
                'template_text' => 'با سلام، لطفاً آخرین نسخه نرم‌افزار را از بخش «ابزار مورد نیاز» دریافت و نصب بفرمایید و مجدداً بررسی نمایید.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'subject' => 'درخواست AnyDesk',
                'template_text' => 'با سلام، لطفاً کد AnyDesk سیستم خود را ارسال فرمایید تا کارشناس فنی به‌صورت ریموت بررسی نماید.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'subject' => 'رفع مشکل',
                'template_text' => 'با سلام، مورد بررسی و برطرف شد. در صورت نیاز مجدد در همین تیکت اطلاع دهید.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_templates');
    }
};
