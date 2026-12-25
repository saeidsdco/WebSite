<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use App\\Models\\OtherSoftware;
use Illuminate\\Contracts\\View\\View;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Storage;
use Illuminate\\Validation\\ValidationException;
use Symfony\\Component\\HttpFoundation\\StreamedResponse;

class OtherSoftwareController extends Controller
{
    public function index(): View
    {
        return view('admin.other-software.index', [
            'softwareItems' => OtherSoftware::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);
        $attributes = $data['file_source'] === 'upload'
            ? OtherSoftware::fileAttributes($request->file('file')) + ['file_url' => null]
            : $this->directFileAttributes($data['file_url']);

        OtherSoftware::query()->create(['name' => $data['name']] + $attributes);

        return redirect()->route('admin.other-software.index')->with('status', 'نرم‌افزار با موفقیت اضافه شد.');
    }

    public function update(Request $request, OtherSoftware $otherSoftware): RedirectResponse
    {
        $data = $this->validated($request, false, $otherSoftware);
        $upload = $request->file('file');
        $directUrl = $data['file_url'];
        $oldPath = $otherSoftware->file_path;
        $attributes = [];

        if ($data['file_source'] === 'upload' && $upload) {
            $attributes = OtherSoftware::fileAttributes($upload) + ['file_url' => null];
        } elseif ($data['file_source'] === 'link' && $directUrl) {
            $attributes = $this->directFileAttributes($directUrl);
        }

        $otherSoftware->update(['name' => $data['name']] + $attributes);

        if ($oldPath && $attributes) {
            Storage::disk(OtherSoftware::DISK)->delete($oldPath);
        }

        return redirect()->route('admin.other-software.index')->with('status', 'اطلاعات نرم‌افزار ویرایش شد.');
    }

    public function destroy(OtherSoftware $otherSoftware): RedirectResponse
    {
        $otherSoftware->delete();

        return redirect()->route('admin.other-software.index')->with('status', 'نرم‌افزار و فایل آن حذف شدند.');
    }

    /** دانلود فایل آپلودشده یا انتقال به نشانی مستقیم ثبت‌شده. */
    public function download(OtherSoftware $otherSoftware): RedirectResponse|StreamedResponse
    {
        if ($otherSoftware->file_url) {
            return redirect()->away($otherSoftware->file_url);
        }

        abort_unless($otherSoftware->file_path && Storage::disk(OtherSoftware::DISK)->exists($otherSoftware->file_path), 404);

        return Storage::disk(OtherSoftware::DISK)->download($otherSoftware->file_path, $otherSoftware->file_name);
    }

    /** @return array{file_path:string,file_name:string,file_size:int,file_url:string} */
    private function directFileAttributes(string $url): array
    {
        $path = parse_url($url, PHP_URL_PATH);
        $name = basename(is_string($path) ? $path : '');

        return [
            'file_path' => '',
            'file_name' => mb_substr($name !== '' ? rawurldecode($name) : 'دانلود مستقیم', 0, 255),
            'file_size' => 0,
            'file_url' => $url,
        ];
    }

    /** @return array{name:string,file_source:string,file_url:?string} */
    private function validated(Request $request, bool $creating, ?OtherSoftware $otherSoftware = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'file_source' => ['required', 'in:upload,link'],
            'file' => ['nullable', 'file', 'extensions:exe', 'max:512000'],
            'file_url' => ['nullable', 'url:http,https', 'max:2048'],
        ], [
            'name.required' => 'نام نرم‌افزار را وارد کنید.',
            'name.max' => 'نام نرم‌افزار حداکثر ۱۵۰ کاراکتر باشد.',
            'file_source.required' => 'روش دریافت فایل را انتخاب کنید.',
            'file_source.in' => 'روش دریافت فایل معتبر نیست.',
            'file.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'file.extensions' => 'فقط فایل با پسوند EXE مجاز است.',
            'file.max' => 'حجم فایل نباید بیشتر از ۵۰۰ مگابایت باشد.',
            'file.uploaded' => 'بارگذاری فایل انجام نشد؛ حجم آن از حد آپلود هاست بیشتر است.',
            'file_url.url' => 'نشانی مستقیم فایل باید یک آدرس معتبر HTTP یا HTTPS باشد.',
            'file_url.max' => 'طول نشانی فایل بیش از حد مجاز است.',
        ]);

        $hasUpload = $request->hasFile('file');
        $directUrl = trim($data['file_url'] ?? '');
        $hasUrl = $directUrl !== '';

        if ($hasUpload && $hasUrl) {
            throw ValidationException::withMessages([
                'file_source' => 'فقط یکی از دو روش آپلود فایل یا لینک مستقیم را انتخاب کنید.',
            ]);
        }

        if ($data['file_source'] === 'upload') {
            if (! $hasUpload && ($creating || ! $otherSoftware?->file_path)) {
                throw ValidationException::withMessages([
                    'file' => 'برای روش آپلود، فایل EXE را انتخاب کنید.',
                ]);
            }
        } elseif (! $hasUrl && ($creating || ! $otherSoftware?->file_url)) {
            throw ValidationException::withMessages([
                'file_url' => 'برای روش لینک مستقیم، نشانی فایل را وارد کنید.',
            ]);
        }

        return [
            'name' => trim($data['name']),
            'file_source' => $data['file_source'],
            'file_url' => $hasUrl ? $directUrl : null,
        ];
    }
}
