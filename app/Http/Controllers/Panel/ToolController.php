<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Tool;
use App\Support\Fa;
use Illuminate\Contracts\View\View;

/** صفحه‌ی «ابزار مورد نیاز» در پنل کاربری (فقط ابزارهایی که show_portal برایشان روشن است). */
class ToolController extends Controller
{
    public function __invoke(): View
    {
        $rows = Tool::with('tags')->where('show_portal', true)->orderBy('sort_order')->orderBy('id')->get();
        $tools = $rows->map->toPublicArray()->all();

        $filters = [['value' => 'all', 'label' => 'همه ابزارها ('.Fa::digits(count($tools)).')']];
        foreach ($rows->pluck('tags')->flatten()->groupBy('id')->sortBy(fn ($group) => $group->first()->name) as $id => $group) {
            $filters[] = ['value' => (string) $id, 'label' => $group->first()->name.' ('.Fa::digits($group->count()).')'];
        }

        return view('panel.tools.index', compact('tools', 'filters'));
    }
}
