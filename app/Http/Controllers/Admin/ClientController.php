<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** مشتریان و شرکت‌های همکار صفحه اصلی (بخشی از صفحه‌ی «تبلیغات و تخفیفات»). */
class ClientController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $client = Client::create($data + [
            'logo_path' => $this->storeLogo($request->file('logo')),
            'sort_order' => (int) Client::max('sort_order') + 1,
        ]);

        return redirect()->route('admin.promo.index')->with('status', "شرکت «{$client->name}» اضافه شد.");
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $data = $this->validated($request);

        // لوگوی تازه جای قبلی را می‌گیرد؛ «حذف لوگوی فعلی» آیکون جایگزین را برمی‌گرداند
        if ($request->file('logo') || $request->boolean('remove_logo')) {
            $client->deleteLogo();
            $data['logo_path'] = $this->storeLogo($request->file('logo'));
        }
        $client->update($data);

        return redirect()->route('admin.promo.index')->with('status', "تغییرات شرکت «{$client->name}» ذخیره شد.");
    }

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();

        return redirect()->route('admin.promo.index')->with('status', "شرکت «{$client->name}» حذف شد.");
    }

    private function storeLogo(?UploadedFile $logo): ?string
    {
        return $logo ? $logo->storeAs(Client::DIRECTORY, Str::uuid()->toString().'.'.$logo->extension(), Client::DISK) : null;
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'icon' => ['required', Rule::in(array_keys(Client::ICONS))],
            // SVG پذیرفته نمی‌شود (می‌تواند اسکریپت داشته باشد)
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
        ], [
            'name.required' => 'نام شرکت را وارد کنید.',
            'name.max' => 'نام شرکت حداکثر ۱۲۰ کاراکتر باشد.',
            'icon.required' => 'آیکون جایگزین را انتخاب کنید.',
            'icon.in' => 'آیکون جایگزین معتبر نیست.',
            'logo.uploaded' => 'بارگذاری لوگو انجام نشد؛ فایل کوچک‌تری انتخاب کنید.',
            'logo.image' => 'لوگو باید تصویر PNG، JPG یا WEBP باشد.',
            'logo.mimes' => 'لوگو باید تصویر PNG، JPG یا WEBP باشد.',
            'logo.max' => 'حجم لوگو حداکثر ۱ مگابایت باشد.',
        ]);

        return ['name' => trim($data['name']), 'icon' => $data['icon'], 'is_active' => $request->boolean('is_active')];
    }
}
