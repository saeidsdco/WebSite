@extends('layouts.panel')

@section('title', 'ارسال پیامک به کاربران')
@section('panel_title', 'ارسال پیامک گروهی')

@section('content')
    <section class="w-full bg-dx-surface rounded-2xl border border-dx-border p-6 flex flex-col gap-5">
        <div class="flex flex-col gap-1">
            <h2 class="font-title text-base font-bold text-dx-ink">ارسال پیامک بر اساس نرم‌افزار</h2>
            <p class="text-xs text-dx-muted leading-relaxed">پیامک برای کاربران فعال دارای نرم‌افزار انتخاب‌شده ارسال می‌شود. شماره‌های تکراری به‌صورت خودکار حذف می‌شوند.</p>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-bold text-red-700">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.sms.send') }}" class="flex flex-col gap-4">
            @csrf
            <div class="flex flex-col gap-1.5">
                <label for="sms-product" class="text-xs font-bold text-dx-ink">نرم‌افزار مخاطبان</label>
                <div class="relative">
                    <select id="sms-product" name="product_id" required class="w-full appearance-none rounded-xl border border-dx-border bg-white pr-10 pl-3 py-3 text-sm text-dx-ink focus:border-dx-orange focus:outline-none">
                        <option value="">انتخاب نرم‌افزار</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>{{ $product->name }}</option>
                        @endforeach
                    </select>
                    <x-icon name="expand_more" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-dx-muted text-[20px]" />
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="sms-message" class="text-xs font-bold text-dx-ink">متن پیامک</label>
                <textarea id="sms-message" name="message" rows="5" maxlength="1000" required placeholder="متن پیامک را وارد کنید..." class="w-full rounded-xl border border-dx-border bg-white px-3 py-3 text-sm text-dx-ink leading-relaxed focus:border-dx-orange focus:outline-none">{{ old('message') }}</textarea>
                <span class="text-[11px] text-dx-muted">حداکثر ۱۰۰۰ کاراکتر. تعداد بخش‌های پیامک و هزینه نهایی تابع تعرفه و محدودیت‌های پارس‌گرین است.</span>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-dx-orange px-5 py-3 text-xs font-bold text-white hover:bg-dx-orange-hover">
                    <x-icon name="sms" class="text-[17px]" />
                    <span>قرار دادن ارسال در صف</span>
                </button>
            </div>
        </form>
    </section>
@endsection
