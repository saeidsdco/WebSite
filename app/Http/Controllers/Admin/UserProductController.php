<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ReleaseFile;
use App\Models\User;
use App\Models\UserProduct;
use App\Support\Fa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** محصولات تخصیص‌داده‌شده به هر کاربر (فقط Gate admin؛ در routes با middleware can:admin). */
class UserProductController extends Controller
{
    public function index(User $user): View
    {
        return view('admin.user-products.index', [
            'user' => $user,
            'items' => $user->userProducts()->has('product')->with('product')
                ->withCount(['sessions', 'sessions as active_sessions_count' => fn ($q) => $q->where('is_active', true)])
                ->orderByDesc('id')->get(),
            'products' => Product::orderBy('name')->get(['id', 'code', 'name']),
            'users' => User::orderBy('name')->get(['id', 'name', 'company_name']),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user, null);
        $item = $user->userProducts()->create($data + ['deactivated_at' => $data['is_active'] ? null : now()]);

        return redirect()->route('admin.users.products', $user)->with('status', "محصول «{$item->product->name}» به کاربر «{$user->name}» اضافه شد.");
    }

    public function update(Request $request, UserProduct $userProduct): RedirectResponse
    {
        $data = $this->validated($request, $userProduct->user, $userProduct);

        // زمان غیرفعال‌سازی فقط هنگام تغییر وضعیت ثبت/پاک می‌شود (گزارش «نسخه‌های غیرفعال‌شده»)
        if ($data['is_active']) {
            $data['deactivated_at'] = null;
        } elseif ($userProduct->is_active) {
            $data['deactivated_at'] = now();
        }
        $userProduct->update($data);

        return redirect()->route('admin.users.products', $userProduct->user_id)->with('status', "تغییرات محصول «{$userProduct->product->name}» ذخیره شد.");
    }

    public function destroy(UserProduct $userProduct): RedirectResponse
    {
        $name = $userProduct->product?->name ?? 'محصول';
        $userProduct->delete(); // نشست‌ها با cascade دیتابیس حذف می‌شوند

        return redirect()->route('admin.users.products', $userProduct->user_id)->with('status', "محصول «{$name}» از این کاربر حذف شد.");
    }

    /** @return array<string, mixed> ستون‌های آماده‌ی ذخیره */
    private function validated(Request $request, User $user, ?UserProduct $current): array
    {
        $request->merge(['install_limit' => Fa::latin(trim((string) $request->input('install_limit')))]);

        $data = $request->validate([
            'product_id' => [
                'required', Rule::exists('products', 'id'),
                Rule::unique('user_products', 'product_id')->where('user_id', $user->id)->ignore($current),
            ],
            'group_no' => ['required', Rule::in(array_keys(ReleaseFile::GROUPS))],
            'install_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'support_expires_at' => ['nullable', 'string', 'max:20'],
            'config' => ['nullable', 'string', 'max:1000'],
        ], [
            'product_id.required' => 'محصول را انتخاب کنید.',
            'product_id.exists' => 'محصول انتخاب‌شده معتبر نیست.',
            'product_id.unique' => 'این محصول قبلاً به این کاربر تخصیص داده شده است.',
            'group_no.required' => 'گروه را انتخاب کنید.',
            'group_no.in' => 'گروه انتخاب‌شده معتبر نیست.',
            'install_limit.required' => 'تعداد نصب مجاز را وارد کنید.',
            'install_limit.integer' => 'تعداد نصب مجاز باید عدد باشد.',
            'install_limit.min' => 'تعداد نصب مجاز باید دست‌کم ۱ باشد.',
            'install_limit.max' => 'تعداد نصب مجاز حداکثر ۱۰۰۰ است.',
            'config.max' => 'کانفیگ حداکثر ۱۰۰۰ کاراکتر باشد.',
        ]);

        $expiry = null;
        if (trim((string) ($data['support_expires_at'] ?? '')) !== '') {
            $expiry = Fa::fromJalali($data['support_expires_at']);
            if (! $expiry) {
                throw ValidationException::withMessages(['support_expires_at' => 'تاریخ پایان پشتیبانی را به شکل شمسی ۱۴۰۵/۱۲/۲۹ وارد کنید.']);
            }
        }

        return [
            'product_id' => (int) $data['product_id'],
            'group_no' => (int) $data['group_no'],
            'install_limit' => (int) $data['install_limit'],
            'support_expires_at' => $expiry?->toDateString(),
            'config' => trim((string) ($data['config'] ?? '')) ?: null,
            'is_active' => $request->boolean('is_active'),
            'is_demo' => $request->boolean('is_demo'),
        ];
    }
}
