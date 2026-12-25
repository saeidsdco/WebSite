<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use App\\Models\\OtherSoftware;
use Illuminate\\Contracts\\View\\View;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Storage;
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
        $upload = $request->file('file');

        $attributes = $upload
            ? OtherSoftware::fileAttributes($upload) + ['file_url' => null]
            : $this->directFileAttributes($data['file_url']);

        OtherSoftware::query()->create($data + $attributes);

        return redirect()->route('admin.other-software.index')->with('status', 'نرم‌افزار با موفقیت اضافه شد.');
    }

    public function update(Request $request, OtherSoftware $otherSoftware): RedirectResponse
    {
        $data = $this->validated($request, false);
        $upload = $request->file('file');
        $directUrl = $data['file_url'] ?? null;

        if ($upload || $directUrl) {
            $oldPath = $otherSoftware->file_path;
            $attributes = $upload
                ? OtherSoftware::fileAttributes($upload) + ['file_url' => null]
                : $this->directFileAttributes($directUrl);

            $otherSoftware->update($data + $attributes);

            if ($oldPath) {
                Storage::disk(OtherSoftware::DISK)->delete($oldPath);
            }
        } else {
            $otherSoftware->update($data);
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

    /** @return array{name:string,file_url:?string} */
    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'file' => ['nullable', 'file', 'extensions:exe', 'max:512000'],
            'file_url' => ['nullable', 'url:http,https', 'max:2048'],
        ], [
            'name.required' => 'نام نرم‌افزار را وارد کنید.',
            'name.max' => 'نام نرم‌افزار حداکثر ۱۵۰ کاراکتر باشد.',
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
            throw \\Illuminate\\Validation\\ValidationException::withMessages([
                'file_url' => 'فقط یکی از دو روش آپلود فایل یا نشانی مستقیم را انتخاب کنید.',
            ]);
        }

        if ($creating && ! $hasUpload && ! $hasUrl) {
            throw \\Illuminate\\Validation\\ValidationException::withMessages([
                'file' => 'فایل EXE را آپلود کنید یا نشانی مستقیم فایل را وارد کنید.',
            ]);
        }

        return [
            'name' => trim($data['name']),
            'file_url' => $hasUrl ? $directUrl : null,
        ];
    }
}
