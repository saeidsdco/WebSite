<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Fa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
        $data['icon_path'] = $this->storeIcon($request);
        $product = Product::create($data);

        return redirect()->route('admin.products.index')->with('status', "محصول «{$product->name}» اضافه شد.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);

        if ($request->hasFile('icon')) {
            $product->deleteIconFile();
            $data['icon_path'] = $this->storeIcon($request);
        }

        $product->update($data);

        return redirect()->route('admin.products.index')->with('status', "تغییرات محصول «{$product->name}» ذخیره شد.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('status', "محصول «{$product->name}» حذف شد.");
    }

    /** فایل PNG را با نام تصادفی (نه نام کاربر) در public/uploads/products ذخیره می‌کند و مسیر نسبی را برمی‌گرداند. */
    private function storeIcon(Request $request): string
    {
        return $request->file('icon')->storeAs('products', Str::uuid()->toString().'.png', Product::ICON_DISK);
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        // ارقام فارسی/عربی کلید به لاتین یکسان می‌شود
        $request->merge(['code' => preg_replace('/\s+/', '', Fa::latin((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'regex:/^\d{1,8}$/', Rule::unique('products', 'code')->ignore($product?->id)],
            'name' => ['required', 'string', 'max:150', Rule::unique('products', 'name')->ignore($product?->id)],
            'description' => ['nullable', 'string', 'max:300'],
            // آیکن اجباری است؛ هنگام ویرایش، اگر محصول از قبل آیکن دارد فقط در صورت تعویض لازم است
            'icon' => [
                $product?->icon_path ? 'nullable' : 'required',
                'file', 'mimes:png', 'mimetypes:image/png', 'max:512',
                'dimensions:min_width=64,min_height=64,max_width=1024,max_height=1024',
            ],
        ], [
            'code.required' => 'کلید محصول را وارد کنید.',
            'code.regex' => 'کلید محصول باید فقط عدد و حداکثر ۸ رقم باشد.',
            'code.unique' => 'این کلید قبلاً برای محصول دیگری ثبت شده است.',
            'name.required' => 'نام محصول را وارد کنید.',
            'name.max' => 'نام محصول حداکثر ۱۵۰ کاراکتر باشد.',
            'name.unique' => 'محصولی با این نام قبلاً ثبت شده است.',
            'description.max' => 'توضیحات حداکثر ۳۰۰ کاراکتر باشد.',
            'icon.required' => 'آیکن محصول (فایل PNG) اجباری است.',
            'icon.uploaded' => 'بارگذاری آیکن انجام نشد؛ فایل را کوچک‌تر کنید و دوباره تلاش کنید.',
            'icon.file' => 'آیکن باید یک فایل باشد.',
            'icon.mimes' => 'آیکن باید فایل PNG باشد.',
            'icon.mimetypes' => 'آیکن باید فایل PNG باشد.',
            'icon.max' => 'حجم آیکن حداکثر ۵۱۲ کیلوبایت باشد.',
            'icon.dimensions' => 'ابعاد آیکن باید بین ۶۴×۶۴ تا ۱۰۲۴×۱۰۲۴ پیکسل باشد.',
        ]);

        unset($data['icon']); // خود فایل جدا ذخیره می‌شود (icon_path)
        $data['is_public'] = $request->boolean('is_public');

        return $data;
    }
}
