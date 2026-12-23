@extends('layouts.panel')

@section('title', 'ابزار مورد نیاز — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'ابزار مورد نیاز')
@section('panel_subtitle', 'دانلود ابزارهای پشتیبانی از راه دور، پیش‌نیازهای سیستمی و درایورهای سخت‌افزاری')

@section('panel_actions')
    <a href="{{ route('panel.tickets.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold shadow-xs transition-colors">
        <x-icon name="add" class="text-[18px]" />
        <span>درخواست نصب توسط کارشناس</span>
    </a>
@endsection

@section('content')

    @php
        $tones = [
            'orange' => ['wrap' => 'bg-orange-50 border-orange-200', 'icon' => 'text-dx-orange', 'badge' => 'bg-orange-50 border-orange-200 text-dx-orange font-bold'],
            'blue' => ['wrap' => 'bg-blue-50 border-blue-200', 'icon' => 'text-dx-blue', 'badge' => 'bg-blue-50 border-blue-200 text-dx-blue font-bold'],
            'emerald' => ['wrap' => 'bg-emerald-50 border-emerald-200', 'icon' => 'text-emerald-700', 'badge' => 'bg-emerald-50 border-emerald-200 text-emerald-700 font-bold'],
            'slate' => ['wrap' => 'bg-slate-100 border-slate-200', 'icon' => 'text-dx-navy', 'badge' => 'bg-dx-surface-alt border-dx-border text-dx-muted font-semibold'],
        ];
        $downloadClass = 'w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold transition-colors cursor-pointer';
    @endphp

    <section data-filter-scope class="flex flex-col gap-6">
        <div class="bg-dx-surface border border-dx-border rounded-2xl p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="relative flex-1 max-w-md">
                <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input data-filter-search type="search" autocomplete="off" aria-label="جستجو در ابزارها" placeholder="جستجو در ابزارها..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
            </div>

            <div role="group" aria-label="دسته‌بندی ابزارها" class="flex flex-wrap items-center gap-1.5">
                @foreach ($filters as $filter)
                    <button type="button" data-filter-btn data-filter-value="{{ $filter['value'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="px-3 py-1.5 rounded-xl border text-xs transition-colors cursor-pointer aria-pressed:bg-dx-orange aria-pressed:border-dx-orange aria-pressed:text-white aria-pressed:font-bold aria-[pressed=false]:bg-dx-surface-alt aria-[pressed=false]:border-dx-border aria-[pressed=false]:text-dx-muted aria-[pressed=false]:hover:text-dx-ink aria-[pressed=false]:font-semibold">{{ $filter['label'] }}</button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 items-stretch">
            @foreach ($tools as $tool)
                @php($tone = $tones[$tool['tone']] ?? $tones['slate'])
                <article data-filter-item data-filter-category="{{ $tool['category'] }}" data-search="{{ $tool['title'] }} {{ $tool['description'] }} {{ $tool['badge'] }} {{ $tool['version'] }}" class="bg-dx-surface rounded-2xl border border-dx-border p-5 shadow-xs hover:shadow-md hover:border-dx-orange/40 transition-all flex flex-col justify-between gap-5">
                    <div class="flex flex-col gap-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="w-11 h-11 rounded-xl {{ $tone['wrap'] }} border flex items-center justify-center shrink-0">
                                <x-icon :name="$tool['icon'] ?: 'build'" class="{{ $tone['icon'] }} text-[22px]" />
                            </div>
                            @if ($tool['badge'])
                                <span class="px-2.5 py-0.5 rounded-full border text-[11px] {{ $tone['badge'] }}">{{ $tool['badge'] }}</span>
                            @endif
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <h2 class="font-headline text-sm font-extrabold text-dx-ink">{{ $tool['title'] }}</h2>
                            <p class="text-xs text-dx-muted leading-relaxed">{{ $tool['description'] }}</p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 pt-4 border-t border-dx-border">
                        <div class="flex items-center justify-between text-[11px] text-dx-muted tabular-nums">
                            <span>{{ $tool['version'] }}</span>
                            <span>{{ $tool['size'] }}</span>
                        </div>
                        @if ($tool['url'])
                            <a href="{{ $tool['url'] }}" @if ($tool['file_name']) download="{{ $tool['file_name'] }}" @else target="_blank" rel="noopener" @endif class="{{ $downloadClass }}">
                                <x-icon name="cloud_download" class="text-[17px]" />
                                <span>{{ $tool['btn_label'] }}</span>
                            </a>
                        @else
                            <button type="button" data-toast="فایل این ابزار هنوز بارگذاری نشده است؛ لطفاً با پشتیبانی تماس بگیرید." class="{{ $downloadClass }}">
                                <x-icon name="cloud_download" class="text-[17px]" />
                                <span>{{ $tool['btn_label'] }}</span>
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        @if (! count($tools))
            <div class="bg-dx-surface border border-dx-border rounded-2xl p-10 text-center text-sm text-dx-muted font-semibold">هنوز ابزاری برای پنل کاربری منتشر نشده است.</div>
        @endif

        <div data-filter-empty hidden class="bg-dx-surface border border-dx-border rounded-2xl p-10 text-center text-sm text-dx-muted font-semibold">ابزاری با این عبارت یا دسته‌بندی یافت نشد.</div>
    </section>

@endsection
