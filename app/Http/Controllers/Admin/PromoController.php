<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\PromoSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** تبلیغات و تخفیفات: نوار بالای منوی اصلی + مشتریان صفحه اصلی (فقط Gate admin). مشتریان: ClientController. */
class PromoController extends Controller
{
    public function index(): View
    {
        return view('admin.promo.index', [
            'promo' => PromoSetting::current(),
            'clients' => Client::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'before_text' => ['nullable', 'string', 'max:120'],
            'badge_text' => ['nullable', 'string', 'max:12'],
            'after_text' => ['nullable', 'string', 'max:120'],
            'ribbon_color' => ['required', Rule::in(array_keys(PromoSetting::COLORS))],
            'phones_text' => ['nullable', 'string', 'max:80'],
        ], [
            'before_text.max' => 'متن پیام حداکثر ۱۲۰ کاراکتر باشد.',
            'badge_text.max' => 'متن روبان حداکثر ۱۲ کاراکتر باشد.',
            'after_text.max' => 'متن بعد از روبان حداکثر ۱۲۰ کاراکتر باشد.',
            'ribbon_color.required' => 'رنگ روبان را انتخاب کنید.',
            'ribbon_color.in' => 'رنگ روبان معتبر نیست.',
            'phones_text.max' => 'شماره‌های تماس حداکثر ۸۰ کاراکتر باشد.',
        ]);

        $text = fn (string $key) => trim((string) ($data[$key] ?? '')) ?: null;
        $values = [
            'enabled' => $request->boolean('enabled'),
            'before_text' => $text('before_text'),
            'badge_text' => $text('badge_text'),
            'after_text' => $text('after_text'),
            'ribbon_color' => $data['ribbon_color'],
            'phones_text' => $text('phones_text'),
        ];

        // نوار روشن بدون هیچ متنی فقط یک کادر خالی بالای سایت می‌شود
        if ($values['enabled'] && ! $values['before_text'] && ! $values['badge_text'] && ! $values['after_text']) {
            throw ValidationException::withMessages(['before_text' => 'برای نمایش نوار، متن پیام یا درصد روبان را وارد کنید.']);
        }

        $promo = PromoSetting::query()->first() ?? new PromoSetting;
        $promo->fill($values)->save();

        return redirect()->route('admin.promo.index')->with('status', $values['enabled'] ? 'تنظیمات ذخیره و در سایت اعمال شد.' : 'تنظیمات ذخیره شد؛ نوار تبلیغات در سایت مخفی است.');
    }

    /** «بازگردانی پیش‌فرض»: ردیف تنظیمات حذف می‌شود و سایت به پیش‌فرض config/site.php برمی‌گردد. */
    public function reset(): RedirectResponse
    {
        PromoSetting::query()->delete();

        return redirect()->route('admin.promo.index')->with('status', 'تنظیمات نوار تبلیغات به حالت پیش‌فرض برگشت.');
    }
}
