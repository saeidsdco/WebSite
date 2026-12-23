@extends('layouts.panel')

@section('title', 'داشبورد کاربری — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'داشبورد کاربری')

@section('content')

    @php
        $first = $products[0] ?? null;
        $supportTones = [
            'emerald' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
            'orange' => 'bg-orange-50 border-orange-200 text-dx-orange',
            'red' => 'bg-red-50 border-red-200 text-red-700',
            'muted' => 'bg-slate-100 border-slate-200 text-dx-muted',
        ];
        $ticketStatuses = [
            'waiting' => 'bg-amber-50 border-amber-200 text-amber-700 font-bold',
            'review' => 'bg-orange-50 border-orange-200 text-dx-orange font-bold',
            'answered' => 'bg-blue-50 border-blue-200 text-dx-blue font-bold',
            'closed' => 'bg-slate-100 border-slate-200 text-dx-muted font-semibold',
        ];
        $soon = 'این بخش به‌زودی فعال می‌شود.';
    @endphp

    @if (session('status'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-xs font-bold text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-xs font-bold text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    @if (! $first)
        {{-- حالت بدون محصول: فعال‌سازی نسخه آزمایشی --}}
        <section aria-label="بدون محصول" class="bg-dx-surface rounded-2xl border border-dx-border p-10 flex flex-col items-center text-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center">
                <x-icon name="inventory_2" class="text-[28px]" />
            </div>
            <div class="flex flex-col gap-1.5">
                <h2 class="font-title text-lg font-extrabold text-dx-ink">شما هنوز هیچ محصولی ندارید</h2>
                <p class="text-xs text-dx-muted max-w-md leading-relaxed">برای آشنایی با امکانات نرم‌افزار سیگما پلاس می‌توانید همین حالا نسخه آزمایشی را رایگان روی حساب خود فعال کنید.</p>
            </div>
            <form method="POST" action="{{ route('panel.demo') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-extrabold shadow-sm transition-colors cursor-pointer">
                    <x-icon name="bolt" class="text-[18px]" />
                    <span>فعالسازی نسخه آزمایشی</span>
                </button>
            </form>
        </section>
    @else
        {{-- انتخاب محصول (فقط وقتی کاربر بیش از یک محصول دارد) --}}
        @if (count($products) > 1)
            <section aria-label="نرم‌افزارهای شما" class="flex flex-col gap-3.5">
                <div class="flex flex-col gap-0.5">
                    <h2 class="font-title text-base font-bold text-dx-ink">نرم‌افزارهای شما</h2>
                    <span class="text-xs text-dx-muted">برای مشاهده وضعیت و دریافت فایل نصبی، نرم‌افزار مورد نظر را انتخاب کنید</span>
                </div>

                <div data-product-switcher class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($products as $item)
                        <button type="button" data-product-card aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            data-name="{{ $item['name'] }}"
                            data-active="{{ $item['is_active'] ? '1' : '0' }}"
                            data-sigma="{{ $item['is_sigma'] ? '1' : '0' }}"
                            data-support-badge="{{ $item['support_badge'] }}"
                            data-support-tone="{{ $item['support_tone'] }}"
                            data-days="{{ $item['days'] }}"
                            data-days-unit="{{ $item['days_unit'] }}"
                            data-expiry="{{ $item['expiry'] }}"
                            data-current="{{ $item['current'] }}"
                            data-last-login="{{ $item['last_login'] }}"
                            data-latest="{{ $item['latest'] }}"
                            data-release-date="{{ $item['release_date'] }}"
                            data-tickets="{{ $item['tickets'] }}"
                            data-tickets-detail="{{ $item['tickets_detail'] }}"
                            data-installer-url="{{ $item['installer_url'] }}"
                            data-company-limit="{{ $item['company_limit'] ?? '' }}"
                            data-modules='@json($item['modules'])'
                            class="group text-right bg-dx-surface rounded-2xl p-4 flex items-center justify-between gap-3 transition-colors cursor-pointer border aria-pressed:border-2 aria-pressed:border-dx-orange aria-pressed:shadow-xs aria-[pressed=false]:border-dx-border aria-[pressed=false]:hover:border-dx-orange {{ $item['is_active'] ? '' : 'opacity-65' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-product-icon :product="$item['product']" class="w-11 h-11 rounded-xl shrink-0" />
                                <div class="flex flex-col min-w-0">
                                    <span class="font-title text-sm font-extrabold text-dx-ink truncate">{{ $item['name'] }}</span>
                                    <span class="text-[11px] text-dx-muted truncate">{{ $item['group_label'] }}</span>
                                </div>
                            </div>
                            @if (! $item['is_active'])
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-dx-muted text-[11px] font-bold shrink-0">غیرفعال</span>
                            @else
                                <span class="hidden group-aria-pressed:inline-flex px-2.5 py-0.5 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-[11px] font-bold shrink-0">انتخاب‌شده</span>
                                <span class="group-aria-pressed:hidden px-2.5 py-0.5 rounded-full bg-dx-surface-alt border border-dx-border text-dx-muted text-[11px] font-semibold shrink-0">مشاهده</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- هشدار محصول غیرفعال --}}
        <div data-inactive-banner class="{{ $first['is_active'] ? 'hidden' : '' }} rounded-2xl border border-slate-300 bg-slate-100 px-5 py-3.5 flex items-center gap-2.5 text-xs font-bold text-dx-muted">
            <x-icon name="info" class="text-[18px] shrink-0" />
            <span>محصول <span data-inactive-name class="text-dx-ink">{{ $first['name'] }}</span> در حال حاضر غیرفعال است. برای فعال‌سازی مجدد با پشتیبانی تماس بگیرید.</span>
        </div>

        {{-- شاخص‌های نرم‌افزار انتخاب‌شده --}}
        <section aria-label="خلاصه وضعیت" data-dashboard-body class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch {{ $first['is_active'] ? '' : 'opacity-65' }}">
            <div class="bg-dx-surface rounded-2xl border border-dx-border p-5 flex flex-col justify-between gap-3">
                <div class="min-h-6 flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-dx-muted">وضعیت قرارداد پشتیبانی</span>
                    <span data-kpi="support-badge" class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold shrink-0 {{ $supportTones[$first['support_tone']] ?? $supportTones['muted'] }}">{{ $first['support_badge'] }}</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span data-kpi="days" class="font-headline text-2xl font-extrabold text-dx-ink tabular-nums">{{ $first['days'] }}</span>
                    <span data-kpi="days-unit" class="text-xs text-dx-muted">{{ $first['days_unit'] }}</span>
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

        {{-- دانلود فایل نصبی و ماژول‌های فعال (ماژول‌ها فقط برای محصول ۲۶۸۷) --}}
        <section class="bg-dx-surface rounded-2xl border border-dx-border p-6 flex flex-col gap-5 {{ $first['is_active'] ? '' : 'opacity-65' }}" data-dashboard-body>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-col gap-0.5">
                    <h2 data-modules-heading class="font-title text-base font-bold text-dx-ink">{{ $first['is_sigma'] ? 'ماژول‌های فعال نرم‌افزار شما' : 'دریافت و مدیریت نرم‌افزار' }}</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <a data-installer-link href="{{ $first['installer_url'] ?: '#' }}"
                        class="{{ $first['installer_url'] ? '' : 'hidden' }} inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold shadow-sm">
                        <x-icon name="cloud_download" class="text-[17px]" />
                        <span>دانلود فایل نصبی</span>
                    </a>
                    <button type="button" data-installer-disabled disabled
                        title="فایل نصبی برای گروه این محصول ثبت نشده یا محصول غیرفعال است"
                        class="{{ $first['installer_url'] ? 'hidden' : '' }} inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-200 text-dx-muted text-xs font-bold cursor-not-allowed">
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

            @php
                $renderModules = $first['is_sigma'] ? $first['modules'] : [
                    ['key' => 'ACC', 'icon' => 'account_balance', 'name' => 'حسابداری', 'on' => false],
                    ['key' => 'STO', 'icon' => 'inventory_2', 'name' => 'انبارداری', 'on' => false],
                    ['key' => 'SUP', 'icon' => 'shopping_cart', 'name' => 'خرید', 'on' => false],
                    ['key' => 'CUS', 'icon' => 'point_of_sale', 'name' => 'فروش', 'on' => false],
                    ['key' => 'TRE', 'icon' => 'payments', 'name' => 'خزانه‌داری', 'on' => false],
                    ['key' => 'TAX', 'icon' => 'receipt_long', 'name' => 'سامانه مودیان', 'on' => false],
                ];
            @endphp
            <div data-modules-section class="{{ $first['is_sigma'] ? '' : 'hidden' }}">
                <div data-modules-grid class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($renderModules as $module)
                        <div data-module-card="{{ $module['key'] }}" class="p-3.5 rounded-xl border flex items-center justify-between gap-2 {{ $module['on'] ? 'bg-dx-surface-alt border-dx-border' : 'bg-dx-surface-alt/50 border-dx-border/70 opacity-75' }}">
                            <div class="flex items-center gap-2.5">
                                <x-icon :name="$module['icon']" class="{{ $module['on'] ? 'text-dx-orange' : 'text-dx-muted' }} text-[19px]" data-module-icon />
                                <span data-module-name class="text-xs {{ $module['on'] ? 'font-bold text-dx-ink' : 'font-semibold text-dx-muted' }}">{{ $module['name'] }}</span>
                            </div>
                            <span data-module-state class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] {{ $module['on'] ? 'bg-emerald-50 border-emerald-200 font-bold text-emerald-700' : 'bg-slate-100 border-slate-200 font-semibold text-dx-muted' }}">
                                <span data-module-dot class="w-1.5 h-1.5 rounded-full {{ $module['on'] ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                <span data-module-label>{{ $module['on'] ? 'روشن' : 'خاموش' }}</span>
                            </span>
                        </div>
                    @endforeach

                    <div data-company-limit-card class="{{ $first['company_limit'] ? '' : 'hidden' }} sm:col-span-2 lg:col-span-3 p-3.5 rounded-xl bg-orange-50/70 border border-orange-200 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <x-icon name="domain" class="text-dx-orange text-[19px]" />
                            <span class="text-xs font-bold text-dx-ink">تعداد شرکت مجاز</span>
                        </div>
                        <span data-kpi="company-limit" class="px-3 py-0.5 rounded-full bg-dx-surface border border-orange-200 text-xs font-extrabold text-dx-orange tabular-nums">{{ $first['company_limit'] ?? '' }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- آخرین تیکت‌ها --}}
        <section class="bg-dx-surface rounded-2xl border border-dx-border overflow-hidden">
            <div class="px-6 py-4 border-b border-dx-border flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-title text-base font-bold text-dx-ink">آخرین تیکت‌های پشتیبانی</h2>
                @if ($canAccessTickets)
                    <a href="{{ route('panel.tickets.index') }}" class="text-xs font-bold text-dx-orange hover:underline inline-flex items-center gap-1">
                        <span>مشاهده همه تیکت‌ها</span>
                        <x-icon name="arrow_back" class="text-[16px]" />
                    </a>
                @endif
            </div>

            @if (count($tickets))
                <div class="overflow-x-auto">
                    <table class="w-full text-right border-collapse">
                        <thead>
                            <tr class="bg-dx-surface-alt border-b border-dx-border text-xs font-bold text-dx-muted">
                                <th class="py-3 px-6">شماره تیکت</th>
                                <th class="py-3 px-6">موضوع درخواست</th>
                                <th class="py-3 px-6">نرم‌افزار</th>
                                <th class="py-3 px-6">آخرین بروزرسانی</th>
                                <th class="py-3 px-6">وضعیت</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-dx-border text-xs">
                            @foreach ($tickets as $ticket)
                                @php($statusClass = $ticketStatuses[$ticket['status']] ?? $ticketStatuses['closed'])
                                <tr class="hover:bg-dx-surface-alt/60">
                                    <td class="py-3.5 px-6 font-semibold text-dx-ink tabular-nums">{{ $ticket['no'] }}</td>
                                    <td class="py-3.5 px-6 font-bold text-dx-ink">
                                        @if ($canAccessTickets)
                                            <a href="{{ route('panel.tickets.index', ['ticket' => $ticket['id']]) }}" class="hover:text-dx-orange">{{ $ticket['subject'] }}</a>
                                        @else
                                            {{ $ticket['subject'] }}
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-6 text-dx-muted">{{ $ticket['product'] }}</td>
                                    <td class="py-3.5 px-6 text-dx-muted">{{ $ticket['updated'] }}</td>
                                    <td class="py-3.5 px-6">
                                        <span class="inline-flex px-2.5 py-1 rounded-full border text-[11px] {{ $statusClass }}">{{ $ticket['status_label'] }}</span>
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
    @endif

@endsection
