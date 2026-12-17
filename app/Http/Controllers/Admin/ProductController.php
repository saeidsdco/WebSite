<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Fa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** مدیریت محصولات (فقط Gate admin؛ در routes با middleware can:admin). */
class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::orderByDesc('id')->get();

        return view('admin.products.index', [
            'products' => $products,
            'total' => $products->count(),
            'publicCount' => $products->where('is_public', true)->count(),
            // پس از ساخت جدول لایسنس‌ها (محصولات هر کاربر) از دیتابیس محاسبه می‌شود
            'activeSoftware' => 0,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $product = Product::create($data);

        return redirect()->route('admin.products.index')->with('status', "محصول «{$product->name}» اضافه شد.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->validated($request, $product));

        return redirect()->route('admin.products.index')->with('status', "تغییرات محصول «{$product->name}» ذخیره شد.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('status', "محصول «{$product->name}» حذف شد.");
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        // ارقام فارسی/عربی کلید به لاتین یکسان می‌شود
        $request->merge(['code' => preg_replace('/\s+/', '', Fa::latin((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'regex:/^\d{1,8}$/', Rule::unique('products', 'code')->ignore($product?->id)],
            'name' => ['required', 'string', 'max:150', Rule::unique('products', 'name')->ignore($product?->id)],
            'description' => ['nullable', 'string', 'max:300'],
            'icon' => ['nullable', Rule::in(array_keys(config('panel.product_icons')))],
        ], [
            'code.required' => 'کلید محصول را وارد کنید.',
            'code.regex' => 'کلید محصول باید فقط عدد و حداکثر ۸ رقم باشد.',
            'code.unique' => 'این کلید قبلاً برای محصول دیگری ثبت شده است.',
            'name.required' => 'نام محصول را وارد کنید.',
            'name.max' => 'نام محصول حداکثر ۱۵۰ کاراکتر باشد.',
            'name.unique' => 'محصولی با این نام قبلاً ثبت شده است.',
            'description.max' => 'توضیحات حداکثر ۳۰۰ کاراکتر باشد.',
            'icon.in' => 'آیکن انتخاب‌شده معتبر نیست.',
        ]);

        $data['icon'] ??= 'inventory_2';
        $data['is_public'] = $request->boolean('is_public');

        return $data;
    }
}
