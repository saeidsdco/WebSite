<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Tutorial;
use App\Support\Fa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** صفحه‌ی «آموزش‌ها» در پنل کاربری (show_portal؛ فقط آموزش‌های عمومی یا محصولات فعال کاربر). */
class TutorialController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $userProducts = $user->activeProducts();
        $productIds = $userProducts->pluck('id')->all();

        $query = Tutorial::with(['product', 'tags'])
            ->where('show_portal', true)
            ->orderByRaw('published_at IS NULL')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        // کاربر عادی (یا مدیر دارای محصول) فقط آموزش‌های عمومی یا مرتبط با محصولات خودش را می‌بیند
        if (! $user->isStaff() || count($productIds) > 0) {
            $query->where(fn ($q) => $q->whereNull('product_id')->orWhereIn('product_id', $productIds));
        }

        $rows = $query->get();
        $tutorials = $rows->map(fn (Tutorial $t) => $t->toPublicArray() + ['product_id' => $t->product_id])->all();

        $filters = [['value' => 'all', 'label' => 'همه آموزش‌ها ('.Fa::digits(count($tutorials)).')']];
        foreach ($rows->pluck('tags')->flatten()->groupBy('id')->sortBy(fn ($group) => $group->first()->name) as $id => $group) {
            $filters[] = ['value' => (string) $id, 'label' => $group->first()->name.' ('.Fa::digits($group->count()).')'];
        }

        $products = $userProducts->isNotEmpty()
            ? $userProducts
            : $rows->pluck('product')->filter()->unique('id')->sortBy('name')->values();

        return view('panel.tutorials.index', compact('tutorials', 'filters', 'products'));
    }
}
