<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ReleaseFile;
use App\Models\ReleaseUpdate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * انتشار نسخه‌ها (فقط Gate admin): لیست محصولات ← فایل‌های نصبی هر محصول ← آپدیت‌های هر فایل نصبی.
 * فایل‌های ZIP روی دیسک خصوصی‌اند و فقط از route دانلود داده می‌شوند.
 */
class ReleaseController extends Controller
{
    public function index(): View
    {
        return view('admin.releases.index', ['products' => Product::with('releaseFiles.updates')->orderBy('code')->get()]);
    }

    public function files(Product $product): View
    {
        $items = $product->releaseFiles()->withCount('updates')->get()
            ->sort(fn ($a, $b) => ReleaseFile::compareVersions($a->version, $b->version) ?: $a->group_no <=> $b->group_no)->values();

        return view('admin.releases.items', ['mode' => 'files', 'product' => $product, 'file' => null, 'items' => $items]);
    }

    public function storeFile(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, 'files', true);
        $this->ensureUnique($product->releaseFiles()->where('group_no', $data['group_no']), $data['version'], null, 'برای این نسخه و گروه قبلاً فایل نصبی ثبت شده است.');

        $file = $product->releaseFiles()->create($data + ReleaseFile::zipAttributes($request->file('file')));

        return redirect()->route('admin.releases.files', $product)->with('status', "فایل نصبی نسخه {$file->version_fa} ({$file->group_label}) اضافه شد.");
    }

    public function updateFile(Request $request, ReleaseFile $file): RedirectResponse
    {
        $data = $this->validated($request, 'files', false);
        $this->ensureUnique(ReleaseFile::where('product_id', $file->product_id)->where('group_no', $data['group_no']), $data['version'], $file->id, 'برای این نسخه و گروه قبلاً فایل نصبی ثبت شده است.');

        $this->saveItem($request, $file, $data);

        return redirect()->route('admin.releases.files', $file->product_id)->with('status', "فایل نصبی نسخه {$file->version_fa} ویرایش شد.");
    }

    public function destroyFile(ReleaseFile $file): RedirectResponse
    {
        $file->delete();

        return redirect()->route('admin.releases.files', $file->product_id)->with('status', "فایل نصبی نسخه {$file->version_fa} ({$file->group_label}) حذف شد.");
    }

    public function downloadFile(ReleaseFile $file): StreamedResponse
    {
        return $this->download($file->file_path, $file->file_name);
    }

    public function updates(ReleaseFile $file): View
    {
        $items = $file->updates()->get()->sort(fn ($a, $b) => ReleaseFile::compareVersions($a->version, $b->version))->values();

        return view('admin.releases.items', ['mode' => 'updates', 'product' => $file->product, 'file' => $file, 'items' => $items]);
    }

    public function storeUpdate(Request $request, ReleaseFile $file): RedirectResponse
    {
        $data = $this->validated($request, 'updates', true);
        $this->ensureUnique($file->updates(), $data['version'], null, 'آپدیت این نسخه قبلاً برای این فایل نصبی ثبت شده است.');

        $update = $file->updates()->create($data + ReleaseUpdate::zipAttributes($request->file('file')));

        return redirect()->route('admin.releases.updates', $file)->with('status', "آپدیت نسخه {$update->version_fa} اضافه شد.");
    }

    public function updateUpdate(Request $request, ReleaseUpdate $update): RedirectResponse
    {
        $data = $this->validated($request, 'updates', false);
        $this->ensureUnique(ReleaseUpdate::where('release_file_id', $update->release_file_id), $data['version'], $update->id, 'آپدیت این نسخه قبلاً برای این فایل نصبی ثبت شده است.');

        $this->saveItem($request, $update, $data);

        return redirect()->route('admin.releases.updates', $update->release_file_id)->with('status', "آپدیت نسخه {$update->version_fa} ویرایش شد.");
    }

    public function destroyUpdate(ReleaseUpdate $update): RedirectResponse
    {
        $update->delete();

        return redirect()->route('admin.releases.updates', $update->release_file_id)->with('status', "آپدیت نسخه {$update->version_fa} حذف شد.");
    }

    public function downloadUpdate(ReleaseUpdate $update): StreamedResponse
    {
        return $this->download($update->file_path, $update->file_name);
    }

    private function download(string $path, string $name): StreamedResponse
    {
        abort_unless(Storage::disk(ReleaseFile::DISK)->exists($path), 404);

        return Storage::disk(ReleaseFile::DISK)->download($path, $name);
    }

    /** ذخیره‌ی ویرایش: فایل ZIP تازه (اگر انتخاب شده) جای فایل قبلی را می‌گیرد. */
    private function saveItem(Request $request, ReleaseFile|ReleaseUpdate $item, array $data): void
    {
        if ($upload = $request->file('file')) {
            $item->deleteFile();
            $data += $item::zipAttributes($upload);
        }
        $item->update($data);
    }

    private function ensureUnique($query, string $version, ?int $exceptId, string $message): void
    {
        if ($query->where('version', $version)->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))->exists()) {
            throw ValidationException::withMessages(['version' => $message]);
        }
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, string $mode, bool $creating): array
    {
        $request->merge(['version' => ReleaseFile::normalizeVersion((string) $request->input('version'))]);

        $data = $request->validate([
            'version' => ['required', 'regex:/^\d{1,4}\.\d{1,4}$/'],
            'group_no' => $mode === 'files' ? ['required', Rule::in(array_keys(ReleaseFile::GROUPS))] : ['nullable'],
            'description' => ['required', 'string', 'max:1000'],
            'file' => [$creating ? 'required' : 'nullable', 'file', 'extensions:zip'],
        ], [
            'version.required' => 'نسخه را وارد کنید.',
            'version.regex' => 'نسخه را به شکل «۴.۱۲» (عدد، نقطه، عدد) وارد کنید.',
            'group_no.required' => 'گروه را انتخاب کنید.',
            'group_no.in' => 'گروه انتخاب‌شده معتبر نیست.',
            'description.required' => 'توضیحات را وارد کنید.',
            'description.max' => 'توضیحات حداکثر ۱۰۰۰ کاراکتر باشد.',
            'file.required' => 'فایل ZIP را انتخاب کنید.',
            'file.uploaded' => 'بارگذاری فایل انجام نشد؛ حجم آن از حد آپلود هاست (تنظیمات PHP) بیشتر است.',
            'file.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'file.extensions' => 'فقط فایل‌های با پسوند ZIP مجاز هستند.',
        ]);

        $values = ['version' => $data['version'], 'description' => trim($data['description'])];

        return $values + ($mode === 'files' ? ['group_no' => (int) $data['group_no']] : ['is_required' => $request->boolean('is_required')]);
    }
}
