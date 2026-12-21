@extends('layouts.site')

@section('title', 'ابزار و پیش‌نیازها — بردیا سیستم | سیگما پلاس')
@section('description', 'دانلود ابزارهای پشتیبانی از راه دور، پیش‌نیازهای سیستمی و درایورهای سخت‌افزاری مورد نیاز نصب و راه‌اندازی سیگما پلاس.')

@section('content')

    @include('partials.page-hero', [
        'badge' => 'پیش‌نیازهای نصب، ابزارهای ریموت و درایورهای رسمی',
        'title' => 'ابزارهای مورد نیاز سیگما پلاس',
        'text' => 'تمام ابزارهای پشتیبانی از راه دور، پیش‌نیازهای سیستمی و درایورهای سخت‌افزاری مورد نیاز برای نصب و راه‌اندازی سریع نرم‌افزار را به‌صورت مستقیم دانلود کنید.',
        'search' => 'جستجو در نام ابزار یا پیش‌نیاز...',
        'filters' => $filters,
    ])

    @php
        // رنگ‌بندی برچسب هر ابزار
        $tones = [
            'orange' => ['wrap' => 'bg-orange-50 border-orange-200', 'icon' => 'text-dx-orange', 'badge' => 'bg-orange-50 border-orange-200 text-dx-orange font-bold'],
            'blue' => ['wrap' => 'bg-blue-50 border-blue-200', 'icon' => 'text-dx-blue', 'badge' => 'bg-blue-50 border-blue-200 text-dx-blue font-bold'],
            'emerald' => ['wrap' => 'bg-emerald-50 border-emerald-200', 'icon' => 'text-emerald-700', 'badge' => 'bg-emerald-50 border-emerald-200 text-emerald-700 font-bold'],
            'slate' => ['wrap' => 'bg-slate-100 border-slate-200', 'icon' => 'text-dx-navy', 'badge' => 'bg-dx-surface-alt border-dx-border text-dx-muted font-semibold'],
        ];
        $downloadClass = 'w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold transition-colors cursor-pointer';
    @endphp

    {{-- کارت ابزارها --}}
    <section class="py-12">
        <div class="max-w-[1200px] mx-auto px-6 flex flex-col gap-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch">
                @foreach ($tools as $tool)
                    @php($tone = $tones[$tool['tone']] ?? $tones['slate'])
                    <article data-reveal data-filter-item data-filter-category="{{ $tool['category'] }}" data-search="{{ $tool['title'] }} {{ $tool['description'] }} {{ $tool['badge'] }} {{ $tool['version'] }}" class="bg-dx-surface rounded-2xl border border-dx-border p-6 shadow-xs hover:shadow-md hover:border-dx-orange/40 transition-all flex flex-col justify-between gap-5">
                        <div class="flex flex-col gap-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="w-11 h-11 rounded-xl {{ $tone['wrap'] }} border flex items-center justify-center shrink-0">
                                    <x-icon :name="$tool['icon'] ?: 'build'" class="{{ $tone['icon'] }} text-[22px]" />
                                </div>
                                @if ($tool['badge'])
                                    <span class="px-2.5 py-0.5 rounded-full border text-[11px] {{ $tone['badge'] }}">{{ $tool['badge'] }}</span>
                                @endif
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <h2 class="font-headline text-base font-extrabold text-dx-ink">{{ $tool['title'] }}</h2>
                                <p class="text-xs text-dx-muted leading-relaxed">{{ $tool['description'] }}</p>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 pt-4 border-t border-dx-border">
                            <div class="flex items-center justify-between text-[11px] text-dx-muted tabular-nums">
                                <span>{{ $tool['version'] }}</span>
                                <span>{{ $tool['size'] }}</span>
                            </div>
                            @if ($tool['url'])
                                <a href="{{ $tool['url'] }}" @if ($tool['file_name']) download="{{ $tool['file_name'] }}" @else target="_blank" rel="noopener" @endif class="{{ $downloadClass }}">
                                    <x-icon name="cloud_download" class="text-[17px]" />
                                    <span>{{ $tool['btn_label'] }}</span>
                                </a>
                            @else
                                <button type="button" data-toast="فایل این ابزار هنوز بارگذاری نشده است؛ لطفاً با پشتیبانی تماس بگیرید." class="{{ $downloadClass }}">
                                    <x-icon name="cloud_download" class="text-[17px]" />
                                    <span>{{ $tool['btn_label'] }}</span>
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @if (! count($tools))
                <div class="bg-dx-surface border border-dx-border rounded-2xl p-10 text-center text-sm text-dx-muted font-semibold">هنوز ابزاری منتشر نشده است.</div>
            @endif

            <div data-filter-empty hidden class="bg-dx-surface border border-dx-border rounded-2xl p-10 text-center text-sm text-dx-muted font-semibold">ابزاری با این عبارت یا دسته‌بندی یافت نشد.</div>

            <div class="bg-dx-surface rounded-2xl border border-dx-border p-6 shadow-xs flex flex-col gap-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-dx-border">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 text-dx-blue flex items-center justify-center shrink-0">
                  <x-icon name="computer" class="text-[20px]" />
                </div>
                <div class="flex flex-col gap-0.5">
                  <h2 class="font-headline text-base font-extrabold text-dx-ink">حداقل مشخصات سیستم پیشنهادی</h2>
                  <p class="text-xs text-dx-muted">برای اجرای روان سیگما پلاس روی سیستم‌های تک‌کاربره و شبکه</p>
                </div>
              </div>
              <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold self-start sm:self-center">سازگار با ویندوز ۱۰ و ۱۱</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex items-start gap-3">
                <x-icon name="window" class="text-dx-orange text-[20px] shrink-0" />
                <div class="flex flex-col gap-1">
                  <span class="text-xs font-extrabold text-dx-ink">سیستم‌عامل</span>
                  <span class="text-[11px] text-dx-muted tabular-nums">ویندوز ۱۰، ۱۱ یا ویندوز سرور ۲۰۱۹ به بالا (۶۴ بیتی)</span>
                </div>
              </div>

              <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex items-start gap-3">
                <x-icon name="memory" class="text-dx-orange text-[20px] shrink-0" />
                <div class="flex flex-col gap-1">
                  <span class="text-xs font-extrabold text-dx-ink">حافظه و پردازنده</span>
                  <span class="text-[11px] text-dx-muted tabular-nums">حداقل ۴ گیگابایت رم (پیشنهادی ۸ گیگابایت) و پردازنده دوهسته‌ای</span>
                </div>
              </div>

              <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex items-start gap-3">
                <x-icon name="hard_drive" class="text-dx-orange text-[20px] shrink-0" />
                <div class="flex flex-col gap-1">
                  <span class="text-xs font-extrabold text-dx-ink">فضای دیسک</span>
                  <span class="text-[11px] text-dx-muted tabular-nums">حداقل ۲ گیگابایت فضای آزاد (پیشنهادی حافظه SSD)</span>
                </div>
              </div>

              <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex items-start gap-3">
                <x-icon name="lan" class="text-dx-orange text-[20px] shrink-0" />
                <div class="flex flex-col gap-1">
                  <span class="text-xs font-extrabold text-dx-ink">شبکه و اینترنت</span>
                  <span class="text-[11px] text-dx-muted">شبکه محلی برای نسخه‌های چندکاربره و اینترنت جهت ارسال مودیان</span>
                </div>
              </div>
            </div>
          </div>
        </div>
    </section>

    @include('partials.contact-band')

@endsection
