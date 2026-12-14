<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') — بردیا سیستم | سیگما پلاس</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-dx-surface-alt text-dx-ink font-body antialiased">
    <div class="min-h-screen flex flex-col">

        {{-- هدر ساده صفحات ورود --}}
        <header class="sticky top-0 z-30 bg-dx-obsidian/95 backdrop-blur-sm border-b border-white/10">
            <div class="max-w-[1200px] mx-auto px-4 md:px-6 h-14 md:h-16 flex items-center justify-between gap-3 md:gap-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 md:gap-3 shrink-0">
                    <img src="{{ asset('images/bardia-logo.png') }}" alt="لوگوی بردیا سیستم" width="111" height="58" class="h-8 md:h-10 w-auto object-contain">
                    <div class="flex flex-col">
                        <span class="font-headline text-sm md:text-base font-bold text-white leading-tight">بردیا سیستم</span>
                        <span class="text-[10px] md:text-[11px] text-slate-300">نرم‌افزارهای مالی و اداری</span>
                    </div>
                </a>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="hidden sm:flex items-center gap-2 text-xs text-slate-300 pl-3 border-l border-white/15">
                        <x-icon name="call" class="text-dx-orange-bright text-[16px]" />
                        <a href="tel:{{ config('site.contact.phone') }}" class="font-body tabular-nums" dir="ltr">{{ config('site.contact.phone_display') }}</a>
                    </div>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1 md:gap-1.5 px-2.5 md:px-3.5 py-1.5 md:py-2 rounded-lg bg-white/10 hover:bg-white/15 border border-white/20 text-white text-xs md:text-sm font-semibold whitespace-nowrap">
                        <x-icon name="arrow_forward" class="text-[15px] md:text-[17px]" />
                        <span class="md:hidden">صفحه اصلی</span>
                        <span class="hidden md:inline">بازگشت به صفحه اصلی</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="flex-1 flex items-start md:items-center justify-center px-4 md:px-6 py-6 md:py-12">
            <div class="w-full max-w-[1040px] bg-dx-surface rounded-2xl shadow-lg md:shadow-2xl border border-dx-border overflow-hidden grid grid-cols-1 lg:grid-cols-12">

                <div class="lg:col-span-7 p-5 sm:p-8 md:p-12 flex flex-col justify-between gap-6 md:gap-8">
                    @yield('content')
                </div>

                {{-- ستون برند (چپ) --}}
                <div class="hidden lg:flex lg:col-span-5 relative overflow-hidden dx-hero-bg text-white p-10 flex-col justify-between gap-8">
                    <img src="{{ asset('images/hero-laptop.webp') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 w-full h-full object-cover object-center opacity-35">
                    <div class="pointer-events-none absolute inset-0 bg-linear-to-b from-dx-obsidian/70 via-dx-obsidian/75 to-dx-navy/95" aria-hidden="true"></div>

                    <div class="relative z-10 flex flex-col gap-5">
                        <div class="flex items-center gap-3.5">
                            <div class="w-16 h-16 shrink-0 flex items-center justify-center">
                                <img src="{{ asset('images/sigma-plus-emblem.webp') }}" alt="آرم سه‌بعدی سیگما پلاس" width="320" height="320" class="w-full h-full object-contain block" style="filter: drop-shadow(0 8px 18px rgba(0, 0, 0, 0.65));">
                            </div>
                            <div class="flex flex-col">
                                <span class="font-display text-2xl font-extrabold text-white leading-tight">سیگما پلاس</span>
                                <span class="text-xs text-dx-orange-bright font-semibold">یکپارچه، دقیق و مطمئن</span>
                            </div>
                        </div>
                        <p class="text-sm text-slate-200 leading-relaxed">@yield('brand_text')</p>
                    </div>

                    <div class="relative z-10 flex flex-col gap-3.5">
                        @foreach ($features ?? [] as [$icon, $title, $text])
                            <div class="flex items-start gap-3 p-3.5 rounded-xl bg-white/5 border border-white/10">
                                <x-icon :name="$icon" class="text-dx-orange-bright text-[20px] mt-0.5" />
                                <div class="flex flex-col gap-0.5">
                                    <span class="text-xs font-bold text-white">{{ $title }}</span>
                                    <span class="text-xs text-slate-300">{{ $text }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="relative z-10 pt-4 border-t border-white/10 flex items-center justify-between text-xs text-slate-300">
                        <span>پشتیبانی تلفنی:</span>
                        <span class="font-body text-white tabular-nums" dir="ltr">{{ config('site.contact.phones_text') }}</span>
                    </div>
                </div>
            </div>
        </main>

        {{-- نوار پشتیبانی (موبایل) --}}
        <div class="lg:hidden px-4 pb-6">
            <div class="rounded-2xl bg-dx-obsidian text-white p-4 border border-white/10 flex items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2">
                    <x-icon name="support_agent" class="text-dx-orange-bright text-[18px]" />
                    <span class="text-slate-300">پشتیبانی تلفنی:</span>
                </div>
                <a href="tel:{{ config('site.contact.phone') }}" class="font-body font-bold text-white tabular-nums" dir="ltr">{{ config('site.contact.phone_display') }}</a>
            </div>
        </div>

        @include('partials.footer')
    </div>
</body>
</html>
