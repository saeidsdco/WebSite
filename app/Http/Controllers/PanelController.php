<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PanelController extends Controller
{
    /**
     * داشبورد پنل. تا وقتی جدول‌های واقعی (محصولات، لایسنس، تیکت) ساخته نشده، با PANEL_DEMO=true
     * داده‌ی نمونه‌ی طراحی نشان داده می‌شود؛ وگرنه حالت‌های «خالی».
     */
    public function __invoke(): View
    {
        $demo = config('panel.demo') ? config('panel.demo_data') : [];

        return view('panel.dashboard', [
            'products' => $demo['products'] ?? [],
            'modules' => $demo['modules'] ?? [],
            'companyLimit' => $demo['company_limit'] ?? null,
            'tickets' => $demo['tickets'] ?? [],
        ]);
    }
}
