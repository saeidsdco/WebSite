@php
    $user = auth()->user();
    $displayName = $user->name ?: 'کاربر گرامی';
    $initial = mb_substr($displayName, 0, 1);
    $defaultSubtitle = ($user->company_name ? $user->company_name.' — ' : '').'خوش آمدید';
@endphp

<header class="sticky top-0 z-20 h-16 bg-dx-surface border-b border-dx-border px-4 md:px-6 flex items-center justify-between gap-4">
    <div class="flex items-center gap-3 min-w-0">
        <button type="button" data-panel-open aria-expanded="false" aria-controls="portal-sidebar" aria-label="باز کردن منو" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg border border-dx-border bg-dx-surface-alt hover:bg-slate-200 text-dx-ink shrink-0 cursor-pointer">
            <x-icon name="menu" class="text-[20px]" />
        </button>
        <div class="flex flex-col min-w-0">
            <h1 class="font-headline text-base md:text-lg font-extrabold text-dx-ink leading-tight truncate">@yield('panel_title', 'داشبورد کاربری')</h1>
            <span class="hidden sm:block text-xs text-dx-muted truncate">@yield('panel_subtitle', $defaultSubtitle)</span>
        </div>
    </div>

    <div class="flex items-center gap-3 shrink-0">
        @yield('panel_actions')

        <a href="{{ route('home') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-dx-border text-dx-muted hover:text-dx-ink text-xs font-semibold">
            <x-icon name="home" class="text-[16px]" />
            <span>صفحه اصلی سایت</span>
        </a>
        <a href="#" data-toast="ثبت تیکت به‌زودی فعال می‌شود." class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold shadow-sm">
            <x-icon name="add" class="text-[17px]" />
            <span>ثبت تیکت جدید</span>
        </a>

        <div class="flex items-center gap-2.5 pr-3 border-r border-dx-border">
            <div class="w-9 h-9 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-sm font-extrabold flex items-center justify-center shrink-0" aria-hidden="true">{{ $initial }}</div>
            <div class="hidden md:flex flex-col">
                <span class="text-xs font-bold text-dx-ink leading-tight">{{ $displayName }}</span>
                <span class="text-[11px] text-dx-muted tabular-nums" dir="ltr">{{ \App\Support\Fa::digits($user->mobile ?? '') }}</span>
            </div>
        </div>
    </div>
</header>
