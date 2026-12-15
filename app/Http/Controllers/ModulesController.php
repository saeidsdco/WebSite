<?php

namespace App\Http\Controllers;

use App\Support\Fa;
use Illuminate\Contracts\View\View;

class ModulesController extends Controller
{
    public function __invoke(): View
    {
        $modules = config('site.catalog_modules');

        $filters = [['value' => 'all', 'label' => 'همه ماژول‌ها ('.Fa::digits(count($modules)).')']];
        foreach (config('site.catalog_categories') as $category) {
            $n = count(array_filter($modules, fn ($m) => $m['category'] === $category));
            $filters[] = ['value' => $category, 'label' => $category.' ('.Fa::digits($n).')'];
        }

        return view('modules', [
            'modules' => $modules,
            'filters' => $filters,
            'count' => Fa::digits(count($modules)),
        ]);
    }
}
