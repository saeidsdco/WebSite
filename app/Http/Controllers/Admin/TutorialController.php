<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Tag;
use App\Models\Tutorial;
use App\Support\Fa;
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
        $data = $this->validated($request, $tutorial);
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
     * مدیریت منبع رسانه: آپارات با iframe یا بارگذاری فایل ویدئویی.
     * خالی بودن منبع یعنی محتوای متنی؛ در ویرایش، فایل ویدئویی فعلی بدون انتخاب فایل تازه حفظ می‌شود.
     *
     * @return array<string, mixed>
     */
    private function mediaAttributes(?Tutorial $tutorial, array $data): array
    {
        if ($data['source'] === 'aparat') {
            $tutorial?->deleteFile();

            return ['file_path' => null, 'file_name' => null, 'url' => $data['iframe_src']];
        }

        if ($data['source'] === 'upload') {
            if ($data['file'] instanceof UploadedFile) {
                $tutorial?->deleteFile();

                return [
                    'file_path' => $data['file']->storeAs(Tutorial::DIRECTORY, Str::uuid()->toString().'.'.strtolower($data['file']->getClientOriginalExtension()), Tutorial::DISK),
                    'file_name' => mb_substr(basename(str_replace('\\', '/', $data['file']->getClientOriginalName())), 0, 255),
                    'url' => null,
                ];
            }

            // در ویرایش، با انتخاب «بارگذاری فایل» و بدون فایل تازه، فایل قبلی حفظ می‌شود.
            return ['url' => null];
        }

        // هیچ منبع رسانه‌ای انتخاب نشده است؛ آموزش متنی ذخیره می‌شود.
        $tutorial?->deleteFile();

        return ['file_path' => null, 'file_name' => null, 'url' => null];
    }

    /** @return array{tutorial: array<string, mixed>, tags: array<int, string>, source: ?string, file: ?UploadedFile, iframe_src: ?string} */
    private function validated(Request $request, ?Tutorial $tutorial = null): array
    {
        // متن ویرایشگر قبل از اعتبارسنجی پاک‌سازی می‌شود (فقط تگ‌های مجاز RichText می‌مانند)
        $content = $request->input('content');
        $request->merge(['content' => is_string($content) ? RichText::sanitize($content) : null]);

        $data = $request->validate([
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'tags' => ['required', 'array', 'min:1', 'max:'.Tag::MAX_PER_ITEM],
            'tags.*' => ['required', 'string', 'max:'.Tag::MAX_LENGTH],
            'published_at' => ['required', 'string', 'max:10'],
            'title' => ['required', 'string', 'max:200'],
            'source' => ['nullable', Rule::in(['aparat', 'upload'])],
            'duration' => ['nullable', 'date_format:H:i'],
            'iframe_code' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'mimes:mp4,webm,ogv,ogg,mov,m4v', 'extensions:mp4,webm,ogv,ogg,mov,m4v'],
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
            'published_at.max' => 'تاریخ انتشار معتبر نیست.',
            'title.required' => 'عنوان آموزش را وارد کنید.',
            'title.max' => 'عنوان آموزش حداکثر ۲۰۰ کاراکتر باشد.',
            'source.in' => 'منبع محتوا معتبر نیست.',
            'duration.date_format' => 'مدت زمان را به شکل ساعت و دقیقه انتخاب کنید.',
            'iframe_code.max' => 'کد iframe بیش از حد طولانی است.',
            'file.uploaded' => 'بارگذاری فایل انجام نشد؛ حجم آن از حد آپلود هاست بیشتر است.',
            'file.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'file.mimes' => 'فقط فایل ویدئویی با فرمت MP4، WebM، OGG، OGV، MOV یا M4V پذیرفته می‌شود.',
            'file.extensions' => 'پسوند فایل باید یکی از MP4، WebM، OGG، OGV، MOV یا M4V باشد.',
            'content.max' => 'متن آموزش بیش از حد طولانی است.',
        ]);

        $publishedAt = Fa::fromJalali($data['published_at'] ?? null);
        if (! $publishedAt) {
            throw ValidationException::withMessages(['published_at' => 'تاریخ انتشار را به شکل شمسی معتبر وارد کنید؛ مانند ۱۴۰۵/۱۲/۲۹.']);
        }

        $source = $data['source'] ?? null;
        $iframeCode = trim((string) ($data['iframe_code'] ?? ''));
        $iframeSrc = $source === 'aparat' ? $this->normalizeAparatIframe($iframeCode) : null;

        if ($source === 'aparat' && ! $iframeSrc) {
            throw ValidationException::withMessages(['iframe_code' => 'کد iframe آپارات را وارد کنید.']);
        }

        $file = $request->file('file');
        $hasUploadedFile = $file instanceof UploadedFile;
        $hasExistingFile = (bool) $tutorial?->file_path;

        if ($source === 'upload' && ! $hasUploadedFile && ! $hasExistingFile) {
            throw ValidationException::withMessages(['file' => 'فایل ویدئویی را انتخاب کنید.']);
        }

        $isMedia = $source === 'aparat' || ($source === 'upload' && ($hasUploadedFile || $hasExistingFile));
        $hasText = trim(RichText::plain((string) ($data['content'] ?? ''))) !== '';

        if (! $isMedia && ! $hasText) {
            throw ValidationException::withMessages(['content' => 'متن آموزش را وارد کنید.']);
        }

        return [
            'tags' => array_values($data['tags']),
            'source' => $source,
            'file' => $file,
            'iframe_src' => $iframeSrc,
            'tutorial' => [
                'product_id' => $data['product_id'] ?? null,
                'published_at' => $publishedAt,
                'title' => trim($data['title']),
                // نوع فقط یک جزئیات فنی برای انتخاب روش نمایش است و در رابط کاربری نشان داده نمی‌شود.
                'kind' => $isMedia ? 'video' : 'article',
                'duration' => trim(Fa::latin((string) ($data['duration'] ?? ''))) ?: null,
                'content' => $hasText ? $data['content'] : null,
                'show_public' => $request->boolean('show_public'),
                'show_portal' => $request->boolean('show_portal'),
            ],
        ];
    }

    /**
     * فقط آدرس embed رسمی آپارات از کد iframe استخراج می‌شود؛ خود HTML ورودی ذخیره یا اجرا نمی‌شود.
     */
    private function normalizeAparatIframe(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (preg_match('~<iframe\b~i', $value)) {
            if (! preg_match('~<iframe\b[^>]*\bsrc\s*=\s*("[^"]+"|\'[^\']+\'|[^\s>]+)~i', $value, $matches)) {
                return null;
            }

            $value = trim($matches[1], "\"'");
        }

        $value = html_entity_decode(trim($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $parts = parse_url($value);
        if (! is_array($parts) || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host !== 'aparat.com' && ! str_ends_with($host, '.aparat.com')) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '');
        if (preg_match('~^/video/video/embed/videohash/([A-Za-z0-9_-]+)(?:/vt/frame)?/?$~', $path, $matches)
            || preg_match('~^/(?:v|video)/([A-Za-z0-9_-]+)/?$~', $path, $matches)) {
            return 'https://www.aparat.com/video/video/embed/videohash/'.$matches[1].'/vt/frame';
        }

        return null;
    }
}
