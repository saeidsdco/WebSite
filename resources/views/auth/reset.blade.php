@extends('layouts.auth', ['features' => [
    ['shield_lock', 'رمز عبور قوی انتخاب کنید', 'ترکیب حروف و اعداد با حداقل ۸ کاراکتر؛ از رمزهای تکراری پرهیز کنید'],
    ['key', 'ورود خودکار پس از ثبت', 'با تعیین رمز جدید مستقیم وارد پنل کاربری می‌شوید'],
    ['support_agent', 'به کمک نیاز دارید؟', 'کارشناسان پشتیبانی بردیا سیستم آماده راهنمایی شما هستند'],
]])

@section('title', 'تعیین رمز عبور جدید')
@section('brand_text', 'هویت شما با کد پیامکی تایید شد؛ اکنون رمز عبور جدید خود را برای پورتال مشتریان بردیا سیستم تعیین کنید.')

@section('content')
    <div class="flex flex-col gap-3">
        <div class="inline-flex self-start items-center gap-2 px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-xs font-bold">
            <x-icon name="lock_reset" class="text-[15px]" />
            <span>بازیابی رمز عبور</span>
        </div>
        <h1 class="font-headline text-xl md:text-3xl font-extrabold text-dx-ink pt-1">رمز عبور جدید را تعیین کنید</h1>
        @include('auth.partials.steps', ['step' => 3, 'labels' => ['شماره موبایل', 'کد تایید', 'رمز جدید'], 'ariaLabel' => 'مراحل بازیابی رمز عبور'])

        <div class="inline-flex self-start items-center gap-2.5 px-4 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            <x-icon name="check_circle" class="text-emerald-600 text-[18px]" />
            <span>شماره تاییدشده:</span>
            <span class="tabular-nums" dir="ltr">{{ \App\Support\Fa::digits($mobile) }}</span>
        </div>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-5">
        @csrf

        <x-auth-input name="password" id="new-password" label="رمز عبور جدید" icon="lock" type="password" autocomplete="new-password" placeholder="حداقل ۸ کاراکتر" toggle required autofocus>
            <x-slot:help>حداقل ۸ کاراکتر شامل حروف و عدد.</x-slot:help>
        </x-auth-input>

        <x-auth-input name="password_confirmation" id="new-password-confirmation" label="تکرار رمز عبور جدید" icon="lock_reset" type="password" autocomplete="new-password" placeholder="تکرار رمز عبور جدید" toggle required />

        <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-sm font-bold shadow-md flex items-center justify-center gap-2">
            <x-icon name="check_circle" class="text-[19px]" />
            <span>ثبت رمز جدید و ورود به پنل</span>
        </button>
    </form>

    <div class="pt-5 border-t border-dx-border flex flex-wrap items-center justify-between gap-3 text-xs text-dx-muted">
        <span>نمی‌خواهید رمز را تغییر دهید؟</span>
        <a href="{{ route('login') }}" class="font-bold text-dx-orange hover:underline inline-flex items-center gap-1">
            <span>بازگشت به صفحه ورود</span>
            <x-icon name="arrow_back" class="text-[16px]" />
        </a>
    </div>
@endsection
