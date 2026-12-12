@extends('layouts.site')

@section('content')

    {{-- هیرو تیره با تصویر لپ‌تاپ و ۸ ماژول --}}
    <section class="relative overflow-hidden dx-hero-bg text-white pt-14 pb-24">
        <img src="{{ asset('images/hero-laptop.webp') }}" alt="" width="1376" height="768" class="pointer-events-none absolute inset-0 w-full h-full object-cover object-center opacity-70" fetchpriority="high">
        <div class="pointer-events-none absolute inset-0 bg-linear-to-b from-dx-obsidian/45 via-dx-obsidian/65 to-dx-obsidian/90" aria-hidden="true"></div>

        <div class="relative z-10 max-w-[1200px] mx-auto px-6 grid grid-cols-1 lg:grid-cols-12 items-center gap-8 lg:gap-10">
            {{-- سمت راست: آرم و عنوان --}}
            <div class="lg:col-span-5 flex flex-col items-center lg:items-start text-center lg:text-right gap-4">
                <div class="flex flex-col sm:flex-row items-center gap-4">
                    <div class="w-24 h-24 md:w-28 md:h-28 shrink-0 flex items-center justify-center">
                        <img src="{{ asset('images/sigma-plus-emblem.webp') }}" alt="آرم سه‌بعدی سیگما پلاس" width="320" height="320" class="w-full h-full object-contain block">
                    </div>

                    <div class="flex flex-col items-center sm:items-start gap-2">
                        <h1 class="font-display text-4xl md:text-5xl font-extrabold tracking-tight text-white leading-tight" style="text-shadow: 0 2px 14px rgba(0, 0, 0, 0.85);">سیگما پلاس</h1>
                        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-medium text-slate-200">
                            <span class="w-2 h-2 rounded-full bg-dx-orange-bright"></span>
                            <span>همه چیز یکجـاست !</span>
                        </div>
                    </div>
                </div>

                <p class="text-base text-slate-200 max-w-md text-pretty leading-relaxed" style="text-shadow: 0 2px 10px rgba(0, 0, 0, 0.85);">
                    نرم‌افزار جامع حسابداری شرکتی، سامانه مودیان، فروش، انبارداری و خزانه‌داری
                </p>
            </div>

            {{-- سمت چپ: ماژول‌ها --}}
            <div class="lg:col-span-7 w-full grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach (config('site.hero_modules') as $module)
                    <a href="#explorer" class="group px-2 py-2 flex flex-col items-center justify-center text-center gap-1.5 transition-transform duration-200 hover:-translate-y-0.5" style="text-shadow: 0 2px 10px rgba(0, 0, 0, 0.95);">
                        <div class="w-9 h-9 rounded-xl bg-linear-to-br from-dx-orange-bright/25 to-dx-orange-bright/5 border border-dx-orange-bright/45 flex items-center justify-center">
                            <x-icon :name="$module['icon']" class="text-dx-orange-bright text-[20px]" />
                        </div>
                        <span class="font-title text-sm font-bold text-white">{{ $module['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- کارت شناور نمایش محصول (روی هیرو و محتوا) --}}
    <section id="showcase" class="relative z-20 -mt-12 pb-16">
        <div class="max-w-[1200px] mx-auto px-6">
            <div class="bg-dx-surface rounded-2xl shadow-2xl border border-dx-border p-8 md:p-10 grid grid-cols-12 gap-8 items-center">
                <div class="col-span-12 lg:col-span-5 flex flex-col gap-5">
                    <div class="inline-flex self-start items-center gap-2 px-3 py-1 rounded-md bg-orange-50 border border-orange-200 text-dx-orange text-xs font-bold">
                        <span>نسخه آزمایشی رایگان</span>
                    </div>
                    <h2 class="font-headline text-2xl md:text-3xl font-extrabold text-dx-ink leading-snug text-balance">
                        محیط واقعی سیگما پلاس را پیش از خرید امتحان کنید
                    </h2>
                    <p class="text-sm md:text-base text-dx-muted leading-relaxed text-pretty">
                        تمام بخش‌های حسابداری، فروش، انبار و خزانه در نسخه آزمایشی فعال هستند تا با خیال راحت کارایی نرم‌افزار را در کسب‌وکار خود بسنجید.
                    </p>
                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="#contact" class="inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-dx-orange hover:bg-dx-orange-hover text-white text-sm font-bold shadow-md">
                            <x-icon name="download" class="text-[20px]" />
                            <span>دانلود نسخه آزمایشی رایگان</span>
                        </a>
                        <a href="#explorer" class="inline-flex items-center gap-2 px-5 py-3 rounded-lg bg-dx-surface-alt hover:bg-slate-200 border border-dx-border text-dx-ink text-sm font-semibold">
                            <span>بررسی ماژول‌ها</span>
                        </a>
                    </div>
                </div>

                <div class="col-span-12 lg:col-span-7">
                    <div class="rounded-xl bg-dx-navy p-3 shadow-xl border border-slate-700/60">
                        <div class="flex items-center justify-between px-2 pb-2.5 text-xs text-slate-300">
                            <span class="font-semibold">نمایی از محیط نرم افزار سیگما پلاس</span>
                            <span class="font-mono text-dx-orange-bright" dir="ltr">Sigma Plus</span>
                        </div>
                        <div class="rounded-lg overflow-hidden bg-white border border-slate-800">
                            <img src="{{ asset('images/sigma-plus-dashboard.webp') }}" alt="نمای داشبورد نرم‌افزار سیگما پلاس" width="1600" height="860" class="w-full h-auto block" loading="lazy">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ماژول‌ها (تب‌ها) --}}
    <section id="explorer" class="py-12 scroll-mt-20">
        <div class="max-w-[1200px] mx-auto px-6 flex flex-col gap-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="flex flex-col gap-1.5">
                    <span class="text-xs font-bold text-dx-orange uppercase tracking-wide">امکانات تخصصی</span>
                    <h2 class="font-headline text-2xl md:text-3xl font-extrabold text-dx-ink">بخش‌های یکپارچه سیگما پلاس</h2>
                </div>
                <p class="text-sm text-dx-muted max-w-md">روی هر ماژول کلیک کنید تا جزئیات کامل آن نمایش داده شود.</p>
            </div>

            <div data-tabs class="grid grid-cols-12 gap-6 items-start">
                <div role="tablist" aria-label="ماژول‌های سیگما پلاس" class="col-span-12 md:col-span-5 flex flex-col gap-3">
                    @foreach (config('site.modules') as $module)
                        <button type="button" role="tab" id="mod-tab-{{ $module['id'] }}" aria-controls="mod-panel-{{ $module['id'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}"
                            class="group text-right px-5 py-4 rounded-xl border flex items-center justify-between cursor-pointer
                                   aria-selected:bg-dx-navy aria-selected:text-white aria-selected:border-dx-navy aria-selected:shadow-md
                                   aria-[selected=false]:bg-dx-surface aria-[selected=false]:text-dx-ink aria-[selected=false]:border-dx-border aria-[selected=false]:shadow-xs aria-[selected=false]:hover:border-dx-orange">
                            <div class="flex items-center gap-3">
                                <x-icon :name="$module['icon']" class="text-dx-orange group-aria-selected:text-dx-orange-bright text-[22px]" />
                                <span class="font-title text-sm font-bold">{{ $module['tab'] }}</span>
                            </div>
                            <x-icon name="chevron_left" class="group-aria-[selected=false]:text-dx-muted text-[18px]" />
                        </button>
                    @endforeach
                </div>

                <div class="col-span-12 md:col-span-7 bg-dx-surface rounded-2xl border border-dx-border shadow-lg p-8 min-h-[300px] flex flex-col justify-between gap-6">
                    @foreach (config('site.modules') as $module)
                        <div id="mod-panel-{{ $module['id'] }}" role="tabpanel" aria-labelledby="mod-tab-{{ $module['id'] }}" class="flex flex-col gap-4" @if (! $loop->first) hidden @endif>
                            <span class="inline-flex self-start px-3 py-1 rounded-full bg-dx-navy text-white text-xs font-semibold">{{ $module['badge'] }}</span>
                            <h3 class="font-headline text-xl font-extrabold text-dx-ink">{{ $module['title'] }}</h3>
                            <p class="text-sm md:text-base text-dx-muted leading-relaxed">{{ $module['text'] }}</p>
                            <div class="grid grid-cols-2 gap-3 pt-2">
                                @foreach ($module['features'] as $feature)
                                    <div class="p-3 rounded-lg bg-dx-surface-alt border border-dx-border text-xs font-semibold text-dx-ink">{{ $feature }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- مشتریان (نوار متحرک) --}}
    @if (count(config('site.clients')))
        <section id="clients" class="py-10 bg-dx-surface border-y border-dx-border overflow-hidden">
            <div class="max-w-[1200px] mx-auto px-6 flex flex-col gap-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="text-xs font-bold text-dx-orange uppercase tracking-wide">اعتماد کسب‌وکارها</span>
                        <span class="text-dx-border">|</span>
                        <h2 class="font-headline text-lg md:text-xl font-extrabold text-dx-ink">برخی از مشتریان سیگما پلاس</h2>
                    </div>
                    <p class="text-xs md:text-sm text-dx-muted">همراهی با مجموعه‌های صنعتی، بازرگانی و پیمانکاری</p>
                </div>

                <div class="relative overflow-hidden" dir="ltr">
                    <div class="pointer-events-none absolute inset-y-0 left-0 w-16 bg-linear-to-r from-dx-surface to-transparent z-10"></div>
                    <div class="pointer-events-none absolute inset-y-0 right-0 w-16 bg-linear-to-l from-dx-surface to-transparent z-10"></div>
                    <div class="dx-marquee-track gap-5 py-1">
                        {{-- دو بار تکرار برای حلقه‌ی بی‌وقفه --}}
                        @foreach ([false, true] as $duplicate)
                            @foreach (config('site.clients') as $client)
                                <div dir="rtl" @if ($duplicate) aria-hidden="true" @endif class="shrink-0 min-w-[148px] py-3 px-5 rounded-xl bg-dx-surface-alt border border-dx-border flex flex-col items-center justify-center text-center gap-2">
                                    <span class="w-20 h-20 rounded-xl bg-white border border-dx-border text-dx-orange flex items-center justify-center shrink-0 overflow-hidden p-1.5">
                                        @if ($client['logo'])
                                            <img src="{{ $client['logo'] }}" alt="{{ $duplicate ? '' : $client['name'] }}" class="w-full h-full object-contain" loading="lazy">
                                        @else
                                            <x-icon :name="$client['icon'] ?? 'apartment'" class="text-[32px]" />
                                        @endif
                                    </span>
                                    <span class="font-title text-sm font-bold text-dx-ink whitespace-nowrap">{{ $client['name'] }}</span>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- تضمین خرید و سایر نرم‌افزارها --}}
    <section id="downloads" class="py-14 bg-dx-surface">
        <div class="max-w-[1200px] mx-auto px-6 grid grid-cols-12 gap-8 items-stretch">
            <div id="trust" class="col-span-12 lg:col-span-6 rounded-2xl bg-linear-to-br from-dx-navy to-dx-slate text-white p-8 shadow-lg flex flex-col justify-between gap-6">
                <div class="flex flex-col gap-3">
                    <div class="inline-flex self-start items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-dx-orange-bright text-xs font-semibold">
                        <x-icon name="verified" class="text-[16px]" />
                        <span>تضمین خرید بدون ریسک</span>
                    </div>
                    <h2 class="font-headline text-2xl font-extrabold text-white">اول آزمایش کنید، بعد تصمیم بگیرید</h2>
                    <p class="text-sm text-slate-300 leading-relaxed">
                        تمام نرم‌افزارهای بردیا سیستم به‌صورت رایگان قابل دانلود و استفاده آزمایشی هستند. پس از اطمینان از عملکرد نرم‌افزار، با یک تماس محدودیت‌های نسخه آزمایشی برداشته می‌شود.
                    </p>
                </div>
                <div class="grid grid-cols-3 gap-4 pt-4 border-t border-white/15">
                    <div>
                        <div class="font-headline text-lg font-extrabold text-dx-orange-bright tabular-nums">از ۱۳۸۳</div>
                        <div class="text-xs text-slate-300">سابقه تولید</div>
                    </div>
                </div>
            </div>

            <div class="col-span-12 lg:col-span-6 rounded-2xl bg-dx-surface-alt border border-dx-border p-8 shadow-xs flex flex-col justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <h3 class="font-headline text-xl font-extrabold text-dx-ink">سایر نرم‌افزارها (دانلود سریع)</h3>
                    <p class="text-xs text-dx-muted">دسترسی مستقیم به ابزارهای تک‌منظوره و سفارش نرم‌افزار اختصاصی</p>
                </div>

                <div class="flex flex-col divide-y divide-dx-border bg-dx-surface rounded-xl border border-dx-border px-4">
                    @foreach (config('site.other_software') as $software)
                        <a href="{{ $software['href'] }}" class="flex items-center justify-between py-3 hover:text-dx-orange">
                            <span class="text-sm font-semibold">{{ $software['title'] }}</span>
                            <x-icon name="download" class="text-dx-orange text-[20px]" />
                        </a>
                    @endforeach
                    <a href="#contact" class="flex items-center justify-between py-3 hover:text-dx-orange">
                        <span class="text-sm font-semibold">طراحی نرم‌افزار سفارشی منطبق با کسب‌وکار شما</span>
                        <x-icon name="arrow_back" class="text-dx-blue text-[20px]" />
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- تماس --}}
    <section id="contact" class="bg-dx-obsidian text-white py-14 border-t border-white/10 scroll-mt-20">
        <div class="max-w-[1200px] mx-auto px-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-8">
            <div class="flex flex-col gap-3.5">
                <h2 class="font-headline text-2xl font-extrabold text-white">شما را تا رسیدن به خواسته‌هایتان همراهی می کنیم</h2>
                <div class="flex flex-col gap-2.5 text-sm text-slate-300">
                    <div class="flex items-start gap-2.5">
                        <x-icon name="location_on" class="text-dx-orange-bright text-[18px] mt-0.5" />
                        <span>{{ config('site.contact.address') }}</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <x-icon name="mail" class="text-dx-orange-bright text-[18px]" />
                        <span class="font-mono text-slate-200" dir="ltr">{{ config('site.contact.email') }}</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <x-icon name="call" class="text-dx-orange-bright text-[18px]" />
                        <span class="font-body text-slate-200 tabular-nums" dir="ltr">{{ config('site.contact.phones_text') }}</span>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-4 shrink-0">
                <a href="tel:{{ config('site.contact.tel') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-dx-orange hover:bg-dx-orange-hover text-white text-sm font-bold shadow-lg">
                    <x-icon name="call" class="text-[18px]" />
                    <span>تماس با ما</span>
                </a>
            </div>
        </div>
    </section>

@endsection
