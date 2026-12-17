<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** عنوان دسته‌بندی‌های ثابت قبلی سوالات متداول؛ به تگ تبدیل می‌شوند. */
    private const OLD_FAQ_CATEGORIES = [
        'troubleshoot' => 'خطاها و عیب‌یابی',
        'install' => 'نصب و راه‌اندازی',
        'license' => 'لایسنس و انتقال',
        'tax' => 'سامانه مودیان',
    ];

    public function up(): void
    {
        // تگ (گروه) قابل‌تعریف؛ scope = بخشی که تگ مال آن است (faq و بعداً ابزار، آموزش و …)
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 30);
            $table->string('name', 50);
            $table->timestamps();
            $table->unique(['scope', 'name']);
        });

        // اتصال چندبه‌چند تگ به هر مدل (taggable_type = نام کوتاه مدل در morphMap)
        Schema::create('taggables', function (Blueprint $table) {
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->string('taggable_type', 30);
            $table->unsignedBigInteger('taggable_id');
            $table->primary(['tag_id', 'taggable_type', 'taggable_id']);
            $table->index(['taggable_type', 'taggable_id']);
        });

        // دسته‌بندی تکی سوالات موجود → یک تگ برای هر سوال
        $now = now();
        $tagIds = [];
        foreach (DB::table('faqs')->select('id', 'category')->orderBy('id')->get() as $faq) {
            $name = self::OLD_FAQ_CATEGORIES[$faq->category] ?? $faq->category;
            if ($name === null || $name === '') {
                continue;
            }
            $tagIds[$name] ??= DB::table('tags')->insertGetId(['scope' => 'faq', 'name' => $name, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('taggables')->insert(['tag_id' => $tagIds[$name], 'taggable_type' => 'faq', 'taggable_id' => $faq->id]);
        }

        Schema::table('faqs', fn (Blueprint $table) => $table->dropIndex(['category']));
        Schema::table('faqs', fn (Blueprint $table) => $table->dropColumn('category'));
    }

    public function down(): void
    {
        Schema::table('faqs', fn (Blueprint $table) => $table->string('category', 30)->default('troubleshoot')->index());

        // اولین تگ هر سوال دوباره دسته‌بندی آن می‌شود (اگر یکی از چهار دسته‌ی قدیمی باشد)
        $keys = array_flip(self::OLD_FAQ_CATEGORIES);
        $rows = DB::table('taggables')->join('tags', 'tags.id', '=', 'taggables.tag_id')
            ->where('taggable_type', 'faq')->orderBy('tags.id')->get(['taggable_id', 'name']);
        foreach ($rows->unique('taggable_id') as $row) {
            if (isset($keys[$row->name])) {
                DB::table('faqs')->where('id', $row->taggable_id)->update(['category' => $keys[$row->name]]);
            }
        }

        Schema::dropIfExists('taggables');
        Schema::dropIfExists('tags');
    }
};
