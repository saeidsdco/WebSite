<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserProduct;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

/** گزارشات و آمار (فقط Gate admin): کارت‌های آماری + نسخه‌های با پشتیبانی پایان‌یافته و نسخه‌های غیرفعال‌شده. */
class ReportController extends Controller
{
    public function __invoke(): View
    {
        $rows = fn () => UserProduct::with(['user', 'product'])->has('user')->has('product');

        return view('admin.reports.index', [
            'visits' => (int) DB::table('site_visits')->sum('views'),
            'demos' => UserProduct::where('is_demo', true)->where('is_active', true)->count(),
            'waitingTickets' => Ticket::where('status', 'waiting')->count(),
            'users' => User::count(),
            // نسخه‌ی فعالی که تاریخ پشتیبانی‌اش قبل از امروز تمام شده
            'expired' => $rows()->where('is_active', true)->whereDate('support_expires_at', '<', today())->orderBy('support_expires_at')->get(),
            'deactivated' => $rows()->where('is_active', false)->orderByDesc('deactivated_at')->orderByDesc('id')->get(),
        ]);
    }
}
