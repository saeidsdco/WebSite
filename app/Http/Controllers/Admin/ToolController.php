<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Models\Tool;
use App\Support\Fa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** معرفی ابزار (فقط Gate admin؛ در routes با middleware can:admin). */
class ToolController extends Controller
{
    public function index(): View
    {
        return view('admin.tools.index', [
            'tools' => Tool::with('tags')->orderBy('sort_order')->orderBy('id')->get(),
            'tags' => Tool::availableTags(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $tool = DB::transaction(function () use ($data) {
            $tool = Tool::create($data['tool'] + [
                'tone' => Tool::ICON_TONES[$data['tool']['icon']] ?? 'slate',
                'sort_order' => (int) Tool::max('sort_order') + 1,
            ] + $this->fileAttributes(null, $data));
            $tool->syncTags($data['tags']);

            return $tool;
        });

        return redirect()->route('admin.tools.index')->with('status', "ابزار «{$tool->title}» اضافه شد.");
    }

    public function update(Request $request, Tool $tool): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($tool, $data) {
            $tool->update($data['tool'] + $this->fileAttributes($tool, $data));
            $tool->syncTags($data['tags']);
        });

        return redirect()->route('admin.tools.index')->with('status', "تغییرات ابزار «{$tool->title}» ذخیره شد.");
    }

    /** دکمه‌های «سایت عمومی / پنل کاربر» جدول: روشن/خاموش کردن محل نمایش. */
    public function toggle(Request $request, Tool $tool): RedirectResponse
    {
        $field = $request->validate(['field' => ['required', Rule::in(['show_public', 'show_portal'])]])['field'];
        $tool->update([$field => ! $tool->{$field}]);

        $place = $field === 'show_public' ? 'سایت عمومی' : 'پنل کاربر';

        return redirect()->route('admin.tools.index')->with('status', "ابزار «{$tool->title}» در {$place} ".($tool->{$field} ? 'نمایش داده می‌شود.' : 'پنهان شد.'));
    }

    public function destroy(Tool $tool): RedirectResponse
    {
        $tool->delete();

        return redirect()->route('admin.tools.index')->with('status', "ابزار «{$tool->title}» حذف شد.");
    }

    /**
     * منبع فایل: «آپلود» با فایل تازه → فایل قبلی/لینک کنار می‌رود؛ «لینک» با آدرس → فایل قبلی پاک می‌شود.
     * اگر چیز تازه‌ای داده نشده باشد منبع فعلی دست‌نخورده می‌ماند.
     *
     * @return array<string, string|null>
     */
    private function fileAttributes(?Tool $tool, array $data): array
    {
        $upload = $data['file'];

        if ($data['source'] === 'upload' && $upload instanceof UploadedFile) {
            $tool?->deleteFile();
            $name = mb_substr(basename(str_replace('\\', '/', $upload->getClientOriginalName())), 0, 255);

            return [
                // نام تصادفی روی دیسک؛ پسوند قبلاً با فهرست مجاز کنترل شده است
                'file_path' => $upload->storeAs(Tool::DIRECTORY, Str::uuid()->toString().'.'.strtolower($upload->getClientOriginalExtension()), Tool::DISK),
                'file_name' => $name,
                'url' => null,
            ];
        }

        if ($data['source'] === 'link' && $data['url']) {
            $tool?->deleteFile();

            return ['file_path' => null, 'file_name' => null, 'url' => $data['url']];
        }

        return [];
    }

    /** @return array{tool: array<string, mixed>, tags: array<int, string>, source: string, file: ?UploadedFile, url: ?string} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'tags' => ['required', 'array', 'min:1', 'max:'.Tag::MAX_PER_ITEM],
            'tags.*' => ['required', 'string', 'max:'.Tag::MAX_LENGTH],
            'title' => ['required', 'string', 'max:150'],
            'version' => ['nullable', 'string', 'max:60'],
            'size' => ['nullable', 'string', 'max:80'],
            'btn_label' => ['nullable', 'string', 'max:50'],
            'badge' => ['nullable', 'string', 'max:50'],
            'icon' => ['required', Rule::in(array_keys(Tool::ICONS))],
            'description' => ['nullable', 'string', 'max:500'],
            'source' => ['required', Rule::in(['upload', 'link'])],
            'url' => ['nullable', 'url:http,https', 'max:1000'],
            'file' => ['nullable', 'file', 'extensions:'.implode(',', Tool::EXTENSIONS)],
        ], [
            'tags.required' => 'دست‌کم یک دسته‌بندی برای ابزار وارد کنید.',
            'tags.min' => 'دست‌کم یک دسته‌بندی برای ابزار وارد کنید.',
            'tags.max' => 'برای هر ابزار حداکثر '.Fa::digits(Tag::MAX_PER_ITEM).' دسته‌بندی ثبت می‌شود.',
            'tags.*.required' => 'نام دسته‌بندی نمی‌تواند خالی باشد.',
            'tags.*.max' => 'نام هر دسته‌بندی حداکثر '.Fa::digits(Tag::MAX_LENGTH).' کاراکتر باشد.',
            'title.required' => 'نام ابزار را وارد کنید.',
            'title.max' => 'نام ابزار حداکثر ۱۵۰ کاراکتر باشد.',
            'version.max' => 'نسخه حداکثر ۶۰ کاراکتر باشد.',
            'size.max' => 'حجم و سیستم‌عامل حداکثر ۸۰ کاراکتر باشد.',
            'btn_label.max' => 'عنوان دکمه دانلود حداکثر ۵۰ کاراکتر باشد.',
            'badge.max' => 'برچسب کارت حداکثر ۵۰ کاراکتر باشد.',
            'icon.required' => 'آیکن ابزار را انتخاب کنید.',
            'icon.in' => 'آیکن انتخاب‌شده معتبر نیست.',
            'description.max' => 'توضیحات حداکثر ۵۰۰ کاراکتر باشد.',
            'url.url' => 'آدرس فایل باید با http:// یا https:// شروع شود.',
            'url.max' => 'آدرس فایل بیش از حد طولانی است.',
            'file.uploaded' => 'بارگذاری فایل انجام نشد؛ حجم آن از حد آپلود هاست (تنظیمات PHP) بیشتر است. آن را با «لینک مستقیم دانلود» ثبت کنید.',
            'file.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'file.extensions' => 'نوع این فایل مجاز نیست. پسوندهای مجاز: '.implode('، ', Tool::EXTENSIONS),
        ]);

        $text = fn (string $key) => trim((string) ($data[$key] ?? '')) ?: null;

        return [
            'tool' => [
                'title' => trim($data['title']),
                'version' => $text('version'),
                'size' => $text('size'),
                'btn_label' => $text('btn_label') ?? 'دانلود ابزار',
                'badge' => $text('badge'),
                'icon' => $data['icon'],
                'description' => $text('description'),
                'show_public' => $request->boolean('show_public'),
                'show_portal' => $request->boolean('show_portal'),
            ],
            'tags' => array_values($data['tags']),
            'source' => $data['source'],
            'file' => $request->file('file'),
            'url' => $text('url'),
        ];
    }
}
