{{--
    سرصفحه‌ی مشترک صفحه‌های عمومی.
    پارامترها: $badge, $title, $text, $dot (کلاس رنگ نقطه، اختیاری),
    $search (متن placeholder جستجو، اختیاری), $filters (آرایه‌ی ['value','label']، اختیاری)
--}}
<section class="relative overflow-hidden dx-hero-bg text-white pt-12 pb-16">
    <div class="max-w-[1200px] mx-auto px-6 flex flex-col items-center text-center gap-5">
        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-semibold text-slate-200">
            <span class="w-2 h-2 rounded-full {{ $dot ?? 'bg-dx-orange-bright' }}"></span>
            <span>{{ $badge }}</span>
        </div>

        <h1 class="font-display text-3xl md:text-4xl font-extrabold tracking-tight text-white leading-tight text-balance">{{ $title }}</h1>

        <p class="text-sm md:text-base text-slate-200 max-w-2xl text-pretty leading-relaxed">{{ $text }}</p>

        @if (! empty($search) || ! empty($filters))
            <div class="w-full max-w-4xl pt-3 flex flex-col gap-4 items-center">
                @if (! empty($search))
                    <div class="relative w-full max-w-md">
                        <x-icon name="search" class="text-slate-400 text-[19px] absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input data-filter-search type="search" autocomplete="off" aria-label="{{ $search }}" placeholder="{{ $search }}" class="w-full pr-10 pl-4 py-2.5 rounded-xl bg-white/10 border border-white/20 text-sm text-white placeholder-slate-400 focus:border-dx-orange-bright focus:ring-dx-orange-bright">
                    </div>
                @endif

                @if (! empty($filters))
                    <div role="group" aria-label="دسته‌بندی" class="flex flex-wrap items-center justify-center gap-2">
                        @foreach ($filters as $filter)
                            <button type="button" data-filter-btn data-filter-value="{{ $filter['value'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="px-3.5 py-1.5 rounded-full border text-xs transition-colors cursor-pointer aria-pressed:bg-dx-orange aria-pressed:border-dx-orange aria-pressed:text-white aria-pressed:font-bold aria-pressed:shadow-xs aria-[pressed=false]:bg-white/10 aria-[pressed=false]:hover:bg-white/15 aria-[pressed=false]:border-white/15 aria-[pressed=false]:text-slate-200 aria-[pressed=false]:font-semibold">{{ $filter['label'] }}</button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</section>
