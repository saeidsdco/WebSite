<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** محدودکردن بخش‌های مشتری پنل (تیکت، ابزار، آموزش) به مدیر یا کاربری که حداقل یک محصول فعال دارد. */
class EnsureHasActiveProduct
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canAccessCustomerSections(), 403, 'برای دسترسی به این بخش باید حداقل یک محصول فعال داشته باشید.');

        return $next($request);
    }
}
