<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Tag;
use App\Models\Tutorial;
use App\Support\RichText;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** مدیریت آموزش‌ها (فقط Gate admin؛ در routes با middleware can:admin). */
class TutorialController extends Controller
{
    public function index(): View
    {
        return view('admin.tutorials.index', [
            'tutorials' => Tutorial::with(['product', 'tags'])->orderByRaw('published_at IS NULL')->orderByDesc('published_at')->orderByDesc('id')->get(),
            'tags' => Tutorial::availableTags(),
            'products' => Product::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $tutorial = Tutorial::create($data['tutorial'] + $this->mediaAttributes(null, $data));
        $tutorial->syncTags($data['tags']);

        return redirect()->route('admin.tutorials.index')->with('status', "آموزش «{$tutorial->title}» منتشر شد.");
    }

    public function update(Request $request, Tutorial $tutorial): RedirectResponse
    {
        $data = $this->validated($request);
        $tutorial->update($data['tutorial'] + $this->mediaAttributes($tutorial, $data));
        $tutorial->syncTags($data['tags']);

        return redirect()->route('admin.tutorials.index')->with('status', "تغییرات آموزش «{$tutorial->title}» ذخیره شد.");
    }

    /** دکمه‌های «سایت عمومی / پنل کاربر» جدول: روشن/خاموش کردن محل نمایش. */
    public function toggle(Request $request, Tutorial $tutorial): RedirectResponse
    {
        $field = $request->validate(['field' => ['required', Rule::in(['show_public', 'show_portal'])]])['field'];
        $tutorial->update([$field => ! $tutorial->{$field}]);

        $place = $field === 'show_public' ? 'سایت عمومی' : 'پنل کاربر';

        return redirect()->route('admin.tutorials.index')->with('status', "آموزش «{$tutorial->title}» در {$place} ".($tutorial->{$field} ? 'نمایش داده می‌شود.' : 'پنهان شد.'));
    }

    public function destroy(Tutorial $tutorial): RedirectResponse
    {
        $tutorial->delete();

        return redirect()->route('admin.tutorials.index')->with('status', "آموزش «{$tutorial->title}» حذف شد.");
    }

    /**
     * منبع ویدیو: «آپلود» با فایل تازه → فایل قبلی/لینک کنار می‌رود؛ «آپارات» با آدرس → فایل قبلی پاک می‌شود.
     * مقاله‌ی متنی ویدیو ندارد. اگر چیز تازه‌ای داده نشده باشد منبع فعلی دست‌نخورده می‌ماند.
     *
     * @return array<string, string|null>
     */
    private function mediaAttributes(?Tutorial $tutorial, array $data): array
    {
        if ($data['tutorial']['kind'] === 'article') {
            $tutorial?->deleteFile();

            return ['file_path' => null, 'file_name' => null, 'url' => null];
        }

        $upload = $data['file'];
        if ($data['source'] === 'upload' && $upload instanceof UploadedFile) {
            $tutorial?->deleteFile();

            return [
                'file_path' => $upload->storeAs(Tutorial::DIRECTORY, Str::uuid()->toString().'.zip', Tutorial::DISK),
                'file_name' => mb_substr(basename(str_replace('\\', '/', $upload->getClientOriginalName())), 0, 255),
                'url' => null,
            ];
        }

        if ($data['source'] === 'aparat' && $data['url']) {
            $tutorial?->deleteFile();

            return ['file_path' => null, 'file_name' => null, 'url' => $data['url']];
        }

        return [];
    }

    /** @return array{tutorial: array<string, mixed>, source: string, file: ?UploadedFile, url: ?string} */
    private function validated(Request $request): array
    {
        // متن ویرایشگر قبل از اعتبارسنجی پاک‌سازی می‌شود (فقط تگ‌های مجاز RichText می‌مانند)
        $content = $request->input('content');
        $request->merge(['content' => is_string($content) ? RichText::sanitize($content) : null]);

        $data = $request->validate([
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'tags' => ['required', 'array', 'min:1', 'max:'.Tag::MAX_PER_ITEM],
            'tags.*' => ['required', 'string', 'max:'.Tag::MAX_LENGTH],
            'published_at' => ['required', 'date_format:Y-m-d'],
            'title' => ['required', 'string', 'max:200'],
            'kind' => ['required', Rule::in(array_keys(Tutorial::KINDS))],
            'duration' => ['nullable', 'string', 'max:30'],
            'source' => ['nullable', Rule::in(['aparat', 'upload'])],
            'url' => ['nullable', 'url:http,https', 'max:1000'],
            'file' => ['nullable', 'file', 'extensions:zip'],
            'content' => ['nullable', 'string', 'max:200000', function (string $attribute, mixed $value, Closure $fail) {
                if (mb_strlen(RichText::plain((string) $value)) > 20000) {
                    $fail('متن آموزش حداکثر ۲۰٬۰۰۰ کاراکتر باشد.');
                }
            }],
        ], [
            'product_id.exists' => 'نرم‌افزار انتخاب‌شده معتبر نیست.',
            'tags.required' => 'دست‌کم یک گروه برای آموزش انتخاب یا تعریف کنید.',
            'tags.min' => 'دست‌کم یک گروه برای آموزش انتخاب یا تعریف کنید.',
            'tags.max' => 'برای هر آموزش حداکثر '.Tag::MAX_PER_ITEM.' گروه ثبت می‌شود.',
            'tags.*.required' => 'نام گروه نمی‌تواند خالی باشد.',
            'tags.*.max' => 'نام هر گروه حداکثر '.Tag::MAX_LENGTH.' کاراکتر باشد.',
            'published_at.required' => 'تاریخ انتشار را انتخاب کنید.',
            'published_at.date_format' => 'تاریخ انتشار معتبر نیست.',
            'title.required' => 'عنوان آموزش را وارد کنید.',
            'title.max' => 'عنوان آموزش حداکثر ۲۰۰ کاراکتر باشد.',
            'kind.required' => 'نوع آموزش را انتخاب کنید.',
            'kind.in' => 'نوع آموزش معتبر نیست.',
            'duration.max' => 'مدت آموزش حداکثر ۳۰ کاراکتر باشد.',
            'url.url' => 'آدرس ویدیو باید با http:// یا https:// شروع شود.',
            'url.max' => 'آدرس ویدیو بیش از حد طولانی است.',
            'file.uploaded' => 'بارگذاری فایل انجام نشد؛ حجم آن از حد آپلود هاست (تنظیمات PHP) بیشتر است. ویدیو را با «لینک آپارات» ثبت کنید.',
            'file.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'file.extensions' => 'فقط فایل فشرده ZIP پذیرفته می‌شود.',
            'content.max' => 'متن آموزش بیش از حد طولانی است.',
        ]);

        $text = fn (string $key) => trim((string) ($data[$key] ?? '')) ?: null;
        $hasText = trim(RichText::plain((string) ($data['content'] ?? ''))) !== '';

        if ($data['kind'] === 'article' && ! $hasText) {
            throw ValidationException::withMessages(['content' => 'متن مقاله آموزشی را وارد کنید.']);
        }

        return [
            'tags' => array_values($data['tags']),
            'tutorial' => [
                'product_id' => $data['product_id'] ?? null,
                'published_at' => $data['published_at'],
                'title' => trim($data['title']),
                'kind' => $data['kind'],
                'duration' => $text('duration'),
                'content' => $hasText ? $data['content'] : null,
                'show_public' => $request->boolean('show_public'),
                'show_portal' => $request->boolean('show_portal'),
            ],
            'source' => $data['source'] ?? 'aparat',
            'file' => $request->file('file'),
            'url' => $text('url'),
        ];
    }
}
