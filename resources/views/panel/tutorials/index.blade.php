@extends('layouts.panel')

@section('title', 'آموزش‌ها — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'آموزش‌ها')
@section('panel_subtitle', 'ویدیوهای آموزشی گام‌به‌گام و مقالات راهنمای نرم‌افزارهای شما')

@section('content')

    <section data-filter-scope class="flex flex-col gap-6">
        <div class="bg-dx-surface border border-dx-border rounded-2xl p-4 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
                <div class="relative flex-1 max-w-md">
                    <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-filter-search type="search" autocomplete="off" aria-label="جستجو در عنوان یا موضوع" placeholder="جستجو در عنوان یا موضوع..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                </div>

                @if ($products->count() > 1)
                    <select data-filter-group aria-label="فیلتر بر اساس نرم‌افزار" class="rounded-xl border border-dx-border bg-dx-surface-alt py-2 pr-3 pl-9 bg-[position:left_0.6rem_center] text-xs font-semibold text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                        <option value="all">همه نرم‌افزارها</option>
                        @foreach ($products as $product)
                            <option value="p{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div role="group" aria-label="گروه آموزش" class="flex flex-wrap items-center gap-1.5">
                @foreach ($filters as $filter)
                    <button type="button" data-filter-btn data-filter-value="{{ $filter['value'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="px-3 py-1.5 rounded-xl border text-xs transition-colors cursor-pointer aria-pressed:bg-dx-orange aria-pressed:border-dx-orange aria-pressed:text-white aria-pressed:font-bold aria-[pressed=false]:bg-dx-surface-alt aria-[pressed=false]:border-dx-border aria-[pressed=false]:text-dx-muted aria-[pressed=false]:hover:text-dx-ink aria-[pressed=false]:font-semibold">{{ $filter['label'] }}</button>
                @endforeach
            </div>
        </div>

        {{-- نمایش درون‌صفحه‌ای آموزش انتخاب‌شده --}}
        @foreach ($tutorials as $item)
            <div id="portal-tutorial-{{ $item['id'] }}" data-tutorial-viewer hidden class="bg-dx-surface rounded-2xl border-2 border-dx-orange p-6 shadow-md flex flex-col gap-4 scroll-mt-24">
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
                        <h2 class="font-headline text-base font-extrabold text-dx-ink mt-1">{{ $item['title'] }}</h2>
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
                        @if ($item['content'])
                            <p class="text-xs text-slate-400 max-w-xl">{{ $item['content'] }}</p>
                        @endif
                    @else
                        <div class="dx-rich-content rounded-xl bg-dx-surface-alt border border-dx-border p-5 text-xs md:text-sm text-dx-ink leading-relaxed">{!! $item['content_html'] !!}</div>
                    @endif
                </div>
            </div>
        @endforeach

        @php($videoBg = ['bg-dx-obsidian', 'bg-dx-slate', 'bg-dx-navy'])
        @php($videoIndex = 0)

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 items-stretch">
            @foreach ($tutorials as $item)
                @php($groupKey = $item['product_id'] ? 'p'.$item['product_id'] : 'all')
                @if ($item['kind'] === 'video')
                    <article data-filter-item data-filter-category="{{ implode(' ', $item['tag_ids']) }}" data-filter-group="{{ $groupKey }}" data-search="{{ $item['title'] }} {{ $item['content'] }} {{ $item['product'] }}" class="bg-dx-surface rounded-2xl border border-dx-border overflow-hidden shadow-xs hover:shadow-md hover:border-dx-orange/40 transition-all flex flex-col justify-between">
                        <div class="flex flex-col">
                            <div class="h-36 {{ $videoBg[$videoIndex % 3] }} relative flex items-center justify-center p-4">
                                <div class="w-11 h-11 rounded-full bg-dx-orange text-white flex items-center justify-center shadow-lg">
                                    <x-icon name="play_arrow" class="text-[24px]" />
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
                                @if ($item['product'])
                                    <span class="text-[11px] font-semibold text-dx-muted">{{ $item['product'] }}</span>
                                @endif
                                <h2 class="font-headline text-sm font-extrabold text-dx-ink leading-relaxed">{{ $item['title'] }}</h2>
                                <p class="text-xs text-dx-muted leading-relaxed">{{ $item['content'] }}</p>
                            </div>
                        </div>
                        <div class="px-5 pb-5 pt-3 border-t border-dx-border">
                            <button type="button" data-open-tutorial="portal-tutorial-{{ $item['id'] }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold transition-colors cursor-pointer">
                                <x-icon name="play_circle" class="text-[17px]" />
                                <span>مشاهده ویدیو</span>
                            </button>
                        </div>
                    </article>
                    @php($videoIndex++)
                @else
                    <article data-filter-item data-filter-category="{{ implode(' ', $item['tag_ids']) }}" data-filter-group="{{ $groupKey }}" data-search="{{ $item['title'] }} {{ $item['content'] }} {{ $item['product'] }}" class="bg-dx-surface rounded-2xl border border-dx-border p-5 shadow-xs hover:shadow-md hover:border-dx-blue/40 transition-all flex flex-col justify-between gap-5">
                        <div class="flex flex-col gap-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="w-11 h-11 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center shrink-0">
                                    <x-icon name="article" class="text-dx-blue text-[22px]" />
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-dx-blue text-[11px] font-bold">مقاله متنی</span>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-dx-muted">
                                    @if ($item['product'])
                                        <span>{{ $item['product'] }}</span>
                                    @endif
                                    @if ($item['duration'])
                                        <span>زمان مطالعه: {{ $item['duration'] }}</span>
                                    @endif
                                </div>
                                <h2 class="font-headline text-sm font-extrabold text-dx-ink leading-relaxed">{{ $item['title'] }}</h2>
                                <p class="text-xs text-dx-muted leading-relaxed">{{ $item['content'] }}</p>
                            </div>
                        </div>
                        <div class="pt-3 border-t border-dx-border">
                            <button type="button" data-open-tutorial="portal-tutorial-{{ $item['id'] }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-dx-border hover:border-dx-blue text-dx-ink text-xs font-bold transition-colors cursor-pointer">
                                <x-icon name="menu_book" class="text-dx-blue text-[17px]" />
                                <span>مطالعه مقاله</span>
                            </button>
                        </div>
                    </article>
                @endif
            @endforeach
        </div>

        @if (! count($tutorials))
            <div class="bg-dx-surface border border-dx-border rounded-2xl p-10 text-center text-sm text-dx-muted font-semibold">هنوز آموزشی برای نرم‌افزارهای شما منتشر نشده است.</div>
        @endif

        <div data-filter-empty hidden class="bg-dx-surface border border-dx-border rounded-2xl p-10 text-center text-sm text-dx-muted font-semibold">آموزشی با این عبارت یا فیلتر یافت نشد.</div>
    </section>

@endsection
