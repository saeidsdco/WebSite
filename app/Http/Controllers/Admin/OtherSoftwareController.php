<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OtherSoftware;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        OtherSoftware::query()->create($data + OtherSoftware::fileAttributes($request->file('file')));

        return redirect()->route('admin.other-software.index')->with('status', 'نرم‌افزار با موفقیت اضافه شد.');
    }

    public function update(Request $request, OtherSoftware $otherSoftware): RedirectResponse
    {
        $data = $this->validated($request, false);

        if ($upload = $request->file('file')) {
            $newFile = OtherSoftware::fileAttributes($upload);
            $oldPath = $otherSoftware->file_path;
            $otherSoftware->update($data + $newFile);
            Storage::disk(OtherSoftware::DISK)->delete($oldPath);

            return redirect()->route('admin.other-software.index')->with('status', 'اطلاعات نرم‌افزار ویرایش شد.');
        }

        $otherSoftware->update($data);

        return redirect()->route('admin.other-software.index')->with('status', 'اطلاعات نرم‌افزار ویرایش شد.');
    }

    public function destroy(OtherSoftware $otherSoftware): RedirectResponse
    {
        $otherSoftware->delete();

        return redirect()->route('admin.other-software.index')->with('status', 'نرم‌افزار و فایل آن حذف شدند.');
    }

    /** دانلود عمومی فایل؛ فایل روی دیسک خصوصی است و مسیر فیزیکی آن افشا نمی‌شود. */
    public function download(OtherSoftware $otherSoftware): StreamedResponse
    {
        abort_unless(Storage::disk(OtherSoftware::DISK)->exists($otherSoftware->file_path), 404);

        return Storage::disk(OtherSoftware::DISK)->download($otherSoftware->file_path, $otherSoftware->file_name);
    }

    /** @return array{name:string} */
    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'file' => [$creating ? 'required' : 'nullable', 'file', 'extensions:exe', 'max:512000'],
        ], [
            'name.required' => 'نام نرم‌افزار را وارد کنید.',
            'name.max' => 'نام نرم‌افزار حداکثر ۱۵۰ کاراکتر باشد.',
            'file.required' => 'فایل اجرایی نرم‌افزار را انتخاب کنید.',
            'file.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'file.extensions' => 'فقط فایل با پسوند EXE مجاز است.',
            'file.max' => 'حجم فایل نباید بیشتر از ۵۰۰ مگابایت باشد.',
            'file.uploaded' => 'بارگذاری فایل انجام نشد؛ حجم آن از حد آپلود هاست بیشتر است.',
        ]);

        return ['name' => trim($data['name'])];
    }
}
