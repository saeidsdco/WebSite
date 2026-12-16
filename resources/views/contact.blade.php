@extends('layouts.site')

@section('title', 'تماس با ما — بردیا سیستم | سیگما پلاس')
@section('description', 'راه‌های ارتباط با شرکت نرم‌افزاری بردیا سیستم: تلفن دفتر مرکزی اهواز، همراه، ایمیل رسمی و آدرس دفتر.')

@section('content')

    @include('partials.page-hero', [
        'badge' => 'ارتباط مستقیم با تیم فروش، مشاوره و پشتیبانی فنی',
        'title' => 'تماس با شرکت نرم‌افزاری بردیا سیستم',
        'text' => 'برای دریافت مشاوره انتخاب ماژول‌ها، درخواست نسخه آزمایشی رایگان سیگما پلاس یا پیگیری امور پشتیبانی از راه‌های ارتباطی زیر با ما در تماس باشید.',
    ])

    {{-- Main Contact Grid --}}
      <section id="contact-channels" class="py-12">
        <div class="max-w-[1200px] mx-auto px-6 grid grid-cols-1 lg:grid-cols-12 gap-7 items-stretch">

          {{-- Right Column: Direct Phone & Email Card --}}
          <div class="lg:col-span-6 bg-dx-surface rounded-2xl border border-dx-border p-6 md:p-7 shadow-xs flex flex-col justify-between gap-5">
            <div class="flex flex-col gap-5">
              <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center shrink-0">
                  <x-icon name="support_agent" class="text-[20px]" />
                </div>
                <h2 class="font-headline text-lg font-extrabold text-dx-ink">راه‌های ارتباط مستقیم</h2>
              </div>

              <div class="flex flex-col gap-3">
                <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex items-center justify-between gap-3">
                  <div class="flex items-center gap-3">
                    <x-icon name="call" class="text-dx-orange text-[20px]" />
                    <div class="flex flex-col">
                      <span class="text-xs font-semibold text-dx-muted">تلفن دفتر مرکزی (اهواز)</span>
                      <a href="tel:{{ config('site.contact.phone') }}" class="text-base font-extrabold text-dx-ink hover:text-dx-orange tabular-nums" dir="ltr">{{ config('site.contact.phone_display') }}</a>
                    </div>
                  </div>
                  <a href="tel:{{ config('site.contact.phone') }}" aria-label="تماس با {{ config('site.contact.phone_display') }}" title="تماس تلفنی" class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-orange-200 bg-orange-50 hover:bg-dx-orange text-dx-orange hover:text-white transition-colors shrink-0">
                    <x-icon name="call" class="text-[18px]" />
                  </a>
                </div>

                <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex items-center justify-between gap-3">
                  <div class="flex items-center gap-3">
                    <x-icon name="smartphone" class="text-dx-orange text-[20px]" />
                    <div class="flex flex-col">
                      <span class="text-xs font-semibold text-dx-muted">همراه و پشتیبانی مستقیم</span>
                      <a href="tel:{{ config('site.contact.mobile') }}" class="text-base font-extrabold text-dx-ink hover:text-dx-orange tabular-nums" dir="ltr">{{ config('site.contact.mobile_display') }}</a>
                    </div>
                  </div>
                  <a href="tel:{{ config('site.contact.mobile') }}" aria-label="تماس با {{ config('site.contact.mobile_display') }}" title="تماس تلفنی" class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-orange-200 bg-orange-50 hover:bg-dx-orange text-dx-orange hover:text-white transition-colors shrink-0">
                    <x-icon name="call" class="text-[18px]" />
                  </a>
                </div>

                <div class="p-4 rounded-xl bg-dx-surface-alt border border-dx-border flex items-center justify-between gap-3">
                  <div class="flex items-center gap-3 min-w-0">
                    <x-icon name="mail" class="text-dx-orange text-[20px] shrink-0" />
                    <div class="flex flex-col min-w-0">
                      <span class="text-xs font-semibold text-dx-muted">پست الکترونیک رسمی</span>
                      <a href="mailto:{{ config('site.contact.email') }}" class="text-base font-mono font-bold text-dx-ink hover:text-dx-orange truncate" dir="ltr">{{ config('site.contact.email') }}</a>
                    </div>
                  </div>
                  <button type="button" data-copy="{{ config('site.contact.email') }}" class="px-3 py-1.5 rounded-lg border border-dx-border bg-white hover:bg-slate-50 text-xs font-bold text-dx-ink transition-colors shrink-0 cursor-pointer">کپی</button>
                </div>
              </div>
            </div>

            <div class="pt-4 border-t border-dx-border flex items-center gap-2 text-xs md:text-sm text-dx-muted">
              <x-icon name="schedule" class="text-dx-orange text-[18px] shrink-0" />
              <span>{{ config('site.contact.hours') }}</span>
            </div>
          </div>

          {{-- Left Column: Office Address & Portal Link --}}
          <div class="lg:col-span-6 flex flex-col justify-between gap-5">

            {{-- Office Address & Location Card --}}
            <div class="bg-dx-surface rounded-2xl border border-dx-border overflow-hidden shadow-xs flex flex-col flex-1">
              @php
                $lat = config('site.contact.lat');
                $lng = config('site.contact.lng');
                $bbox = implode(',', [round($lng - 0.006, 5), round($lat - 0.0035, 5), round($lng + 0.006, 5), round($lat + 0.0035, 5)]);
                $mapSrc = 'https://www.openstreetmap.org/export/embed.html?bbox='.urlencode($bbox).'&layer=mapnik&marker='.urlencode($lat.','.$lng);
              @endphp
              <div class="relative h-64 border-b border-dx-border bg-dx-surface-alt">
                <iframe src="{{ $mapSrc }}" title="نقشه دفتر مرکزی بردیا سیستم" loading="lazy" referrerpolicy="no-referrer" class="absolute inset-0 w-full h-full border-0"></iframe>
              </div>

              <div class="p-6 flex flex-col justify-between gap-4 flex-1">
                <p class="text-sm text-dx-ink font-semibold leading-relaxed">
                  {{ config('site.contact.address') }}
                </p>
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-copy="{{ config('site.contact.address') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-dx-border bg-dx-surface-alt hover:bg-slate-100 text-xs font-bold text-dx-ink transition-colors cursor-pointer">
                      <x-icon name="content_copy" class="text-[16px]" />
                      <span>کپی آدرس</span>
                    </button>
                    <a href="{{ config('site.contact.map_url') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-orange-200 bg-orange-50 hover:bg-dx-orange text-dx-orange hover:text-white text-xs font-bold transition-colors">
                      <x-icon name="directions" class="text-[16px]" />
                      <span>مسیریابی روی نقشه</span>
                    </a>
                  </div>
                </div>
              </div>
            </div>

            {{-- Existing Customers Portal Card --}}
            <div class="rounded-2xl bg-dx-obsidian text-white p-6 border border-white/10 flex flex-col gap-3">
              <div class="flex items-center justify-between gap-3">
                <div class="flex flex-col gap-1">
                  <span class="text-sm font-extrabold text-white">مشتری فعلی سیگما پلاس هستید؟</span>
                  <span class="text-xs text-slate-300">برای پیگیری سریع‌تر و ارسال فایل، تیکت پشتیبانی ثبت کنید.</span>
                </div>
                <a href="#" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold whitespace-nowrap shrink-0 transition-colors">
                  <x-icon name="support_agent" class="text-[17px]" />
                  <span>ثبت تیکت</span>
                </a>
              </div>
            </div>

          </div>
        </div>
      </section>

@endsection
