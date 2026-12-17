<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqFile;
use App\Support\Fa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** معرفی سوالات متداول (فقط Gate admin؛ در routes با middleware can:admin). */
class FaqController extends Controller
{
    public function index(): View
    {
        return view('admin.faqs.index', [
            'faqs' => Faq::with('files')->orderByDesc('id')->get(),
            'categories' => Faq::categories(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            $faq = Faq::create($data['faq']);
            $this->syncFiles($faq, $data['files']);
        });

        return redirect()->route('admin.faqs.index')->with('status', 'سوال متداول اضافه و منتشر شد.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($faq, $data) {
            $faq->update($data['faq']);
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

    /** @return array{faq: array<string, string>, files: array<int, array<string, mixed>>} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Faq::categories()))],
            'question' => ['required', 'string', 'max:300'],
            'answer' => ['required', 'string', 'max:5000'],
            'files' => ['nullable', 'array', 'max:'.FaqFile::MAX_PER_FAQ],
            'files.*.id' => ['nullable', 'integer'],
            'files.*.title' => ['nullable', 'string', 'max:150'],
            'files.*.size' => ['nullable', 'string', 'max:50'],
            'files.*.url' => ['nullable', 'url:http,https', 'max:1000'],
            'files.*.upload' => ['nullable', 'file', 'max:'.FaqFile::MAX_KB, 'extensions:'.implode(',', FaqFile::EXTENSIONS)],
        ], [
            'category.required' => 'دسته‌بندی را انتخاب کنید.',
            'category.in' => 'دسته‌بندی انتخاب‌شده معتبر نیست.',
            'question.required' => 'عنوان سوال را وارد کنید.',
            'question.max' => 'عنوان سوال حداکثر ۳۰۰ کاراکتر باشد.',
            'answer.required' => 'متن پاسخ را وارد کنید.',
            'answer.max' => 'متن پاسخ حداکثر ۵۰۰۰ کاراکتر باشد.',
            'files.max' => 'برای هر سوال حداکثر '.Fa::digits(FaqFile::MAX_PER_FAQ).' فایل پیوست می‌شود.',
            'files.*.title.max' => 'عنوان فایل حداکثر ۱۵۰ کاراکتر باشد.',
            'files.*.size.max' => 'حجم فایل حداکثر ۵۰ کاراکتر باشد.',
            'files.*.url.url' => 'لینک فایل باید با http:// یا https:// شروع شود.',
            'files.*.url.max' => 'لینک فایل بیش از حد طولانی است.',
            'files.*.upload.uploaded' => 'بارگذاری فایل انجام نشد؛ حجم آن از حد مجاز سرور بیشتر است.',
            'files.*.upload.file' => 'فایل پیوست معتبر نیست.',
            'files.*.upload.max' => 'حجم هر فایل پیوست حداکثر '.Fa::digits((int) (FaqFile::MAX_KB / 1024)).' مگابایت باشد.',
            'files.*.upload.extensions' => 'نوع این فایل مجاز نیست. پسوندهای مجاز: '.implode('، ', FaqFile::EXTENSIONS),
        ]);

        return [
            'faq' => ['category' => $data['category'], 'question' => trim($data['question']), 'answer' => trim($data['answer'])],
            'files' => array_values($data['files'] ?? []),
        ];
    }
}
