@extends('layouts.site')

@section('title', 'پنل کاربری — بردیا سیستم | سیگما پلاس')

@section('content')

    <section class="py-16">
        <div class="max-w-[720px] mx-auto px-6 flex flex-col gap-4">
            @if (session('status'))
                <x-form-alert type="success">{{ session('status') }}</x-form-alert>
            @endif

            <div class="bg-dx-surface rounded-2xl border border-dx-border shadow-xs p-8 flex flex-col gap-5 text-center items-center">
                <div class="w-14 h-14 rounded-2xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center">
                    <x-icon name="person" class="text-[30px]" />
                </div>
                <div class="flex flex-col gap-1.5">
                    <h1 class="font-headline text-xl font-extrabold text-dx-ink">{{ $user->name ? $user->name.'، ' : '' }}خوش آمدید</h1>
                    <p class="text-sm text-dx-muted leading-relaxed">ورود شما با موفقیت انجام شد. پنل کاربری (دریافت لایسنس، تیکت‌ها، آموزش‌ها و ابزارها) در حال ساخت است و به‌زودی در همین‌جا فعال می‌شود.</p>
                </div>
                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl border border-dx-border bg-dx-surface-alt hover:bg-slate-100 text-dx-ink text-sm font-bold">صفحه اصلی</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-sm font-bold cursor-pointer">
                            <x-icon name="logout" class="text-[18px]" />
                            <span>خروج از حساب</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

@endsection
