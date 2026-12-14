@extends('layouts.auth', ['features' => [
    ['bolt', 'ورود سریع و امن', 'دسترسی مستقیم با کد یک‌بارمصرف پیامکی'],
    ['shield', 'محرمانگی کامل کد تایید', 'این کد محرمانه است؛ آن را در اختیار دیگران قرار ندهید'],
    ['support_agent', 'پیامک را دریافت نکردید؟', 'آنتن‌دهی و مسدودی پیامک‌های تبلیغاتی را بررسی کنید'],
]])

@php($isRegister = $challenge->purpose === 'register')

@section('title', 'تایید کد پیامکی')
@section('brand_text', 'احراز هویت پیامکی برای دسترسی سریع و ایمن به پورتال مشتریان، لایسنس‌ها و تیکت‌های پشتیبانی بردیا سیستم.')

@section('content')
    <div class="flex flex-col gap-3">
        <div class="inline-flex self-start items-center gap-2 px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-xs font-bold">
            <x-icon name="sms" class="text-[15px]" />
            <span>تایید رمز یک‌بارمصرف</span>
        </div>
        <h1 class="font-headline text-xl md:text-3xl font-extrabold text-dx-ink pt-1">کد تایید پیامکی را وارد کنید</h1>

        @if ($isRegister)
            @include('auth.partials.steps', ['step' => 2])
        @endif

        <p class="text-xs md:text-sm text-dx-muted leading-relaxed">کد ۵ رقمی ارسال‌شده به شماره موبایل زیر را وارد نمایید:</p>

        <div class="inline-flex self-start items-center gap-3 px-4 py-2 rounded-xl bg-dx-surface-alt border border-dx-border">
            <x-icon name="smartphone" class="text-dx-orange text-[18px]" />
            <span class="font-mono text-sm font-bold text-dx-ink tabular-nums" dir="ltr">{{ \App\Support\Fa::digits($challenge->mobile) }}</span>
            <a href="{{ $isRegister ? route('register') : route('login') }}" class="text-xs font-bold text-dx-orange hover:underline inline-flex items-center gap-1 pr-2 border-r border-dx-border">
                <x-icon name="edit" class="text-[14px]" />
                <span>{{ $isRegister ? 'ویرایش اطلاعات' : 'تغییر شماره' }}</span>
            </a>
        </div>
    </div>

    @if (session('status') && ! $errors->any())
        <x-form-alert type="success">{{ session('status') }}</x-form-alert>
    @endif

    <form method="POST" action="{{ route('otp.verify') }}" class="flex flex-col gap-6" data-otp-form>
        @csrf
        @php($error = $errors->first('code'))
        <fieldset class="flex flex-col gap-2.5">
            <legend class="text-xs font-bold text-dx-ink mb-2.5">کد تایید ۵ رقمی</legend>
            <div class="grid grid-cols-5 gap-2 md:gap-3 max-w-sm w-full" dir="ltr">
                @foreach (['اول', 'دوم', 'سوم', 'چهارم', 'پنجم'] as $i => $ordinal)
                    <input name="code[]" type="text" inputmode="numeric" pattern="[0-9۰-۹]*" maxlength="1" data-otp-box
                        aria-label="رقم {{ $ordinal }} کد تایید" placeholder="•" @if ($i === 0) autofocus autocomplete="one-time-code" @else autocomplete="off" @endif
                        @if ($error) aria-invalid="true" aria-describedby="code-error" @endif
                        class="min-w-0 h-12 md:h-14 w-full rounded-xl text-center font-mono text-xl md:text-2xl font-bold tabular-nums placeholder:text-dx-muted/50 focus:bg-dx-surface {{ $error ? 'bg-red-50/70 border border-red-600 text-red-700 focus:border-red-600 focus:ring-2 focus:ring-red-500/20' : 'bg-dx-surface-alt border border-dx-border text-dx-ink focus:border-dx-orange focus:ring-2 focus:ring-dx-orange/20' }}">
                @endforeach
            </div>

            @if ($error)
                <p id="code-error" role="alert" class="flex items-center gap-1.5 text-xs font-semibold text-red-700">
                    <x-icon name="error" class="text-[15px]" />
                    <span>{{ $error }}</span>
                </p>
            @endif
        </fieldset>

        <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-sm font-bold shadow-md flex items-center justify-center gap-2">
            <x-icon name="verified" class="text-[19px]" />
            <span>{{ $isRegister ? 'تایید کد و ورود به پنل کاربری' : 'تایید و ورود به پنل کاربری' }}</span>
        </button>
    </form>

    {{-- ارسال مجدد (فرم جدا؛ زمان‌بندی اصلی سمت سرور است) --}}
    <form method="POST" action="{{ route('otp.resend') }}" class="flex flex-wrap items-center justify-between gap-2 max-w-sm -mt-2" data-otp-resend="{{ $resendIn }}">
        @csrf
        <div class="flex items-center gap-1.5 text-xs text-dx-muted" data-otp-countdown @if ($resendIn <= 0) hidden @endif>
            <x-icon name="schedule" class="text-[16px]" />
            <span>ارسال مجدد کد تا</span>
            <span class="font-mono font-bold text-dx-ink tabular-nums" dir="ltr" data-otp-timer>{{ sprintf('%02d:%02d', intdiv($resendIn, 60), $resendIn % 60) }}</span>
        </div>
        <button type="submit" @disabled($resendIn > 0) class="text-xs font-bold inline-flex items-center gap-1 text-dx-orange hover:underline disabled:text-dx-muted/60 disabled:no-underline disabled:cursor-not-allowed">
            <x-icon name="refresh" class="text-[15px]" />
            <span>ارسال مجدد</span>
        </button>
    </form>

    <div class="pt-5 border-t border-dx-border flex flex-wrap items-center justify-between gap-3 text-xs text-dx-muted">
        @if ($isRegister)
            <span>قبلاً ثبت‌نام کرده‌اید؟</span>
            <a href="{{ route('login') }}" class="font-bold text-dx-orange hover:underline inline-flex items-center gap-1">
                <span>ورود به حساب کاربری</span>
                <x-icon name="arrow_back" class="text-[16px]" />
            </a>
        @else
            <span>مایل به ورود با رمز عبور ثابت هستید؟</span>
            <a href="{{ route('login') }}" class="font-bold text-dx-orange hover:underline inline-flex items-center gap-1">
                <span>ورود با موبایل و رمز عبور</span>
                <x-icon name="arrow_back" class="text-[16px]" />
            </a>
        @endif
    </div>
@endsection
