@extends('layouts.panel')

@section('title', 'تنظیمات حساب — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'تنظیمات حساب')
@section('panel_subtitle', 'مدیریت مشخصات سازمان و امنیت حساب کاربری')

@section('content')

    <div class="max-w-4xl w-full mx-auto flex flex-col gap-6">

        {{-- مشخصات کاربری و سازمان --}}
        <section class="bg-dx-surface border border-dx-border rounded-2xl p-6 shadow-xs flex flex-col gap-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-dx-border">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-orange-50 border border-orange-200 text-dx-orange text-2xl font-extrabold flex items-center justify-center overflow-hidden shrink-0" aria-hidden="true">{{ mb_substr($user->name ?: 'ک', 0, 1) }}</div>
                    <div class="flex flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-headline text-base font-extrabold text-dx-ink">مشخصات کاربری و سازمان</h2>
                            @if ($user->mobile_verified_at)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold">حساب تایید شده</span>
                            @endif
                        </div>
                        <p class="text-xs text-dx-muted">اطلاعات زیر در فاکتورها، تیکت‌های پشتیبانی و فایل‌های لایسنس استفاده می‌شود.</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('panel.settings.profile') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @csrf
                @method('PUT')

                <x-panel-field name="name" label="نام و نام خانوادگی" :value="$user->name" autocomplete="name" required />
                <x-panel-field name="company_name" label="نام شرکت / مجموعه" :value="$user->company_name" autocomplete="organization" />

                <x-panel-field name="mobile" label="شماره موبایل (نام کاربری)" :value="\App\Support\Fa::digits($user->mobile)" ltr readonly help="برای تغییر شماره موبایل با پشتیبانی تماس بگیرید.">
                    <x-slot:badge>
                        <span class="text-[11px] font-semibold text-emerald-700 flex items-center gap-1">
                            <x-icon name="verified" class="text-[14px]" />
                            <span>{{ $user->mobile_verified_at ? 'تایید شده' : 'تایید نشده' }}</span>
                        </span>
                    </x-slot:badge>
                </x-panel-field>

                <x-panel-field name="email" label="ایمیل سازمانی" type="email" :value="$user->email" ltr mono autocomplete="email" />
                <x-panel-field name="national_id" label="شناسه ملی / کد اقتصادی" :value="$user->national_id" inputmode="numeric" data-fa-digits ltr digits />
                <x-panel-field name="city" label="استان و شهر" :value="$user->city" autocomplete="address-level2" />
                <x-panel-field name="address" label="نشانی پستی مجموعه" :value="$user->address" wide autocomplete="street-address" />

                <div class="md:col-span-2 pt-2 flex items-center justify-end gap-3">
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold shadow-sm transition-colors cursor-pointer">
                        <x-icon name="save" class="text-[17px]" />
                        <span>ذخیره تغییرات مشخصات</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- امنیت و رمز عبور --}}
        <section class="bg-dx-surface border border-dx-border rounded-2xl p-6 shadow-xs flex flex-col gap-5">
            <div class="flex items-center justify-between gap-4 pb-4 border-b border-dx-border">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 text-dx-navy flex items-center justify-center shrink-0">
                        <x-icon name="lock" class="text-[21px]" />
                    </div>
                    <div class="flex flex-col">
                        <h2 class="font-headline text-base font-extrabold text-dx-ink">امنیت و تغییر رمز عبور</h2>
                        <span class="text-xs text-dx-muted">تغییر رمز ورود به پورتال کاربری</span>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('panel.settings.password') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf
                @method('PUT')

                <x-panel-field name="current_password" id="current-password" label="رمز عبور فعلی" type="password" placeholder="••••••••" autocomplete="current-password" required />
                <x-panel-field name="password" id="new-password" label="رمز عبور جدید" type="password" placeholder="حداقل ۸ کاراکتر" autocomplete="new-password" required />
                <x-panel-field name="password_confirmation" id="confirm-password" label="تکرار رمز عبور جدید" type="password" placeholder="تکرار رمز جدید" autocomplete="new-password" required />

                <div class="md:col-span-3 flex items-center justify-end pt-2">
                    <button type="submit" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold shadow-sm transition-colors shrink-0 cursor-pointer">
                        <x-icon name="key" class="text-[17px]" />
                        <span>بروز رسانی رمز عبور</span>
                    </button>
                </div>
            </form>
        </section>

    </div>

@endsection
