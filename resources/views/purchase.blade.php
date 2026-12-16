@extends('layouts.site')

@section('title', 'تضمین و نحوه خرید — بردیا سیستم | سیگما پلاس')
@section('description', 'ضمانت ۱۴ روزه بازگشت وجه، نسخه آزمایشی کامل، یک سال پشتیبانی و آموزش رایگان و مراحل خرید و راه‌اندازی سیگما پلاس.')

@section('content')

    @include('partials.page-hero', [
        'dot' => 'bg-emerald-400',
        'badge' => 'خرید مطمئن، لایسنس دائمی و پشتیبانی واقعی',
        'title' => 'تضمین و نحوه خرید سیگما پلاس',
        'text' => 'پیش از هر پرداختی نسخه کامل نرم‌افزار را در محیط واقعی کسب‌وکار خود امتحان کنید و پس از خرید هم تا ۱۴ روز از ضمانت بی‌قیدوشرط بازگشت وجه بهره‌مند شوید.',
    ])

    {{-- 3 Guarantee Pillars --}}
      <section class="relative z-20 -mt-8 pb-12">
        <div class="max-w-[1200px] mx-auto px-6 grid grid-cols-1 md:grid-cols-3 gap-6">
          <article data-reveal class="bg-dx-surface rounded-2xl border border-dx-border p-6 shadow-lg flex flex-col gap-3">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center">
              <x-icon name="verified_user" class="text-[24px]" />
            </div>
            <h2 class="font-headline text-lg font-extrabold text-dx-ink">ضمانت ۱۴ روزه بازگشت وجه</h2>
            <p class="text-xs md:text-sm text-dx-muted leading-relaxed">
              اگر تا ۱۴ روز پس از خرید و راه‌اندازی به هر دلیلی نرم‌افزار با نیازهای مجموعه شما هماهنگ نبود، کل مبلغ بدون کسر هزینه بازگردانده می‌شود.
            </p>
          </article>

          <article data-reveal class="bg-dx-surface rounded-2xl border border-dx-border p-6 shadow-lg flex flex-col gap-3">
            <div class="w-12 h-12 rounded-2xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center">
              <x-icon name="science" class="text-[24px]" />
            </div>
            <h2 class="font-headline text-lg font-extrabold text-dx-ink">تست کامل پیش از خرید</h2>
            <p class="text-xs md:text-sm text-dx-muted leading-relaxed">
              تمامی ماژول‌های حسابداری، فروش، انبار، خزانه و سامانه مودیان در نسخه آزمایشی فعال هستند تا قبل از تصمیم‌گیری با داده‌های واقعی تست کنید.
            </p>
          </article>

          <article data-reveal class="bg-dx-surface rounded-2xl border border-dx-border p-6 shadow-lg flex flex-col gap-3">
            <div class="w-12 h-12 rounded-2xl bg-blue-50 border border-blue-200 text-dx-blue flex items-center justify-center">
              <x-icon name="support_agent" class="text-[24px]" />
            </div>
            <h2 class="font-headline text-lg font-extrabold text-dx-ink">یک سال پشتیبانی و آموزش رایگان</h2>
            <p class="text-xs md:text-sm text-dx-muted leading-relaxed">
              همراه با خرید نرم‌افزار، نصب، راه‌اندازی اولیه، آموزش پرسنل و یک سال پشتیبانی مستقیم تلفنی و ریموت و دریافت تمام آپدیت‌ها ارائه می‌گردد.
            </p>
          </article>
        </div>
      </section>

      {{-- 4-Step Purchase Process --}}
      <section class="py-12 bg-dx-surface border-y border-dx-border">
        <div class="max-w-[1200px] mx-auto px-6 flex flex-col gap-8">
          <div class="flex flex-col gap-1.5 text-center items-center">
            <span class="text-xs font-bold text-dx-orange">مراحل شفاف و سریع</span>
            <h2 class="font-headline text-2xl font-extrabold text-dx-ink">نحوه خرید و راه‌اندازی در ۴ مرحله</h2>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
            <div data-reveal class="p-5 rounded-2xl bg-dx-surface-alt border border-dx-border flex flex-col gap-3">
              <div class="flex items-center justify-between">
                <span class="w-8 h-8 rounded-xl bg-dx-navy text-white text-xs font-extrabold flex items-center justify-center tabular-nums">۱</span>
                <x-icon name="checklist" class="text-dx-orange text-[22px]" />
              </div>
              <h3 class="font-headline text-sm font-extrabold text-dx-ink">مشاوره و انتخاب ماژول</h3>
              <p class="text-xs text-dx-muted leading-relaxed">بر اساس نوع فعالیت (بازرگانی، خدماتی، تولیدی) و تعداد کاربران، ترکیب دقیق ماژول‌ها مشخص می‌شود.</p>
            </div>

            <div data-reveal class="p-5 rounded-2xl bg-dx-surface-alt border border-dx-border flex flex-col gap-3">
              <div class="flex items-center justify-between">
                <span class="w-8 h-8 rounded-xl bg-dx-navy text-white text-xs font-extrabold flex items-center justify-center tabular-nums">۲</span>
                <x-icon name="play_circle" class="text-dx-orange text-[22px]" />
              </div>
              <h3 class="font-headline text-sm font-extrabold text-dx-ink">دمو و تست رایگان</h3>
              <p class="text-xs text-dx-muted leading-relaxed">نسخه آزمایشی روی سیستم شما نصب می‌شود یا جلسه آنلاین دمو برای حسابداران شما برگزار می‌گردد.</p>
            </div>

            <div data-reveal class="p-5 rounded-2xl bg-dx-surface-alt border border-dx-border flex flex-col gap-3">
              <div class="flex items-center justify-between">
                <span class="w-8 h-8 rounded-xl bg-dx-navy text-white text-xs font-extrabold flex items-center justify-center tabular-nums">۳</span>
                <x-icon name="receipt" class="text-dx-orange text-[22px]" />
              </div>
              <h3 class="font-headline text-sm font-extrabold text-dx-ink">صدور فاکتور</h3>
              <p class="text-xs text-dx-muted leading-relaxed">پس از تسویه، پیش‌فاکتور یا فاکتور صادر و مجوز استفاده دائمی از نرم‌افزار در پنل کاربری شما فعال می‌شود.</p>
            </div>

            <div data-reveal class="p-5 rounded-2xl bg-dx-surface-alt border border-dx-border flex flex-col gap-3">
              <div class="flex items-center justify-between">
                <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white text-xs font-extrabold flex items-center justify-center tabular-nums">۴</span>
                <x-icon name="rocket_launch" class="text-emerald-600 text-[22px]" />
              </div>
              <h3 class="font-headline text-sm font-extrabold text-dx-ink">نصب، آموزش و پشتیبانی</h3>
              <p class="text-xs text-dx-muted leading-relaxed">کارشناسان فنی نرم‌افزار را روی سرور یا سیستم‌ها نصب، کدینگ اولیه را تنظیم و آموزش را انجام می‌دهند.</p>
            </div>
          </div>
        </div>
      </section>

      {{-- Module Suitability Guidance Chart --}}
      <section class="py-12">
        <div class="max-w-[1200px] mx-auto px-6 flex flex-col gap-8">
          <div class="flex flex-col gap-1.5 text-center items-center">
            <span class="text-xs font-bold text-dx-orange">راهنمای انتخاب ماژول</span>
            <h2 class="font-headline text-2xl font-extrabold text-dx-ink">چه ماژول‌هایی از نرم‌افزار برای من مناسبه؟</h2>
            <p class="text-xs md:text-sm text-dx-muted">مسیر گام‌به‌گام زیر به شما کمک می‌کند دقیقاً همان ماژول‌هایی را تهیه کنید که کسب‌وکار شما به آن نیاز دارد.</p>
          </div>

          {{-- Top-to-Bottom Branching Flowchart Container --}}
          <div class="relative flex flex-col items-center">

            {{-- Step 1: Consultation --}}
            <div data-reveal class="w-full max-w-2xl bg-dx-surface rounded-2xl border border-dx-border p-5 md:p-6 shadow-xs flex items-start gap-4">
              <div class="w-11 h-11 rounded-2xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center shrink-0">
                <x-icon name="support_agent" class="text-[22px]" />
              </div>
              <div class="flex flex-col gap-1.5">
                <div class="flex items-center gap-2">
                  <span class="px-2 py-0.5 rounded-md bg-dx-navy text-white text-[11px] font-bold tabular-nums">گام ۱</span>
                  <h3 class="font-headline text-base font-extrabold text-dx-ink">دریافت مشاوره</h3>
                </div>
                <p class="text-xs text-dx-muted leading-relaxed">
                  با کارشناسان ما درباره نوع فعالیت (بازرگانی، خدماتی، تولیدی)، تعداد کاربران و فرآیندهای مالی خود مشورت کنید تا نیازهای واقعی شما مشخص شود.
                </p>
              </div>
            </div>

            {{-- Curved Vertical Connector: Step 1 -> Step 2 --}}
            <div class="flex items-center justify-center">
              <svg viewBox="0 0 48 52" class="w-12 h-[52px] overflow-visible" aria-hidden="true">
                <defs>
                  <linearGradient id="vGrad1" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#FF7A1A"></stop>
                    <stop offset="100%" stop-color="#1D4ED8"></stop>
                  </linearGradient>
                </defs>
                <path d="M 24 4 C 36 18, 12 34, 24 45" fill="none" stroke="url(#vGrad1)" stroke-width="2.5" stroke-dasharray="5 4" stroke-linecap="round"></path>
                <circle cx="24" cy="4" r="4" fill="#FF7A1A"></circle>
                <path d="M 18 40 L 24 48 L 30 40" fill="none" stroke="#1D4ED8" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></path>
              </svg>
            </div>

            {{-- Step 2: Demo --}}
            <div data-reveal class="w-full max-w-2xl bg-dx-surface rounded-2xl border border-dx-border p-5 md:p-6 shadow-xs flex items-start gap-4">
              <div class="w-11 h-11 rounded-2xl bg-blue-50 border border-blue-200 text-dx-blue flex items-center justify-center shrink-0">
                <x-icon name="play_circle" class="text-[22px]" />
              </div>
              <div class="flex flex-col gap-1.5">
                <div class="flex items-center gap-2">
                  <span class="px-2 py-0.5 rounded-md bg-dx-navy text-white text-[11px] font-bold tabular-nums">گام ۲</span>
                  <h3 class="font-headline text-base font-extrabold text-dx-ink">استفاده از نسخه دمو</h3>
                </div>
                <p class="text-xs text-dx-muted leading-relaxed">
                  نسخه دمو را به‌صورت رایگان روی سیستم خود نصب و بررسی کنید تا با محیط کاربری، سرعت و امکانات واقعی بخش‌های مختلف نرم‌افزار آشنا شوید.
                </p>
              </div>
            </div>

            {{-- Curved Vertical Connector: Step 2 -> Step 3 Header --}}
            <div class="flex items-center justify-center">
              <svg viewBox="0 0 48 52" class="w-12 h-[52px] overflow-visible" aria-hidden="true">
                <defs>
                  <linearGradient id="vGrad2" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#1D4ED8"></stop>
                    <stop offset="100%" stop-color="#B83E00"></stop>
                  </linearGradient>
                </defs>
                <path d="M 24 4 C 12 18, 36 34, 24 45" fill="none" stroke="url(#vGrad2)" stroke-width="2.5" stroke-dasharray="5 4" stroke-linecap="round"></path>
                <circle cx="24" cy="4" r="4" fill="#1D4ED8"></circle>
                <path d="M 18 40 L 24 48 L 30 40" fill="none" stroke="#B83E00" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></path>
              </svg>
            </div>

            {{-- Step 3 Hub Node --}}
            <div data-reveal class="w-full max-w-2xl bg-dx-surface rounded-2xl border-2 border-dx-orange/60 p-5 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-2xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center shrink-0">
                  <x-icon name="apps" class="text-[22px]" />
                </div>
                <div class="flex flex-col gap-1">
                  <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-dx-orange text-white text-[11px] font-bold tabular-nums">گام ۳</span>
                    <h3 class="font-headline text-base font-extrabold text-dx-ink">انتخاب ماژول‌های مورد نیاز</h3>
                  </div>
                  <p class="text-xs text-dx-muted">از شاخه‌های زیر ماژول‌های متناسب با کسب‌وکار خود را انتخاب کنید:</p>
                </div>
              </div>
              <span data-selected-count class="px-3 py-1.5 rounded-xl bg-dx-surface-alt border border-dx-border text-xs font-bold text-dx-ink tabular-nums shrink-0 self-start sm:self-center">۶ ماژول انتخاب شده</span>
            </div>

            {{-- 6-Branch Curved Fan-Out SVG (Desktop) --}}
            <div class="w-full">
              <svg viewBox="0 0 1152 84" class="hidden lg:block w-full h-[84px] overflow-visible" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                  <linearGradient id="branchOutGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#FF7A1A"></stop>
                    <stop offset="100%" stop-color="#B83E00"></stop>
                  </linearGradient>
                </defs>
                <path d="M 576 4 C 576 48, 91 32, 91 76" fill="none" stroke="url(#branchOutGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <path d="M 576 4 C 576 46, 285 34, 285 76" fill="none" stroke="url(#branchOutGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <path d="M 576 4 C 576 44, 479 38, 479 76" fill="none" stroke="url(#branchOutGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <path d="M 576 4 C 576 44, 673 38, 673 76" fill="none" stroke="url(#branchOutGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <path d="M 576 4 C 576 46, 867 34, 867 76" fill="none" stroke="url(#branchOutGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <path d="M 576 4 C 576 48, 1061 32, 1061 76" fill="none" stroke="url(#branchOutGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <circle cx="576" cy="4" r="5" fill="#FF7A1A"></circle>
                <path d="M 86 71 L 91 78 L 96 71" fill="none" stroke="#B83E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                <path d="M 280 71 L 285 78 L 290 71" fill="none" stroke="#B83E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                <path d="M 474 71 L 479 78 L 484 71" fill="none" stroke="#B83E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                <path d="M 668 71 L 673 78 L 678 71" fill="none" stroke="#B83E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                <path d="M 862 71 L 867 78 L 872 71" fill="none" stroke="#B83E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                <path d="M 1056 71 L 1061 78 L 1066 71" fill="none" stroke="#B83E00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
              </svg>
              <svg viewBox="0 0 48 40" class="lg:hidden mx-auto w-12 h-10 overflow-visible" aria-hidden="true">
                <path d="M 24 4 C 34 16, 14 24, 24 35" fill="none" stroke="#B83E00" stroke-width="2.5" stroke-dasharray="5 4" stroke-linecap="round"></path>
                <circle cx="24" cy="4" r="3.5" fill="#FF7A1A"></circle>
                <path d="M 18 30 L 24 37 L 30 30" fill="none" stroke="#B83E00" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></path>
              </svg>
            </div>

            {{-- ۶ شاخه ماژول (انتخابی) --}}
            @php
                $guidance = [
                    ['icon' => 'calculate', 'title' => 'حسابداری', 'text' => 'اسناد، کدینگ شناور و تراز آزمایشی'],
                    ['icon' => 'inventory_2', 'title' => 'انبارداری', 'text' => 'چندانباره، کاردکس و نقطه سفارش'],
                    ['icon' => 'point_of_sale', 'title' => 'فروش', 'text' => 'پیش‌فاکتور، فاکتور و پورسانت'],
                    ['icon' => 'shopping_cart', 'title' => 'خرید', 'text' => 'سفارش خرید، فاکتور و بهای تمام‌شده'],
                    ['icon' => 'payments', 'title' => 'خزانه‌داری', 'text' => 'صندوق، بانک، چک‌ها و اقساط'],
                    ['icon' => 'receipt_long', 'title' => 'سامانه مودیان', 'text' => 'ارسال صورتحساب و استعلام وضعیت'],
                ];
            @endphp
            <div data-reveal data-module-picker class="w-full grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                @foreach ($guidance as $item)
                    <button type="button" data-module-pick aria-pressed="true" class="group text-right p-4 rounded-xl border shadow-xs transition-all flex flex-col gap-2 cursor-pointer aria-pressed:border-2 aria-pressed:border-dx-orange aria-pressed:bg-orange-50/40 aria-[pressed=false]:border-dx-border aria-[pressed=false]:bg-dx-surface aria-[pressed=false]:hover:border-dx-orange/40">
                        <div class="flex items-center justify-between gap-2">
                            <div class="w-9 h-9 rounded-lg border border-dx-border flex items-center justify-center shrink-0 group-aria-pressed:bg-dx-surface group-aria-pressed:text-dx-orange group-aria-[pressed=false]:bg-dx-surface-alt group-aria-[pressed=false]:text-dx-muted">
                                <x-icon :name="$item['icon']" class="text-[20px]" />
                            </div>
                            <x-icon name="check_circle" class="hidden group-aria-pressed:inline-block text-[20px] text-emerald-600" />
                            <x-icon name="radio_button_unchecked" class="group-aria-pressed:hidden text-[20px] text-slate-300" />
                        </div>
                        <span class="font-headline text-sm font-extrabold text-dx-ink">{{ $item['title'] }}</span>
                        <span class="text-[11px] text-dx-muted leading-relaxed">{{ $item['text'] }}</span>
                    </button>
                @endforeach
            </div>
            {{-- 6-Branch Curved Converge SVG -> Step 4 (Desktop) --}}
            <div class="w-full">
              <svg viewBox="0 0 1152 84" class="hidden lg:block w-full h-[84px] overflow-visible" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                  <linearGradient id="branchInGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#B83E00"></stop>
                    <stop offset="100%" stop-color="#059669"></stop>
                  </linearGradient>
                </defs>
                <path d="M 91 4 C 91 48, 576 32, 576 76" fill="none" stroke="url(#branchInGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <path d="M 285 4 C 285 46, 576 34, 576 76" fill="none" stroke="url(#branchInGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <path d="M 479 4 C 479 44, 576 38, 576 76" fill="none" stroke="url(#branchInGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <path d="M 673 4 C 673 44, 576 38, 576 76" fill="none" stroke="url(#branchInGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <path d="M 867 4 C 867 46, 576 34, 576 76" fill="none" stroke="url(#branchInGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <path d="M 1061 4 C 1061 48, 576 32, 576 76" fill="none" stroke="url(#branchInGrad)" stroke-width="2.2" stroke-dasharray="6 4" stroke-linecap="round"></path>
                <circle cx="91" cy="4" r="3.5" fill="#B83E00"></circle>
                <circle cx="285" cy="4" r="3.5" fill="#B83E00"></circle>
                <circle cx="479" cy="4" r="3.5" fill="#B83E00"></circle>
                <circle cx="673" cy="4" r="3.5" fill="#B83E00"></circle>
                <circle cx="867" cy="4" r="3.5" fill="#B83E00"></circle>
                <circle cx="1061" cy="4" r="3.5" fill="#B83E00"></circle>
                <path d="M 569 70 L 576 79 L 583 70" fill="none" stroke="#059669" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></path>
              </svg>
              <svg viewBox="0 0 48 44" class="lg:hidden mx-auto w-12 h-11 overflow-visible" aria-hidden="true">
                <path d="M 24 4 C 14 16, 34 28, 24 38" fill="none" stroke="#059669" stroke-width="2.5" stroke-dasharray="5 4" stroke-linecap="round"></path>
                <circle cx="24" cy="4" r="3.5" fill="#B83E00"></circle>
                <path d="M 18 33 L 24 40 L 30 33" fill="none" stroke="#059669" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></path>
              </svg>
            </div>

            {{-- Step 4: Purchase & Register Software License/Credit --}}
            <div data-reveal class="w-full max-w-3xl bg-dx-surface rounded-2xl border-2 border-emerald-200 p-6 shadow-md flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
              <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                  <x-icon name="verified" class="text-[22px]" />
                </div>
                <div class="flex flex-col gap-1.5">
                  <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-emerald-600 text-white text-[11px] font-bold tabular-nums">گام ۴</span>
                    <h3 class="font-headline text-base font-extrabold text-dx-ink">خرید و ثبت امتیاز نرم‌افزار برای شما</h3>
                  </div>
                  <p class="text-xs text-dx-muted leading-relaxed">
                    پس از نهایی شدن ماژول‌های انتخابی و تسویه، فاکتور صادر شده و مالکیت و امتیاز استفاده دائمی از نرم‌افزار به نام مجموعه شما در پنل کاربری ثبت و فعال می‌گردد.
                  </p>
                </div>
              </div>
              <a href="{{ route('contact') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold shadow-xs shrink-0 transition-colors">
                <x-icon name="call" class="text-[17px]" />
                <span>درخواست مشاوره و خرید</span>
              </a>
            </div>

          </div>

          {{-- Licensing Note --}}
          <div data-reveal class="bg-dx-surface rounded-2xl border border-dx-border p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5">
              <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 text-dx-blue flex items-center justify-center shrink-0">
                <x-icon name="key" class="text-[20px]" />
              </div>
              <div class="flex flex-col gap-1">
                <h3 class="text-sm font-extrabold text-dx-ink">لایسنس دائمی با مالکیت کامل داده‌ها</h3>
                <p class="text-xs text-dx-muted leading-relaxed">
                  پس از پایان سال اول، نرم‌افزار بدون هیچ محدودیتی به کار خود ادامه می‌دهد و تمدید قرارداد پشتیبانی و دریافت نسخه‌های جدید کاملاً اختیاری است.
                </p>
              </div>
            </div>
            <a href="{{ route('modules') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-dx-border bg-dx-surface-alt hover:bg-slate-200 text-dx-ink text-xs font-bold shrink-0">
              <span>مشاهده ماژول‌ها</span>
              <x-icon name="arrow_back" class="text-[16px]" />
            </a>
          </div>
        </div>
      </section>

    @include('partials.contact-band')

@endsection
