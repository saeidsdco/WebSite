<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** شمارش بازدید صفحه‌های عمومی سایت (جدول site_visits، یک ردیف در روز) برای «گزارشات و آمار». ربات‌ها شمرده نمی‌شوند. */
class CountSiteVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $response->getStatusCode() === 200 && ! preg_match('/bot|crawl|spider|slurp|preview/i', (string) $request->userAgent())) {
            try {
                $day = now()->toDateString();
                if (! DB::table('site_visits')->where('day', $day)->increment('views')) {
                    DB::table('site_visits')->insertOrIgnore(['day' => $day, 'views' => 1]);
                }
            } catch (Throwable) {
                // شمارنده هرگز نباید نمایش صفحه را خراب کند
            }
        }

        return $response;
    }
}
