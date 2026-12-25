@extends('layouts.panel')

@section('title', 'دریافت فایل لایسنس — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'دریافت فایل لایسنس')

@section('content')
    <section aria-label="دریافت فایل لایسنس" class="bg-dx-surface rounded-2xl border border-dx-border p-6 lg:p-8 flex flex-col gap-6">
        <div class="flex items-start gap-3.5 border-b border-dx-border pb-5">
            <div class="w-11 h-11 rounded-xl bg-orange-50 border border-orange-200 flex items-center justify-center shrink-0">
                <x-icon name="key" class="text-dx-orange text-[22px]" />
            </div>
            <div class="flex flex-col gap-1">
                <h2 class="font-title text-base md:text-lg font-extrabold text-dx-ink">صدور و دریافت فایل لایسنس سیگما پلاس</h2>
                <p class="text-xs md:text-sm text-dx-muted">صفحه دریافت فایل لایسنس مطابق طرح آماده شده و امکان ثبت کد سیستم و صدور فایل در مرحله بعد اضافه می‌شود.</p>
            </div>
        </div>

        <x-form-alert type="info" title="بخش دریافت لایسنس در حال آماده‌سازی است">
            در حال حاضر این صفحه برای دسترسی از داشبورد در دسترس قرار گرفته است. فرایند ثبت کد سیستم، بررسی اطلاعات محصول و دریافت فایل لایسنس هنوز فعال نیست.
        </x-form-alert>

        <div class="flex justify-start">
            <a href="{{ route('panel') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold shadow-sm transition-colors">
                <x-icon name="arrow_back" class="text-[17px]" />
                <span>بازگشت به داشبورد</span>
            </a>
        </div>
    </section>
@endsection
