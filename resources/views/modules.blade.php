@extends('layouts.site')

@section('title', 'ماژول‌های سیگما پلاس — بردیا سیستم')
@section('description', 'ماژول‌های تخصصی سیگما پلاس: حسابداری، خرید و فروش، انبارداری، خزانه‌داری، سامانه مودیان، دفاتر تجاری، گزارشات پیشرفته و دستیار هوش مصنوعی مالی.')
@section('contact_href', '#contact')

@section('content')

    {{-- سرصفحه با جستجو و فیلتر دسته‌بندی --}}
    <section class="relative overflow-hidden dx-hero-bg text-white pt-12 pb-16">
        <div class="max-w-[1200px] mx-auto px-6 flex flex-col items-center text-center gap-5">
            <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-semibold text-slate-200">
                <span class="w-2 h-2 rounded-full bg-dx-orange-bright"></span>
                <span>معماری یکپارچه {{ $count }} ماژول تخصصی</span>
            </div>

            <h1 class="font-display text-3xl md:text-4xl font-extrabold tracking-tight text-white leading-tight text-balance">ماژول‌های سیگما پلاس</h1>

            <p class="text-sm md:text-base text-slate-200 max-w-2xl text-pretty leading-relaxed">
                هر ماژول سیگما پلاس به‌صورت تخصصی برای یکی از ارکان مالی، فروش، انبار، خزانه و تکالیف قانونی طراحی شده و روی یک پایگاه داده واحد به‌صورت لحظه‌ای با هم در ارتباط هستند.
            </p>

            <div data-module-filter class="w-full max-w-4xl pt-3 flex flex-col gap-4 items-center">
                <div class="relative w-full max-w-md">
                    <x-icon name="search" class="text-slate-400 text-[19px] absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-module-search type="search" autocomplete="off" aria-label="جستجو در ماژول‌ها" placeholder="جستجو در نام ماژول یا امکانات..." class="w-full pr-10 pl-4 py-2.5 rounded-xl bg-white/10 border border-white/20 text-sm text-white placeholder-slate-400 focus:border-dx-orange-bright focus:ring-dx-orange-bright">
                </div>

                <div role="group" aria-label="دسته‌بندی ماژول‌ها" class="flex flex-wrap items-center justify-center gap-2">
                    @php($filterBtn = 'px-3.5 py-1.5 rounded-full border text-xs transition-colors cursor-pointer aria-pressed:bg-dx-orange aria-pressed:border-dx-orange aria-pressed:text-white aria-pressed:font-bold aria-pressed:shadow-xs aria-[pressed=false]:bg-white/10 aria-[pressed=false]:hover:bg-white/15 aria-[pressed=false]:border-white/15 aria-[pressed=false]:text-slate-200 aria-[pressed=false]:font-semibold')
                    <button type="button" data-category-btn data-category="all" aria-pressed="true" class="{{ $filterBtn }}">همه ماژول‌ها ({{ $count }})</button>
                    @foreach ($categories as $category)
                        <button type="button" data-category-btn data-category="{{ $category }}" aria-pressed="false" class="{{ $filterBtn }}">{{ $category }}</button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- کارت ماژول‌ها --}}
    <section class="py-12">
        <div class="max-w-[1200px] mx-auto px-6 flex flex-col gap-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
                @foreach ($modules as $module)
                    <article data-module-card data-category="{{ $module['category'] }}" data-search="{{ $module['title'] }} {{ $module['category'] }} {{ $module['summary'] }} {{ implode(' ', $module['features']) }}" class="bg-dx-surface border border-dx-border rounded-2xl p-6 shadow-xs hover:shadow-md hover:border-dx-orange/40 transition-all flex flex-col justify-between gap-5">
                        <div class="flex flex-col gap-4">
                            <div class="flex items-center gap-3.5">
                                <div class="w-12 h-12 rounded-2xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center shrink-0">
                                    <x-icon :name="$module['icon']" class="text-[24px]" />
                                </div>
                                <div class="flex flex-col gap-1">
                                    <h2 class="font-headline text-lg font-extrabold text-dx-ink">{{ $module['title'] }}</h2>
                                    <span class="inline-flex self-start px-2.5 py-0.5 rounded-full bg-dx-surface-alt border border-dx-border text-[11px] font-bold text-dx-muted">{{ $module['category'] }}</span>
                                </div>
                            </div>

                            <p class="text-xs md:text-sm text-dx-muted leading-relaxed">{{ $module['summary'] }}</p>

                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                @foreach (array_slice($module['features'], 0, 4) as $feature)
                                    <li class="flex items-start gap-2 text-xs text-dx-ink">
                                        <x-icon name="check_circle" class="text-emerald-600 text-[16px] mt-0.5 shrink-0" />
                                        <span class="leading-snug">{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="pt-4 border-t border-dx-border flex items-center justify-between gap-3">
                            <span class="text-[11px] text-dx-muted font-semibold">کاملاً یکپارچه با هسته سیگما پلاس</span>
                            <button type="button" data-open-dialog="module-dialog-{{ $module['id'] }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold transition-colors shrink-0 cursor-pointer">
                                <span>جزئیات کامل</span>
                                <x-icon name="arrow_back" class="text-[16px]" />
                            </button>
                        </div>
                    </article>
                @endforeach

                <div data-module-empty hidden class="col-span-full bg-dx-surface border border-dx-border rounded-2xl p-10 text-center text-sm text-dx-muted font-semibold">ماژولی با این مشخصات یافت نشد.</div>
            </div>
        </div>
    </section>

    {{-- نوار یکپارچگی --}}
    <section class="py-12 bg-dx-surface border-y border-dx-border">
        <div class="max-w-[1200px] mx-auto px-6 flex flex-col gap-6">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="flex flex-col gap-1.5">
                    <span class="text-xs font-bold text-dx-orange">یکپارچگی واقعی بدون ورود مجدد اطلاعات</span>
                    <h2 class="font-headline text-2xl font-extrabold text-dx-ink">یک فاکتور ثبت کنید؛ تمام ماژول‌ها همزمان به‌روز شوند</h2>
                </div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-dx-border bg-dx-surface-alt hover:bg-slate-200/70 text-dx-ink text-xs font-bold shrink-0">
                    <x-icon name="arrow_forward" class="text-[16px]" />
                    <span>بازگشت به صفحه اصلی</span>
                </a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex flex-col gap-2">
                    <div class="w-9 h-9 rounded-lg bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center">
                        <x-icon name="point_of_sale" class="text-[20px]" />
                    </div>
                    <span class="text-xs font-extrabold text-dx-ink">۱. صدور فاکتور فروش</span>
                    <span class="text-[11px] text-dx-muted leading-relaxed">ثبت کالا، تخفیف، ارزش افزوده و شرایط تسویه</span>
                </div>

                <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex flex-col gap-2">
                    <div class="w-9 h-9 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center">
                        <x-icon name="inventory_2" class="text-[20px]" />
                    </div>
                    <span class="text-xs font-extrabold text-dx-ink">۲. کسر خودکار انبار</span>
                    <span class="text-[11px] text-dx-muted leading-relaxed">صدور حواله خروج و به‌روزرسانی کاردکس ریالی</span>
                </div>

                <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex flex-col gap-2">
                    <div class="w-9 h-9 rounded-lg bg-blue-50 border border-blue-200 text-dx-blue flex items-center justify-center">
                        <x-icon name="payments" class="text-[20px]" />
                    </div>
                    <span class="text-xs font-extrabold text-dx-ink">۳. ثبت دریافت خزانه</span>
                    <span class="text-[11px] text-dx-muted leading-relaxed">ثبت چک، کارتخوان، واریز بانکی یا اقساط</span>
                </div>

                <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex flex-col gap-2">
                    <div class="w-9 h-9 rounded-lg bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center">
                        <x-icon name="calculate" class="text-[20px]" />
                    </div>
                    <span class="text-xs font-extrabold text-dx-ink">۴. صدور سند حسابداری</span>
                    <span class="text-[11px] text-dx-muted leading-relaxed">ثبت اتوماتیک در حساب‌های کل، معین و تفصیلی</span>
                </div>

                <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex flex-col gap-2 col-span-2 md:col-span-1">
                    <div class="w-9 h-9 rounded-lg bg-purple-50 border border-purple-200 text-purple-700 flex items-center justify-center">
                        <x-icon name="receipt_long" class="text-[20px]" />
                    </div>
                    <span class="text-xs font-extrabold text-dx-ink">۵. ارسال به مودیان</span>
                    <span class="text-[11px] text-dx-muted leading-relaxed">ارسال مستقیم صورتحساب الکترونیکی با امضای دیجیتال</span>
                </div>
            </div>
        </div>
    </section>

    @include('partials.contact-band', ['cta' => 'مشاوره و خرید'])

    {{-- پنجره جزئیات هر ماژول (dialog استاندارد مرورگر: Esc، تمرکز و پس‌زمینه خودکار) --}}
    @foreach ($modules as $module)
        <dialog id="module-dialog-{{ $module['id'] }}" aria-labelledby="module-dialog-title-{{ $module['id'] }}" class="m-auto w-[calc(100%-2rem)] max-w-2xl p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
            <div class="flex flex-col max-h-[90dvh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/70 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center shrink-0">
                            <x-icon :name="$module['icon']" class="text-[22px]" />
                        </div>
                        <div class="flex flex-col">
                            <h3 id="module-dialog-title-{{ $module['id'] }}" class="font-headline text-base font-extrabold text-dx-ink">{{ $module['title'] }}</h3>
                            <span class="text-[11px] font-bold text-dx-orange">{{ $module['category'] }}</span>
                        </div>
                    </div>
                    <button type="button" data-close-dialog aria-label="بستن" class="w-8 h-8 rounded-lg text-dx-muted hover:text-dx-ink hover:bg-slate-200/70 flex items-center justify-center cursor-pointer">
                        <x-icon name="close" class="text-[20px]" />
                    </button>
                </div>

                <div class="p-6 flex flex-col gap-5">
                    <p class="text-sm text-dx-ink leading-relaxed">{{ $module['summary'] }}</p>

                    <div class="flex flex-col gap-2.5">
                        <h4 class="text-xs font-extrabold text-dx-ink">امکانات کلیدی و گردش‌کارهای تخصصی</h4>
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs text-dx-muted">
                            @foreach ($module['features'] as $feature)
                                <li class="flex items-start gap-2">
                                    <x-icon name="check_circle" class="text-emerald-600 text-[16px] mt-0.5 shrink-0" />
                                    <span class="leading-relaxed">{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex flex-col gap-1.5">
                        <span class="text-xs font-extrabold text-dx-ink">ارتباط با سایر ماژول‌ها</span>
                        <span class="text-xs text-dx-muted leading-relaxed">{{ $module['integration'] }}</span>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-dx-border">
                        <button type="button" data-close-dialog class="px-4 py-2 rounded-xl border border-dx-border text-dx-muted hover:text-dx-ink text-xs font-bold cursor-pointer">بستن</button>
                        <a href="#contact" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold shadow-xs">
                            <x-icon name="download" class="text-[17px]" />
                            <span>درخواست دمو و مشاوره</span>
                        </a>
                    </div>
                </div>
            </div>
        </dialog>
    @endforeach

@endsection
