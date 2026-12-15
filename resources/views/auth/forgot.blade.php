@extends('layouts.auth', ['features' => [
    ['sms', 'تایید هویت آنی با پیامک', 'کد یک‌بارمصرف فقط به شماره موبایل تاییدشده ارسال می‌شود'],
    ['shield_lock', 'تنظیم رمز عبور جدید', 'پیشنهاد می‌شود از ترکیب حروف و اعداد حداقل ۸ کاراکتر استفاده کنید'],
    ['support_agent', 'شماره موبایل تغییر کرده است؟', 'برای به‌روزرسانی شماره قرارداد با پشتیبانی مستقیم تماس بگیرید'],
]])

@section('title', 'بازیابی رمز عبور')
@section('brand_text', 'بازیابی سریع و امن حساب کاربری با تایید پیامکی شماره موبایل ثبت‌شده در قرارداد پشتیبانی بردیا سیستم.')

@section('content')
    <div class="flex flex-col gap-3">
        <div class="inline-flex self-start items-center gap-2 px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-xs font-bold">
            <x-icon name="lock_reset" class="text-[15px]" />
            <span>بازیابی رمز عبور</span>
        </div>
        <h1 class="font-headline text-xl md:text-3xl font-extrabold text-dx-ink pt-1">بازیابی رمز عبور پورتال</h1>
        <p class="text-xs md:text-sm text-dx-muted leading-relaxed">شماره موبایل ثبت‌شده خود را وارد کنید تا کد تایید یک‌بارمصرف برای تنظیم رمز عبور جدید ارسال شود.</p>
        @include('auth.partials.steps', ['step' => 1, 'labels' => ['شماره موبایل', 'کد تایید', 'رمز جدید'], 'ariaLabel' => 'مراحل بازیابی رمز عبور'])
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
        @csrf

        <x-auth-input name="mobile" id="forgot-mobile" label="شماره موبایل ثبت‌شده" icon="smartphone" type="tel" inputmode="numeric" autocomplete="tel" :value="\App\Support\Fa::digits(old('mobile', ''))" data-fa-digits ltr digits required autofocus>
            <x-slot:help>کد تایید ۵ رقمی به همین شماره پیامک خواهد شد.</x-slot:help>
        </x-auth-input>

        <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-sm font-bold shadow-md flex items-center justify-center gap-2">
            <x-icon name="sms" class="text-[19px]" />
            <span>ارسال کد تایید پیامکی</span>
        </button>
    </form>

    <div class="pt-5 border-t border-dx-border flex flex-wrap items-center justify-between gap-3 text-xs text-dx-muted">
        <span>رمز عبور خود را به خاطر آوردید؟</span>
        <a href="{{ route('login') }}" class="font-bold text-dx-orange hover:underline inline-flex items-center gap-1">
            <span>بازگشت به صفحه ورود</span>
            <x-icon name="arrow_back" class="text-[16px]" />
        </a>
    </div>
@endsection
