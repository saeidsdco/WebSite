@extends('layouts.site')

@section('title', 'آموزش‌های سیگما پلاس — بردیا سیستم | سیگما پلاس')
@section('description', 'آموزش‌های ویدیویی گام‌به‌گام و مقالات کاربردی برای تسلط سریع بر بخش‌های حسابداری، انبارداری، فروش و خزانه‌داری سیگما پلاس.')

@section('content')

    @include('partials.page-hero', [
        'badge' => 'ویدیوهای آموزشی و راهنمای کار با سیگما پلاس',
        'title' => 'آموزش‌های نرم‌افزار سیگما پلاس',
        'text' => 'آموزش‌های ویدیویی گام‌به‌گام و مقالات کاربردی برای تسلط سریع بر بخش‌های حسابداری، انبارداری، فروش و خزانه‌داری سیگما پلاس.',
        'search' => 'جستجو در آموزش‌های سیگما پلاس...',
        'filters' => $filters,
    ])

    <section class="py-12">
        <div class="max-w-[1200px] mx-auto px-6 flex flex-col gap-8">

            {{-- نمایش درون‌صفحه‌ای آموزش انتخاب‌شده (برای هر آموزش یک پنل) --}}
            @foreach ($tutorials as $item)
                <div id="tutorial-viewer-{{ $item['id'] }}" data-tutorial-viewer hidden class="bg-dx-surface rounded-2xl border-2 border-dx-orange p-6 shadow-md flex flex-col gap-4 scroll-mt-24">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-dx-border pb-4">
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center gap-2">
                                @if ($item['kind'] === 'video')
                                    <span class="px-2.5 py-0.5 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-[11px] font-bold">آموزش تصویری{{ $item['duration'] ? ' · '.$item['duration'] : '' }}</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-dx-blue text-[11px] font-bold">مقاله متنی{{ $item['duration'] ? ' · '.$item['duration'] : '' }}</span>
                                @endif
                                @if ($item['product'])
                                    <span class="px-2.5 py-0.5 rounded-full bg-dx-surface-alt border border-dx-border text-[11px] font-semibold text-dx-muted">{{ $item['product'] }}</span>
                                @endif
                            </div>
                            <h2 class="font-title text-base font-extrabold text-dx-ink mt-1">{{ $item['title'] }}</h2>
                        </div>
                        <button type="button" data-close-tutorial class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-dx-border hover:border-dx-ink text-xs font-bold text-dx-ink cursor-pointer">
                            <x-icon name="close" class="text-[16px]" />
                            <span>بستن</span>
                        </button>
                    </div>

                    <div class="text-xs md:text-sm text-dx-ink leading-relaxed">
                        @if ($item['kind'] === 'video')
                            @if ($item['is_file'] && $item['url'])
                                <a href="{{ $item['url'] }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold">
                                    <x-icon name="download" class="text-[17px]" />
                                    <span>دانلود فایل ویدیو</span>
                                </a>
                            @elseif ($item['embed_url'])
                                <div class="aspect-video w-full overflow-hidden rounded-xl bg-black">
                                    <iframe src="{{ $item['embed_url'] }}" title="{{ $item['title'] }}" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" class="w-full h-full border-0"></iframe>
                                </div>
                            @elseif ($item['url'])
                                <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-dx-orange hover:underline">مشاهده منبع ویدیو</a>
                            @else
                                <span class="text-xs text-slate-300">ویدیویی برای این آموزش ثبت نشده است.</span>
                            @endif
                            <p class="text-xs text-slate-400 max-w-xl">{{ $item['content'] }}</p>
                        @else
                            <div class="dx-rich-content rounded-xl bg-dx-surface-alt border border-dx-border p-5 text-xs md:text-sm text-dx-ink leading-relaxed">{!! $item['content_html'] !!}</div>
                        @endif
                    </div>
                </div>
            @endforeach

            @php($videoBg = ['bg-dx-obsidian', 'bg-dx-slate', 'bg-dx-navy'])
            @php($videoIndex = 0)

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch">
                @foreach ($tutorials as $item)
                    @if ($item['kind'] === 'video')
                        <article data-reveal data-filter-item data-filter-category="{{ implode(' ', $item['tag_ids']) }}" data-search="{{ $item['title'] }} {{ $item['content'] }}" class="bg-dx-surface rounded-2xl border border-dx-border overflow-hidden shadow-xs hover:shadow-md hover:border-dx-orange/40 transition-all flex flex-col justify-between">
                            <div class="flex flex-col">
                                <div class="h-40 {{ $videoBg[$videoIndex % 3] }} relative flex items-center justify-center p-4">
                                    <div class="w-12 h-12 rounded-full bg-dx-orange text-white flex items-center justify-center shadow-lg">
                                        <x-icon name="play_arrow" class="text-[26px]" />
                                    </div>
                                    <span class="absolute top-3 right-3 px-2.5 py-0.5 rounded-full bg-dx-orange text-white text-[11px] font-bold inline-flex items-center gap-1">
                                        <x-icon name="videocam" class="text-[14px]" />
                                        <span>آموزش تصویری</span>
                                    </span>
                                    @if ($item['duration'])
                                        <span class="absolute bottom-3 left-3 px-2 py-0.5 rounded-md bg-black/70 text-white text-[11px] font-semibold tabular-nums">{{ $item['duration'] }}</span>
                                    @endif
                                </div>
                                <div class="p-5 flex flex-col gap-2">
                                    <h2 class="font-title text-sm font-extrabold text-dx-ink leading-relaxed text-balance">{{ $item['title'] }}</h2>
                                    <p class="text-xs text-dx-muted leading-relaxed">{{ $item['content'] }}</p>
                                </div>
                            </div>
                            <div class="px-5 pb-5 pt-3 border-t border-dx-border">
                                <button type="button" data-open-tutorial="tutorial-viewer-{{ $item['id'] }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold transition-colors cursor-pointer">
                                    <x-icon name="play_circle" class="text-[17px]" />
                                    <span>مشاهده ویدیو</span>
                                </button>
                            </div>
                        </article>
                        @php($videoIndex++)
                    @else
                        <article data-reveal data-filter-item data-filter-category="{{ implode(' ', $item['tag_ids']) }}" data-search="{{ $item['title'] }} {{ $item['content'] }}" class="bg-dx-surface rounded-2xl border border-dx-border p-6 shadow-xs hover:shadow-md hover:border-dx-blue/40 transition-all flex flex-col justify-between gap-5">
                            <div class="flex flex-col gap-3.5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="w-11 h-11 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center shrink-0">
                                        <x-icon name="article" class="text-dx-blue text-[22px]" />
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-dx-blue text-[11px] font-bold">مقاله متنی</span>
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    @if ($item['duration'])
                                        <span class="text-[11px] font-semibold text-dx-muted">زمان مطالعه: {{ $item['duration'] }}</span>
                                    @endif
                                    <h2 class="font-title text-sm font-extrabold text-dx-ink leading-relaxed">{{ $item['title'] }}</h2>
                                    <p class="text-xs text-dx-muted leading-relaxed">{{ $item['content'] }}</p>
                                </div>
                            </div>
                            <div class="pt-3 border-t border-dx-border">
                                <button type="button" data-open-tutorial="tutorial-viewer-{{ $item['id'] }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-dx-border hover:border-dx-blue text-dx-ink text-xs font-bold transition-colors cursor-pointer">
                                    <x-icon name="menu_book" class="text-dx-blue text-[17px]" />
                                    <span>مطالعه مقاله</span>
                                </button>
                            </div>
                        </article>
                    @endif
                @endforeach
            </div>

            @if (! count($tutorials))
                <div class="bg-dx-surface border border-dx-border rounded-2xl p-10 text-center text-sm text-dx-muted font-semibold">هنوز آموزشی منتشر نشده است.</div>
            @endif

            <div data-filter-empty hidden class="bg-dx-surface border border-dx-border rounded-2xl p-10 text-center text-sm text-dx-muted font-semibold">آموزشی با این عبارت یا دسته‌بندی یافت نشد.</div>
        </div>
    </section>

    @include('partials.contact-band')

@endsection
