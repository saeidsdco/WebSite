<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PanelController extends Controller
{
    /** جانگهدار پنل کاربری؛ در مرحله بعد با داشبورد واقعی (لایسنس، تیکت، آموزش) جایگزین می‌شود. */
    public function __invoke(): View
    {
        return view('panel.index', ['user' => auth()->user()]);
    }
}
