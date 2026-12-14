@extends('layouts.auth', ['features' => [
    ['rocket_launch', 'شروع سریع نسخه آزمایشی', 'دسترسی آنی به دموی حسابداری، انبار و سامانه مودیان'],
    ['school', 'راه‌اندازی و آموزش گام‌به‌گام', 'همراهی کارشناسان فنی بردیا سیستم از لحظه نصب'],
    ['verified_user', 'امنیت و مالکیت کامل داده‌ها', 'نگهداری ایمن اطلاعات مالی در بستر اختصاصی شما'],
]])

@section('title', 'ثبت‌نام کاربر')
@section('brand_text', 'به خانواده مجموعه‌های تجاری و صنعتی بپیوندید و مدیریت مالی، سامانه مودیان و انبارداری خود را یکپارچه کنید.')

@section('content')
    <div class="flex flex-col gap-2">
        <div class="inline-flex self-start items-center gap-2 px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-xs font-bold">
            <x-icon name="person_add" class="text-[15px]" />
            <span>ایجاد حساب کاربری جدید</span>
        </div>
        <h1 class="font-headline text-xl md:text-3xl font-extrabold text-dx-ink pt-1">ثبت‌نام در پورتال مشتریان</h1>
        <p class="text-xs md:text-sm text-dx-muted leading-relaxed">
            پس از ثبت‌نام و تایید شماره موبایل، حساب کاربری شما فعال می‌شود.
        </p>

        @include('auth.partials.steps', ['step' => 1])
    </div>

    <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4" novalidate>
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-auth-input name="name" label="نام و نام خانوادگی" icon="person" autocomplete="name" required />
            <x-auth-input name="company_name" label="نام شرکت یا کسب‌وکار" icon="business" autocomplete="organization" optional />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-auth-input name="mobile" label="شماره موبایل" icon="smartphone" type="tel" inputmode="numeric" autocomplete="tel" placeholder="۰۹۱۲۳۴۵۶۷۸۹" :value="\App\Support\Fa::digits(old('mobile', ''))" data-fa-digits ltr digits required />
            <x-auth-input name="email" label="ایمیل" icon="mail" type="email" autocomplete="email" ltr mono optional />
        </div>
        <span class="text-xs text-dx-muted -mt-2">کد تایید ۵ رقمی برای فعال‌سازی حساب به شماره موبایل ارسال می‌شود.</span>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-auth-input name="password" label="رمز عبور" icon="lock" type="password" autocomplete="new-password" placeholder="حداقل ۸ کاراکتر، حروف و عدد" toggle required />
            <x-auth-input name="password_confirmation" label="تکرار رمز عبور" icon="lock_reset" type="password" autocomplete="new-password" toggle required />
        </div>

        <button type="submit" class="w-full mt-1 py-3.5 px-6 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-sm font-bold shadow-md flex items-center justify-center gap-2">
            <x-icon name="how_to_reg" class="text-[19px]" />
            <span>تکمیل ثبت‌نام و دریافت کد تایید</span>
        </button>
    </form>

    <div class="pt-5 border-t border-dx-border flex flex-wrap items-center justify-between gap-3 text-xs text-dx-muted">
        <span>قبلاً ثبت‌نام کرده‌اید؟</span>
        <a href="{{ route('login') }}" class="font-bold text-dx-orange hover:underline inline-flex items-center gap-1">
            <span>ورود به حساب کاربری</span>
            <x-icon name="arrow_back" class="text-[16px]" />
        </a>
    </div>
@endsection
