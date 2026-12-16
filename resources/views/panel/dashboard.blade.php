@extends('layouts.panel')

@section('title', 'داشبورد کاربری — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'داشبورد کاربری')
@section('panel_demo', true)

@section('content')

    @php
        $first = $products[0] ?? null;
        $tones = [
            'orange' => 'bg-orange-50 border-orange-200 text-dx-orange',
            'blue' => 'bg-blue-50 border-blue-200 text-dx-blue',
            'emerald' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
        ];
        $statuses = [
            'answered' => ['پاسخ کارشناس', 'bg-blue-50 border-blue-200 text-dx-blue font-bold'],
            'review' => ['در حال بررسی', 'bg-orange-50 border-orange-200 text-dx-orange font-bold'],
            'closed' => ['بسته شده', 'bg-slate-100 border-slate-200 text-dx-muted font-semibold'],
        ];
        $soon = 'این بخش به‌زودی فعال می‌شود.';
    @endphp

    {{-- نرم‌افزارهای خریداری‌شده --}}
    <section aria-label="نرم‌افزارهای خریداری‌شده" class="flex flex-col gap-3.5">
        <div class="flex flex-col gap-0.5">
            <h2 class="font-title text-base font-bold text-dx-ink">نرم‌افزارهای خریداری‌شده شما</h2>
            <span class="text-xs text-dx-muted">برای مشاهده مشخصات و دریافت فایل لایسنس، نرم‌افزار مورد نظر را انتخاب کنید</span>
        </div>

        @if (count($products))
            <div data-product-switcher class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ($products as $product)
                    <button type="button" data-product-card aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        data-days="{{ $product['days'] }}" data-expiry="{{ $product['expiry'] }}" data-current="{{ $product['current'] }}" data-last-login="{{ $product['last_login'] }}"
                        data-latest="{{ $product['latest'] }}" data-release-date="{{ $product['release_date'] }}" data-tickets="{{ $product['tickets'] }}" data-tickets-detail="{{ $product['tickets_detail'] }}"
                        class="group text-right bg-dx-surface rounded-2xl p-4 flex items-center justify-between gap-3 transition-colors cursor-pointer border aria-pressed:border-2 aria-pressed:border-dx-orange aria-pressed:shadow-xs aria-[pressed=false]:border-dx-border aria-[pressed=false]:hover:border-dx-orange">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-xl border flex items-center justify-center shrink-0 {{ $tones[$product['tone']] ?? $tones['orange'] }} {{ $product['logo'] ? 'p-1.5' : '' }}">
                                @if ($product['logo'])
                                    <img src="{{ asset($product['logo']) }}" alt="آرم {{ $product['name'] }}" class="w-full h-full object-contain">
                                @else
                                    <x-icon :name="$product['icon']" class="text-[24px]" />
                                @endif
                            </div>
                            <div class="flex flex-col min-w-0">
                                <span class="font-title text-sm font-extrabold text-dx-ink truncate">{{ $product['name'] }}</span>
                                <span class="text-[11px] text-dx-muted truncate">{{ $product['desc'] }}</span>
                            </div>
                        </div>
                        <span class="hidden group-aria-pressed:inline-flex px-2.5 py-0.5 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-[11px] font-bold shrink-0">انتخاب‌شده</span>
                        <span class="group-aria-pressed:hidden px-2.5 py-0.5 rounded-full bg-dx-surface-alt border border-dx-border text-dx-muted text-[11px] font-semibold shrink-0">مشاهده</span>
                    </button>
                @endforeach
            </div>
        @else
            <div class="bg-dx-surface rounded-2xl border border-dx-border p-8 flex flex-col items-center text-center gap-2">
                <div class="w-12 h-12 rounded-2xl bg-dx-surface-alt border border-dx-border text-dx-muted flex items-center justify-center">
                    <x-icon name="inventory_2" class="text-[24px]" />
                </div>
                <span class="font-title text-sm font-extrabold text-dx-ink">هنوز نرم‌افزاری به حساب شما اضافه نشده است</span>
                <span class="text-xs text-dx-muted max-w-md leading-relaxed">پس از خرید یا فعال‌سازی توسط کارشناسان بردیا سیستم، نرم‌افزارها و فایل لایسنس شما اینجا نمایش داده می‌شود.</span>
            </div>
        @endif
    </section>

    @if ($first)
        {{-- شاخص‌های نرم‌افزار انتخاب‌شده (با انتخاب کارت بالا به‌روز می‌شوند) --}}
        <section aria-label="خلاصه وضعیت" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">
            <div class="bg-dx-surface rounded-2xl border border-dx-border p-5 flex flex-col justify-between gap-3">
                <div class="min-h-6 flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-dx-muted">وضعیت قرارداد پشتیبانی</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold shrink-0">فعال</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span data-kpi="days" class="font-headline text-2xl font-extrabold text-dx-ink tabular-nums">{{ $first['days'] }}</span>
                    <span class="text-xs text-dx-muted">روز باقیمانده</span>
                </div>
                <span data-kpi="expiry" class="text-xs text-dx-muted">{{ $first['expiry'] }}</span>
            </div>

            <div class="bg-dx-surface rounded-2xl border border-dx-border p-5 flex flex-col justify-between gap-3">
                <div class="min-h-6 flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-dx-muted">نسخه فعلی شما</span>
                    <x-icon name="install_desktop" class="text-dx-orange text-[20px] shrink-0" />
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span data-kpi="current" class="font-headline text-2xl font-extrabold text-dx-ink tabular-nums" dir="ltr">{{ $first['current'] }}</span>
                </div>
                <span data-kpi="last-login" class="text-xs text-dx-muted">{{ $first['last_login'] }}</span>
            </div>

            <div class="bg-dx-surface rounded-2xl border border-dx-border p-5 flex flex-col justify-between gap-3">
                <div class="min-h-6 flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-dx-muted">آخرین نسخه منتشرشده</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-[11px] font-bold shrink-0">جدید</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span data-kpi="latest" class="font-headline text-2xl font-extrabold text-dx-ink tabular-nums" dir="ltr">{{ $first['latest'] }}</span>
                </div>
                <span data-kpi="release-date" class="text-xs text-dx-muted">{{ $first['release_date'] }}</span>
            </div>

            <div class="bg-dx-surface rounded-2xl border border-dx-border p-5 flex flex-col justify-between gap-3">
                <div class="min-h-6 flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-dx-muted">تیکت‌های پشتیبانی</span>
                    <x-icon name="support_agent" class="text-dx-blue text-[20px] shrink-0" />
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span data-kpi="tickets" class="font-headline text-2xl font-extrabold text-dx-ink tabular-nums">{{ $first['tickets'] }}</span>
                    <span class="text-xs text-dx-muted">تیکت در جریان</span>
                </div>
                <span data-kpi="tickets-detail" class="text-xs text-dx-muted">{{ $first['tickets_detail'] }}</span>
            </div>
        </section>

        {{-- ماژول‌های فعال --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <div class="lg:col-span-12 bg-dx-surface rounded-2xl border border-dx-border p-6 flex flex-col justify-between gap-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-col gap-0.5">
                        <h2 class="font-title text-base font-bold text-dx-ink">ماژول‌های فعال نرم‌افزار شما</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button" data-toast="{{ $soon }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold shadow-sm cursor-pointer">
                            <x-icon name="cloud_download" class="text-[17px]" />
                            <span>دانلود فایل نصبی</span>
                        </button>
                        <button type="button" data-toast="{{ $soon }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold shadow-sm cursor-pointer">
                            <x-icon name="key" class="text-[17px]" />
                            <span>دریافت فایل لایسنس</span>
                        </button>
                        <button type="button" data-toast="{{ $soon }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-dx-border hover:border-dx-orange text-xs font-bold text-dx-ink cursor-pointer">
                            <x-icon name="autorenew" class="text-[17px]" />
                            <span>تمدید پشتیبانی</span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($modules as $module)
                        @if ($module['on'])
                            <div class="p-3.5 rounded-xl bg-dx-surface-alt border border-dx-border flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <x-icon :name="$module['icon']" class="text-dx-orange text-[19px]" />
                                    <span class="text-xs font-bold text-dx-ink">{{ $module['name'] }}</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-emerald-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>روشن</span>
                                </span>
                            </div>
                        @else
                            <div class="p-3.5 rounded-xl bg-dx-surface-alt/50 border border-dx-border/70 flex items-center justify-between gap-2 opacity-75">
                                <div class="flex items-center gap-2.5">
                                    <x-icon :name="$module['icon']" class="text-dx-muted text-[19px]" />
                                    <span class="text-xs font-semibold text-dx-muted">{{ $module['name'] }}</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-[11px] font-semibold text-dx-muted">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                    <span>خاموش</span>
                                </span>
                            </div>
                        @endif
                    @endforeach

                    @if ($companyLimit)
                        <div class="sm:col-span-2 lg:col-span-3 p-3.5 rounded-xl bg-orange-50/70 border border-orange-200 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <x-icon name="domain" class="text-dx-orange text-[19px]" />
                                <span class="text-xs font-bold text-dx-ink">تعداد شرکت مجاز</span>
                            </div>
                            <span class="px-3 py-0.5 rounded-full bg-dx-surface border border-orange-200 text-xs font-extrabold text-dx-orange tabular-nums">{{ $companyLimit }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- آخرین تیکت‌ها --}}
    <section class="bg-dx-surface rounded-2xl border border-dx-border overflow-hidden">
        <div class="px-6 py-4 border-b border-dx-border flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-title text-base font-bold text-dx-ink">آخرین تیکت‌های پشتیبانی</h2>
            <a href="#" data-toast="{{ $soon }}" class="text-xs font-bold text-dx-orange hover:underline inline-flex items-center gap-1">
                <span>مشاهده همه تیکت‌ها</span>
                <x-icon name="arrow_back" class="text-[16px]" />
            </a>
        </div>

        @if (count($tickets))
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-dx-surface-alt border-b border-dx-border text-xs font-bold text-dx-muted">
                            <th class="py-3 px-6">شماره تیکت</th>
                            <th class="py-3 px-6">موضوع درخواست</th>
                            <th class="py-3 px-6">دپارتمان</th>
                            <th class="py-3 px-6">آخرین بروزرسانی</th>
                            <th class="py-3 px-6">وضعیت</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dx-border text-xs">
                        @foreach ($tickets as $ticket)
                            @php([$statusLabel, $statusClass] = $statuses[$ticket['status']] ?? $statuses['closed'])
                            <tr class="hover:bg-dx-surface-alt/60">
                                <td class="py-3.5 px-6 font-semibold text-dx-ink tabular-nums">{{ $ticket['no'] }}</td>
                                <td class="py-3.5 px-6 font-bold text-dx-ink">{{ $ticket['subject'] }}</td>
                                <td class="py-3.5 px-6 text-dx-muted">{{ $ticket['department'] }}</td>
                                <td class="py-3.5 px-6 text-dx-muted">{{ $ticket['updated'] }}</td>
                                <td class="py-3.5 px-6">
                                    <span class="inline-flex px-2.5 py-1 rounded-full border text-[11px] {{ $statusClass }}">{{ $statusLabel }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-10 text-center text-xs text-dx-muted font-semibold">هنوز تیکتی ثبت نکرده‌اید.</div>
        @endif
    </section>

@endsection
