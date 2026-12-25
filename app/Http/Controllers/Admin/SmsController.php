<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendProductSms;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SmsController extends Controller
{
    public function index(): View
    {
        return view('admin.sms.index', [
            'products' => Product::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'message' => ['required', 'string', 'max:1000'],
        ], [
            'product_id.required' => 'نرم‌افزار موردنظر را انتخاب کنید.',
            'product_id.exists' => 'نرم‌افزار انتخاب‌شده معتبر نیست.',
            'message.required' => 'متن پیامک را وارد کنید.',
            'message.max' => 'متن پیامک حداکثر ۱۰۰۰ کاراکتر باشد.',
        ]);

        SendProductSms::dispatch((int) $data['product_id'], trim($data['message']));

        return redirect()->route('admin.sms.index')
            ->with('status', 'درخواست ارسال پیامک در صف قرار گرفت. ارسال پس‌زمینه پس از اجرای Queue Worker انجام می‌شود.');
    }
}
