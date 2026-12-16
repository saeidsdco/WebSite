<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('products', 'name')->ignore($product?->id)],
            'description' => ['nullable', 'string', 'max:300'],
        ], [
            'name.required' => 'نام محصول را وارد کنید.',
            'name.max' => 'نام محصول حداکثر ۱۵۰ کاراکتر باشد.',
            'name.unique' => 'محصولی با این نام قبلاً ثبت شده است.',
            'description.max' => 'توضیحات حداکثر ۳۰۰ کاراکتر باشد.',
        ]);

        $data['is_public'] = $request->boolean('is_public');

        return $data;
    }
}
