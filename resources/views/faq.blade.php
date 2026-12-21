@extends('layouts.site')

@section('title', 'سوالات متداول — بردیا سیستم | سیگما پلاس')
@section('description', 'پاسخ سوالات پرتکرار درباره نصب، شبکه، لایسنس، سامانه مودیان و فایل‌های دانلودی رفع خطا در سیگما پلاس.')

@section('content')

    @include('partials.page-hero', [
        'badge' => 'پاسخ پرسش‌های رایج و فایل‌های کمکی رفع مشکل',
        'title' => 'سوالات متداول سیگما پلاس',
        'text' => 'پاسخ سوالات پرتکرار درباره نصب، شبکه، لایسنس، سامانه مودیان و فایل‌های دانلودی رفع خطا را اینجا مشاهده کنید.',
        'search' => 'جستجو در سوالات یا خطاها...',
        'filters' => $filters,
    ])

    <section class="py-12">
        <div class="max-w-[960px] mx-auto px-6 flex flex-col gap-4">
            <div class="flex flex-col gap-3.5">
                @foreach ($faqs as $faq)
                    {{-- آکاردئون انیمیشنی با <details> (JS: initAccordions)؛ هر لحظه فقط یک سوال در گروه باز است --}}
                    <details data-reveal data-accordion data-accordion-group="faq" @if ($loop->first) open data-open @endif data-filter-item data-filter-category="{{ $faq['category'] }}" data-search="{{ $faq['question'] }} {{ $faq['answer_text'] }} {{ implode(' ', $faq['tags']) }} @foreach ($faq['files'] as $file){{ $file['title'] }} {{ $file['name'] }} @endforeach" class="group bg-dx-surface rounded-2xl border border-dx-border shadow-xs hover:border-dx-orange/40 data-open:border-dx-orange/60 data-open:ring-1 data-open:ring-dx-orange/60 overflow-hidden transition-[border-color,box-shadow] duration-300">
                        <summary class="w-full px-6 py-4 text-right flex items-center justify-between gap-4 cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                            <div class="flex items-center gap-3">
                                <span class="w-8 h-8 rounded-lg bg-dx-surface-alt text-dx-navy group-data-open:bg-dx-orange group-data-open:text-white flex items-center justify-center shrink-0 transition-colors">
                                    <x-icon name="help" class="text-[18px]" />
                                </span>
                                <div class="flex flex-col gap-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-title text-sm font-extrabold text-dx-ink">{{ $faq['question'] }}</span>
                                        @if (count($faq['files']))
                                            <span class="px-2 py-0.5 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-[10px] font-bold">{{ count($faq['files']) > 1 ? \App\Support\Fa::digits(count($faq['files'])).' فایل پیوست' : 'همراه با فایل' }}</span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-dx-muted">{{ implode('، ', $faq['tags']) }}</span>
                                </div>
                            </div>
                            <x-icon name="expand_more" class="text-dx-muted text-[20px] shrink-0 transition-transform duration-300 group-data-open:rotate-180" />
                        </summary>

                        <div data-accordion-content class="px-6 pb-5 pt-1 border-t border-dx-border/70">
                            {{-- متن قالب‌دار (پررنگ/رنگ)؛ در Faq::toPublicArray با RichText::sanitize امن شده است --}}
                            <div class="text-xs md:text-sm text-dx-muted leading-relaxed pt-3 [&_strong]:font-extrabold [&_strong]:text-dx-ink">{!! $faq['answer'] !!}</div>

                            @if (count($faq['files']))
                                <div class="mt-4 flex flex-col gap-2.5">
                                    @foreach ($faq['files'] as $file)
                                        <div class="p-3.5 rounded-xl bg-orange-50/70 border border-orange-200 flex flex-wrap items-center justify-between gap-3">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <div class="w-9 h-9 rounded-lg bg-dx-surface border border-orange-200 text-dx-orange flex items-center justify-center shrink-0">
                                                    <x-icon name="description" class="text-[19px]" />
                                                </div>
                                                <div class="flex flex-col gap-0.5 min-w-0">
                                                    <span class="text-xs md:text-sm font-extrabold text-dx-ink">{{ $file['title'] }}</span>
                                                    <div class="flex flex-wrap items-center gap-2 text-[11px] text-dx-muted">
                                                        <span class="font-mono text-dx-ink/80" dir="ltr">{{ $file['name'] }}</span>
                                                        <span>·</span>
                                                        <span class="font-semibold text-dx-muted tabular-nums">حجم: {{ $file['size'] }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            @if ($file['url'])
                                                <a href="{{ $file['url'] }}" download="{{ $file['name'] }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold transition-colors shrink-0">
                                                    <x-icon name="cloud_download" class="text-[16px]" />
                                                    <span>دانلود فایل</span>
                                                </a>
                                            @else
                                                <button type="button" data-toast="این فایل هنوز بارگذاری نشده است؛ لطفاً با پشتیبانی تماس بگیرید." class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold transition-colors shrink-0 cursor-pointer">
                                                    <x-icon name="cloud_download" class="text-[16px]" />
                                                    <span>دانلود فایل</span>
                                                </button>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </details>
                @endforeach
            </div>

            @if (! count($faqs))
                <div class="bg-dx-surface border border-dx-border rounded-2xl p-10 text-center text-sm text-dx-muted font-semibold">هنوز سوالی ثبت نشده است.</div>
            @endif

            <div data-filter-empty hidden class="bg-dx-surface border border-dx-border rounded-2xl p-10 text-center text-sm text-dx-muted font-semibold">سوالی با این عبارت یا دسته‌بندی یافت نشد.</div>
        </div>
    </section>

    @include('partials.contact-band')

@endsection
