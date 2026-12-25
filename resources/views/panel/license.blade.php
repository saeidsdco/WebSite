@extends('layouts.panel')

@section('title', 'دریافت فایل لایسنس — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'دریافت فایل لایسنس')

@section('content')
    <section id="license-generator" class="bg-dx-surface rounded-2xl border border-dx-border p-6 lg:p-8 flex flex-col gap-6">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-dx-border pb-5">
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-orange-50 border border-orange-200 flex items-center justify-center shrink-0">
                    <x-icon name="key" class="text-dx-orange text-[22px]" />
                </div>
                <div class="flex flex-col gap-1">
                    <h2 class="font-title text-base md:text-lg font-extrabold text-dx-ink">صدور و دریافت فایل لایسنس سیگما پلاس</h2>
                    <p class="text-xs md:text-sm text-dx-muted">کد سیستم چهاربخشی نمایش‌داده‌شده در پنجره فعال‌سازی نرم‌افزار را وارد کنید تا فایل لایسنس اختصاصی شما آماده شود.</p>
                </div>
            </div>
        </div>

        <div role="alert" class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3.5 flex items-start gap-3">
            <x-icon name="warning" class="text-amber-700 text-[20px] shrink-0 mt-0.5" />
            <p class="text-xs md:text-sm text-amber-950 leading-relaxed">
                <span class="font-bold">توجه:</span>
                در صورتی که سیستم شما به اینترنت متصل است، نیازی به دریافت و اعمال فایل لایسنس ندارید. این فایل زمانی کاربرد دارد که سیستم شما برای فعال‌سازی به اینترنت دسترسی نداشته باشد.
            </p>
        </div>

        <form class="flex flex-col gap-5" aria-label="فرم کد سیستم">
            <div class="flex flex-col gap-2.5 max-w-2xl w-full mx-auto">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="license-segment-1" class="text-sm font-bold text-dx-ink">کد سیستم (۴ بخش چهاررقمی)</label>
                    <span class="text-xs text-dx-muted">هر کادر شامل ۴ رقم عددی است</span>
                </div>
                <div dir="ltr" class="grid grid-cols-4 gap-2.5 sm:gap-4 w-full">
                    @for ($segment = 1; $segment <= 4; $segment++)
                        <input
                            id="license-segment-{{ $segment }}"
                            type="text"
                            inputmode="numeric"
                            maxlength="4"
                            autocomplete="off"
                            disabled
                            aria-label="بخش {{ $segment }} کد سیستم"
                            placeholder="----"
                            class="w-full min-w-0 h-14 rounded-xl border-2 border-slate-300 bg-dx-surface-alt text-center font-mono text-lg sm:text-xl font-bold tracking-[0.2em] text-dx-ink tabular-nums disabled:opacity-60"
                        >
                    @endfor
                </div>
            </div>

            <x-form-alert type="info" title="دریافت فایل لایسنس هنوز فعال نشده است">
                در این مرحله فقط صفحه و مسیر دسترسی آن آماده شده‌اند. ثبت کد سیستم، بررسی اطلاعات محصول و صدور فایل لایسنس در مرحله بعد پیاده‌سازی می‌شوند.
            </x-form-alert>

            <div class="flex flex-wrap items-center justify-center gap-3">
                <button type="button" disabled class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-dx-orange text-white text-sm font-bold shadow-sm opacity-60 cursor-not-allowed">
                    <x-icon name="key" class="text-[19px]" />
                    <span>دریافت فایل لایسنس</span>
                </button>
            </div>
        </form>
    </section>

    <section class="bg-dx-surface rounded-2xl border border-dx-border p-6 flex flex-col gap-5">
        <h2 class="font-title text-base font-bold text-dx-ink">راهنمای فعال‌سازی</h2>
        <ol class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-dx-muted leading-relaxed">
            <li class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex items-start gap-2.5">
                <span class="w-6 h-6 rounded-full bg-orange-50 border border-orange-200 text-dx-orange font-bold flex items-center justify-center shrink-0">۱</span>
                <span>نرم‌افزار سیگما پلاس را اجرا کرده و از بخش «مدیریت لایسنس»، کد سیستم ۱۶ رقمی را کپی کنید.</span>
            </li>
            <li class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex items-start gap-2.5">
                <span class="w-6 h-6 rounded-full bg-orange-50 border border-orange-200 text-dx-orange font-bold flex items-center justify-center shrink-0">۲</span>
                <span>کد را در چهار کادر بالا وارد کرده و دکمه «دریافت فایل لایسنس» را بزنید.</span>
            </li>
            <li class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex items-start gap-2.5">
                <span class="w-6 h-6 rounded-full bg-orange-50 border border-orange-200 text-dx-orange font-bold flex items-center justify-center shrink-0">۳</span>
                <span>فایل دانلودشده را در همان پنجره نرم‌افزار انتخاب و تأیید کنید.</span>
            </li>
        </ol>
        <div class="flex justify-start">
            <a href="{{ route('panel') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold shadow-sm transition-colors">
                <x-icon name="arrow_back" class="text-[17px]" />
                <span>بازگشت به داشبورد</span>
            </a>
        </div>
    </section>
@endsection
