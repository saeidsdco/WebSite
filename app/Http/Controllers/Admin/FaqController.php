<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqFile;
use App\Models\Tag;
use App\Support\Fa;
use App\Support\RichText;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** معرفی سوالات متداول (فقط Gate admin؛ در routes با middleware can:admin). */
class FaqController extends Controller
{
    public function index(): View
    {
        return view('admin.faqs.index', [
            'faqs' => Faq::with(['files', 'tags'])->orderByDesc('id')->get(),
            'tags' => Faq::availableTags(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            $faq = Faq::create($data['faq']);
            $faq->syncTags($data['tags']);
            $this->syncFiles($faq, $data['files']);
        });

        return redirect()->route('admin.faqs.index')->with('status', 'سوال متداول اضافه و منتشر شد.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($faq, $data) {
            $faq->update($data['faq']);
            $faq->syncTags($data['tags']);
            $this->syncFiles($faq, $data['files']);
        });

        return redirect()->route('admin.faqs.index')->with('status', 'تغییرات سوال متداول ذخیره شد.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()->route('admin.faqs.index')->with('status', 'سوال متداول حذف شد.');
    }

    /**
     * فهرست فایل‌های فرم را با دیتابیس یکی می‌کند:
     * ردیف دارای id = فایل موجود (فقط عنوان/حجم عوض می‌شود)، ردیف دارای upload = فایل جدید،
     * ردیف دارای url = لینک جدید؛ فایل‌های موجودی که در فرم نیستند حذف می‌شوند.
     */
    private function syncFiles(Faq $faq, array $rows): void
    {
        $existing = $faq->files()->get()->keyBy('id');
        $keep = [];
        $order = 0;

        foreach ($rows as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $size = trim((string) ($row['size'] ?? ''));
            $upload = $row['upload'] ?? null;

            if (! empty($row['id'])) {
                $file = $existing->get((int) $row['id']);
                if (! $file) {
                    continue; // فایلِ سوال دیگری یا حذف‌شده
                }
                $file->update(['title' => $title ?: $file->name, 'size' => $size ?: $file->size, 'sort_order' => $order++]);
            } elseif ($upload instanceof UploadedFile) {
                $name = mb_substr(basename(str_replace('\\', '/', $upload->getClientOriginalName())), 0, 255);
                $extension = strtolower($upload->getClientOriginalExtension());
                $file = $faq->files()->create([
                    'title' => $title ?: pathinfo($name, PATHINFO_FILENAME),
                    'name' => $name,
                    'size' => $size ?: Fa::fileSize((int) $upload->getSize()),
                    // نام تصادفی روی دیسک؛ پسوند قبلاً با فهرست مجاز کنترل شده است
                    'path' => $upload->storeAs(FaqFile::DIRECTORY, Str::uuid()->toString().'.'.$extension, FaqFile::DISK),
                    'sort_order' => $order++,
                ]);
            } elseif (! empty($row['url'])) {
                $name = FaqFile::nameFromUrl($row['url']);
                $file = $faq->files()->create([
                    'title' => $title ?: $name,
                    'name' => $name,
                    'size' => $size ?: 'لینک مستقیم',
                    'url' => $row['url'],
                    'sort_order' => $order++,
                ]);
            } else {
                continue;
            }

            $keep[] = $file->id;
        }

        $existing->except($keep)->each->delete();
    }

    /** @return array{faq: array<string, string>, tags: array<int, string>, files: array<int, array<string, mixed>>} */
    private function validated(Request $request): array
    {
        // متن پاسخ از ویرایشگر به‌صورت HTML می‌آید؛ قبل از اعتبارسنجی فقط پررنگ/رنگ/خط جدید نگه داشته می‌شود
        $answer = $request->input('answer');
        $request->merge(['answer' => is_string($answer) ? RichText::sanitize($answer) : null]);

        $data = $request->validate([
            'tags' => ['required', 'array', 'min:1', 'max:'.Tag::MAX_PER_ITEM],
            'tags.*' => ['required', 'string', 'max:'.Tag::MAX_LENGTH],
            'question' => ['required', 'string', 'max:300'],
            'answer' => ['required', 'string', 'max:30000', function (string $attribute, mixed $value, Closure $fail) {
                if (mb_strlen(RichText::plain((string) $value)) > 5000) {
                    $fail('متن پاسخ حداکثر ۵۰۰۰ کاراکتر باشد.');
                }
            }],
            'files' => ['nullable', 'array', 'max:'.FaqFile::MAX_PER_FAQ],
            'files.*.id' => ['nullable', 'integer'],
            'files.*.title' => ['nullable', 'string', 'max:150'],
            'files.*.size' => ['nullable', 'string', 'max:50'],
            'files.*.url' => ['nullable', 'url:http,https', 'max:1000'],
            'files.*.upload' => ['nullable', 'file', 'extensions:'.implode(',', FaqFile::EXTENSIONS)],
        ], [
            'tags.required' => 'دست‌کم یک گروه برای سوال وارد کنید.',
            'tags.min' => 'دست‌کم یک گروه برای سوال وارد کنید.',
            'tags.max' => 'برای هر سوال حداکثر '.Fa::digits(Tag::MAX_PER_ITEM).' گروه ثبت می‌شود.',
            'tags.*.required' => 'نام گروه نمی‌تواند خالی باشد.',
            'tags.*.max' => 'نام هر گروه حداکثر '.Fa::digits(Tag::MAX_LENGTH).' کاراکتر باشد.',
            'question.required' => 'عنوان سوال را وارد کنید.',
            'question.max' => 'عنوان سوال حداکثر ۳۰۰ کاراکتر باشد.',
            'answer.required' => 'متن پاسخ را وارد کنید.',
            'answer.max' => 'متن پاسخ حداکثر ۵۰۰۰ کاراکتر باشد.',
            'files.max' => 'برای هر سوال حداکثر '.Fa::digits(FaqFile::MAX_PER_FAQ).' فایل پیوست می‌شود.',
            'files.*.title.max' => 'عنوان فایل حداکثر ۱۵۰ کاراکتر باشد.',
            'files.*.size.max' => 'حجم فایل حداکثر ۵۰ کاراکتر باشد.',
            'files.*.url.url' => 'لینک فایل باید با http:// یا https:// شروع شود.',
            'files.*.url.max' => 'لینک فایل بیش از حد طولانی است.',
            'files.*.upload.uploaded' => 'بارگذاری فایل انجام نشد؛ حجم آن از حد آپلود هاست (تنظیمات PHP) بیشتر است. آن را با «لینک مستقیم» اضافه کنید.',
            'files.*.upload.file' => 'فایل پیوست معتبر نیست.',
            'files.*.upload.extensions' => 'نوع این فایل مجاز نیست. پسوندهای مجاز: '.implode('، ', FaqFile::EXTENSIONS),
        ]);

        return [
            'faq' => ['question' => trim($data['question']), 'answer' => $data['answer']],
            'tags' => array_values($data['tags']),
            'files' => array_values($data['files'] ?? []),
        ];
    }
}
