<?php

namespace App\Http\Controllers;

use App\Support\Fa;
use Illuminate\Contracts\View\View;

class ModulesController extends Controller
{
    public function __invoke(): View
    {
        $modules = config('site.catalog_modules');

        return view('modules', [
            'modules' => $modules,
            'categories' => config('site.catalog_categories'),
            'count' => Fa::digits(count($modules)),
        ]);
    }
}
