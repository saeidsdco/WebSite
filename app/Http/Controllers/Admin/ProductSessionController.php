<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductSession;
use App\Models\UserProduct;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** نشست‌های نصب یک محصولِ کاربر (فقط Gate admin). نشست‌ها را خود نرم‌افزار ثبت می‌کند؛ مدیر فقط فعال/غیرفعال و حذف می‌کند. */
class ProductSessionController extends Controller
{
    public function index(UserProduct $userProduct): View
    {
        abort_unless($userProduct->user && $userProduct->product, 404);

        return view('admin.user-sessions.index', [
            'userProduct' => $userProduct,
            'user' => $userProduct->user,
            'product' => $userProduct->product,
            'sessions' => $userProduct->sessions()->orderByDesc('last_login_at')->orderByDesc('id')->get(),
        ]);
    }

    public function toggle(ProductSession $productSession): RedirectResponse
    {
        $productSession->update(['is_active' => ! $productSession->is_active]);

        return redirect()->route('admin.users.sessions', $productSession->user_product_id)
            ->with('status', 'نشست '.($productSession->is_active ? 'فعال شد.' : 'غیرفعال شد.'));
    }

    public function destroy(ProductSession $productSession): RedirectResponse
    {
        $productSession->delete();

        return redirect()->route('admin.users.sessions', $productSession->user_product_id)->with('status', 'نشست حذف شد.');
    }
}
