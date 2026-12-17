<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\FaqFile;
use Illuminate\Database\Seeder;

/**
 * سوالات نمونه‌ی طراحی Stitch (config/site.php → faqs) را وارد جدول می‌کند؛ فقط وقتی جدول خالی است.
 * اختیاری: php artisan db:seed --class=FaqSeeder
 * این‌ها نمونه‌اند (فایل‌هایشان وجود ندارد)؛ قبل از انتشار با محتوای واقعی جایگزین شوند.
 */
class FaqSeeder extends Seeder
{
    public function run(): void
    {
        if (Faq::exists()) {
            return;
        }

        // صفحه‌ها جدیدترین را اول نشان می‌دهند؛ برعکس وارد می‌کنیم تا ترتیب نمونه حفظ شود
        foreach (array_reverse(config('site.faqs', [])) as $item) {
            $faq = Faq::create(['question' => $item['question'], 'answer' => $item['answer']]);
            $faq->syncTags($item['tags']);

            foreach ($item['files'] as $i => $file) {
                FaqFile::create([
                    'faq_id' => $faq->id, 'title' => $file['title'], 'name' => $file['name'],
                    'size' => $file['size'], 'url' => $file['url'], 'sort_order' => $i,
                ]);
            }
        }
    }
}
