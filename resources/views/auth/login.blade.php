@extends('layouts.auth', ['features' => [
    ['support_agent', 'تیکت و پشتیبانی آنلاین', 'پاسخ‌گویی مستقیم کارشناسان فنی بردیا سیستم'],
    ['cloud_download', 'دریافت آخرین به‌روزرسانی‌ها', 'دسترسی سریع به نسخه‌های جدید و قوانین دارایی'],
    ['key', 'مدیریت لایسنس و قرارداد', 'مشاهده وضعیت اشتراک، ماژول‌ها و تمدید آنلاین'],
]])

@section('title', 'ورود کاربر')
@section('brand_text', 'محیط یکپارچه مدیریت حسابداری شرکتی، سامانه مودیان، دفاتر تجاری، انبارداری و خزانه‌داری ویژه کسب‌وکارها و مجموعه‌های صنعتی.')

@php($otpTab = old('form') === 'otp')

@section('content')
    <div class="flex flex-col gap-2">
        <div class="inline-flex self-start items-center gap-2 px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-xs font-bold">
            <x-icon name="verified_user" class="text-[15px]" />
            <span>پورتال مشتریان بردیا سیستم</span>
        </div>
        <h1 class="font-headline text-xl md:text-3xl font-extrabold text-dx-ink pt-1">ورود به حساب کاربری</h1>
        <p class="text-xs md:text-sm text-dx-muted leading-relaxed">
            برای دسترسی به پنل پشتیبانی، دریافت آخرین نسخه‌های سیگما پلاس و مدیریت لایسنس وارد شوید.
        </p>
    </div>

    <div class="flex flex-col gap-5 md:gap-6" data-tabs data-tabs-animate>
        <div role="tablist" aria-label="روش ورود" class="relative grid grid-cols-2 gap-2 p-1 rounded-xl bg-dx-surface-alt border border-dx-border">
            {{-- نشانگر لغزنده‌ی تب فعال (موقعیت و اندازه را JS تنظیم می‌کند) --}}
            <span data-tab-indicator aria-hidden="true" class="absolute left-0 top-0 rounded-lg bg-dx-surface shadow-xs transition-[transform,width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"></span>
            @foreach ([['password', 'password', 'موبایل و رمز عبور', 'رمز عبور', ! $otpTab], ['otp', 'smartphone', 'موبایل و رمز یک‌بارمصرف', 'کد پیامکی', $otpTab]] as [$key, $icon, $label, $short, $active])
                <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="{{ $active ? 'true' : 'false' }}" tabindex="{{ $active ? 0 : -1 }}"
                    class="group relative z-10 py-2.5 px-3 rounded-lg font-title text-xs sm:text-sm flex items-center justify-center gap-2 text-dx-muted font-semibold hover:text-dx-ink aria-selected:text-dx-ink aria-selected:font-bold transition-colors cursor-pointer">
                    <x-icon :name="$icon" class="text-[18px] group-aria-selected:text-dx-orange" />
                    <span class="sm:hidden">{{ $short }}</span>
                    <span class="hidden sm:inline">{{ $label }}</span>
                </button>
            @endforeach
        </div>

        {{-- پنل‌ها: ارتفاع نرم و ورود از سمت تب انتخاب‌شده (حاشیه‌ی منفی برای دیده‌شدن حلقه‌ی فوکوس) --}}
        <div data-tab-panels class="relative overflow-hidden -m-1 p-1 transition-[height] duration-300 ease-out">
            {{-- موبایل و رمز عبور --}}
            <form id="panel-password" role="tabpanel" aria-labelledby="tab-password" method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5" @if ($otpTab) hidden @endif>
                @csrf
                <input type="hidden" name="form" value="password">

                <x-auth-input name="mobile" id="login-mobile" label="شماره موبایل" icon="smartphone" type="tel" inputmode="numeric" autocomplete="tel" :value="\App\Support\Fa::digits($otpTab ? '' : old('mobile', ''))" :hide-error="$otpTab" data-fa-digits ltr digits required />

                <x-auth-input name="password" id="login-password" label="رمز عبور" icon="lock" type="password" autocomplete="current-password" placeholder="رمز عبور خود را وارد کنید" toggle required />

                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs text-dx-muted">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="rounded border-slate-400 text-dx-orange focus:ring-dx-orange/30">
                        <span>مرا در این دستگاه به خاطر بسپار</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="text-xs font-bold text-dx-orange hover:underline">فراموشی رمز عبور؟</a>
                </div>

                <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-sm font-bold shadow-md flex items-center justify-center gap-2">
                    <x-icon name="login" class="text-[19px]" />
                    <span>ورود به پنل کاربری</span>
                </button>
            </form>

            {{-- موبایل و کد پیامکی --}}
            <form id="panel-otp" role="tabpanel" aria-labelledby="tab-otp" method="POST" action="{{ route('login.otp') }}" class="flex flex-col gap-5" @unless ($otpTab) hidden @endunless>
                @csrf
                <input type="hidden" name="form" value="otp">

                <x-auth-input name="mobile" id="otp-mobile" label="شماره موبایل ثبت‌شده" icon="smartphone" type="tel" inputmode="numeric" autocomplete="tel" :value="\App\Support\Fa::digits($otpTab ? old('mobile', '') : '')" :hide-error="! $otpTab" data-fa-digits ltr digits required>
                    <x-slot:help>کد تایید ۵ رقمی به شماره موبایل ثبت‌شده ارسال می‌شود.</x-slot:help>
                </x-auth-input>

                <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-sm font-bold shadow-md flex items-center justify-center gap-2">
                    <x-icon name="sms" class="text-[19px]" />
                    <span>دریافت کد تایید پیامکی</span>
                </button>
            </form>
        </div>
    </div>

    <div class="pt-5 border-t border-dx-border flex flex-wrap items-center justify-between gap-3 text-xs text-dx-muted">
        <span>هنوز ثبت‌نام نکرده‌اید؟</span>
        <a href="{{ route('register') }}" class="font-bold text-dx-orange hover:underline inline-flex items-center gap-1">
            <span>شروع ثبت‌نام</span>
            <x-icon name="arrow_back" class="text-[16px]" />
        </a>
    </div>
@endsection
