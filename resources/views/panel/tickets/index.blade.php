@extends('layouts.panel')

@section('title', 'تیکت‌های پشتیبانی — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'تیکت‌های پشتیبانی')
@section('panel_subtitle', 'فهرست درخواست‌های شما و پیگیری پاسخ کارشناسان بردیا سیستم')

@section('content')
    @php
        use App\Support\Fa;

        $statusClass = [
            'waiting' => 'bg-amber-50 border-amber-200 text-amber-800',
            'review' => 'bg-blue-50 border-blue-200 text-dx-blue',
            'answered' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
            'closed' => 'bg-slate-100 border-slate-200 text-dx-muted',
        ];

        $statusFilters = [
            'all' => 'همه تیکت‌ها ('.Fa::digits($tickets->count()).')',
            'answered' => 'پاسخ کارشناس ('.Fa::digits($counts['answered'] ?? 0).')',
            'waiting' => 'منتظر پاسخ ('.Fa::digits($counts['waiting'] ?? 0).')',
            'review' => 'در حال بررسی ('.Fa::digits($counts['review'] ?? 0).')',
            'closed' => 'بسته‌شده ('.Fa::digits($counts['closed'] ?? 0).')',
        ];

        $summaryCards = [
            ['label' => 'کل تیکت‌ها', 'value' => $tickets->count(), 'icon' => 'confirmation_number', 'tone' => 'text-dx-orange bg-orange-50'],
            ['label' => 'منتظر پاسخ', 'value' => $counts['waiting'] ?? 0, 'icon' => 'schedule', 'tone' => 'text-amber-700 bg-amber-50'],
            ['label' => 'در حال بررسی', 'value' => $counts['review'] ?? 0, 'icon' => 'search', 'tone' => 'text-dx-blue bg-blue-50'],
            ['label' => 'پاسخ کارشناس', 'value' => $counts['answered'] ?? 0, 'icon' => 'support_agent', 'tone' => 'text-emerald-700 bg-emerald-50'],
        ];
    @endphp

    <div class="flex flex-col gap-5">
        <section aria-label="خلاصه تیکت‌ها" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            @foreach ($summaryCards as $card)
                <div class="bg-dx-surface border border-dx-border rounded-2xl p-4 flex items-center gap-3 shadow-xs">
                    <span class="w-11 h-11 rounded-xl {{ $card['tone'] }} flex items-center justify-center shrink-0">
                        <x-icon :name="$card['icon']" class="text-[23px]" />
                    </span>
                    <div class="min-w-0 flex flex-col gap-1">
                        <span class="text-[11px] font-semibold text-dx-muted">{{ $card['label'] }}</span>
                        <strong class="text-xl font-extrabold text-dx-ink tabular-nums">{{ Fa::digits($card['value']) }}</strong>
                    </div>
                </div>
            @endforeach
        </section>

        <div data-filter-scope class="flex flex-col gap-4">
            <section class="bg-dx-surface border border-dx-border rounded-2xl p-4 flex flex-col gap-4 shadow-xs">
                <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                    <div class="flex items-center gap-2 overflow-x-auto pb-1">
                        @foreach ($statusFilters as $value => $label)
                            <button type="button" data-filter-btn data-filter-value="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="shrink-0 px-3.5 py-2 rounded-xl text-xs transition-colors aria-pressed:bg-dx-navy aria-pressed:text-white aria-pressed:font-bold aria-[pressed=false]:bg-dx-surface-alt aria-[pressed=false]:border aria-[pressed=false]:border-dx-border aria-[pressed=false]:text-dx-muted aria-[pressed=false]:font-semibold aria-[pressed=false]:hover:text-dx-ink">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
                        <label class="relative block sm:w-64">
                            <x-icon name="search" class="absolute right-3 top-1/2 -translate-y-1/2 text-dx-muted text-[18px] pointer-events-none" />
                            <input type="search" data-filter-search autocomplete="off" aria-label="جستجو در تیکت‌ها" placeholder="جستجو با شماره یا موضوع تیکت..." class="w-full pr-9 pl-3 py-2.5 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                        </label>

                        @if ($products->count() > 1)
                            <select data-filter-group aria-label="فیلتر بر اساس نرم‌افزار" class="sm:w-48 rounded-xl border border-dx-border bg-dx-surface-alt py-2.5 pr-3 pl-9 bg-[position:left_0.6rem_center] text-xs font-semibold text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                                <option value="all">همه نرم‌افزارها</option>
                                @foreach ($products as $product)
                                    <option value="p{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                </div>
            </section>

            <section class="bg-dx-surface rounded-2xl border border-dx-border overflow-hidden shadow-xs">
                <div class="p-4 sm:p-5 border-b border-dx-border flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-dx-surface-alt border border-dx-border flex items-center justify-center text-dx-muted">
                            <x-icon name="receipt_long" class="text-[21px]" />
                        </span>
                        <div class="flex flex-col gap-0.5">
                            <h2 class="font-headline text-sm md:text-base font-extrabold text-dx-ink">فهرست تیکت‌های پشتیبانی</h2>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="hidden sm:inline text-[11px] text-dx-muted">برای ورود به صفحه گفتگو روی هر تیکت کلیک کنید</span>
                        <span data-filter-count data-unit="تیکت" class="px-2.5 py-1 rounded-lg bg-dx-surface-alt border border-dx-border text-[11px] font-bold text-dx-ink whitespace-nowrap">{{ Fa::digits($tickets->count()) }} تیکت</span>
                        <a href="{{ route('panel.tickets.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold shadow-xs transition-colors whitespace-nowrap">
                            <x-icon name="add" class="text-[17px]" />
                            <span>ثبت تیکت جدید</span>
                        </a>
                    </div>
                </div>

                <div class="hidden md:grid grid-cols-12 gap-4 px-5 py-3 bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                    <span class="col-span-2">شماره</span>
                    <span class="col-span-5">موضوع و آخرین پیام</span>
                    <span class="col-span-2">نرم‌افزار</span>
                    <span class="col-span-2">وضعیت و تاریخ</span>
                    <span class="col-span-1 text-center"> </span>
                </div>

                <div class="divide-y divide-dx-border">
                    @foreach ($tickets as $ticket)
                        @php
                            $lastMessage = $ticket->latestMessage;
                            $preview = $lastMessage?->body
                                ? \Illuminate\Support\Str::limit($lastMessage->body, 105)
                                : 'هنوز پیامی برای این تیکت ثبت نشده است.';
                            $searchText = trim($ticket->number.' '.$ticket->subject.' '.($ticket->product?->name ?? '').' '.$preview);
                            $lastActivityAt = $ticket->last_message_at ?? $ticket->created_at;
                        @endphp

                        <a href="{{ route('panel.tickets.show', $ticket) }}"
                           data-filter-item
                           data-filter-category="{{ $ticket->status }}"
                           data-filter-group="{{ $ticket->product_id ? 'p'.$ticket->product_id : 'none' }}"
                           data-search="{{ $searchText }}"
                           class="grid grid-cols-1 md:grid-cols-12 gap-3 md:gap-4 items-center px-4 sm:px-5 py-4 hover:bg-orange-50/40 transition-colors group">
                            <div class="md:col-span-2 flex md:flex-col items-center md:items-start justify-between md:justify-center gap-1">
                                <span class="text-[11px] font-bold text-dx-muted tabular-nums">تیکت {{ $ticket->number }}</span>
                                @if ($ticket->priority === 'urgent')
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-red-700">
                                        <x-icon name="report_problem" class="text-[14px]" />
                                        فوری
                                    </span>
                                @endif
                            </div>

                            <div class="md:col-span-5 min-w-0 flex flex-col gap-1.5">
                                <span class="text-xs sm:text-sm font-bold text-dx-ink leading-relaxed group-hover:text-dx-orange transition-colors">{{ $ticket->subject }}</span>
                                <span class="text-[11px] text-dx-muted leading-6 line-clamp-2">
                                    @if ($lastMessage)
                                        <strong class="font-bold">{{ $lastMessage->is_staff ? 'پشتیبانی:' : 'شما:' }}</strong>
                                        {{ $preview }}
                                    @else
                                        {{ $preview }}
                                    @endif
                                </span>
                            </div>

                            <div class="md:col-span-2 flex items-center gap-2 min-w-0">
                                @if ($ticket->product)
                                    <x-product-icon :product="$ticket->product" size="w-8 h-8" />
                                    <span class="text-[11px] font-semibold text-dx-ink truncate">{{ $ticket->product->name }}</span>
                                @else
                                    <span class="w-8 h-8 rounded-lg bg-dx-surface-alt border border-dx-border flex items-center justify-center shrink-0">
                                        <x-icon name="support_agent" class="text-dx-muted text-[17px]" />
                                    </span>
                                    <span class="text-[11px] font-semibold text-dx-muted">پشتیبانی عمومی</span>
                                @endif
                            </div>

                            <div class="md:col-span-2 flex md:flex-col items-center md:items-start justify-between md:justify-center gap-1.5">
                                <span class="px-2.5 py-1 rounded-full border text-[10px] font-bold {{ $statusClass[$ticket->status] ?? $statusClass['closed'] }}">{{ $ticket->status_label }}</span>
                                <span dir="ltr" class="text-[10px] text-dx-muted tabular-nums whitespace-nowrap">{{ Fa::jalali($lastActivityAt) }} - {{ Fa::digits($lastActivityAt->format('H:i')) }}</span>
                            </div>

                            <div class="md:col-span-1 flex items-center justify-end text-dx-muted group-hover:text-dx-orange transition-colors">
                                <x-icon name="chevron_left" class="text-[20px]" />
                            </div>
                        </a>
                    @endforeach

                    @if (! $tickets->count())
                        <div class="p-10 sm:p-14 flex flex-col items-center text-center gap-3">
                            <span class="w-14 h-14 rounded-2xl bg-dx-surface-alt border border-dx-border text-dx-muted flex items-center justify-center">
                                <x-icon name="support_agent" class="text-[28px]" />
                            </span>
                            <h3 class="text-sm font-bold text-dx-ink">هنوز تیکتی ثبت نکرده‌اید</h3>
                            <p class="text-xs text-dx-muted leading-7 max-w-md">برای دریافت پشتیبانی یا طرح سؤال درباره نرم‌افزارهای خود، اولین تیکت را ثبت کنید.</p>
                            <a href="{{ route('panel.tickets.create') }}" class="mt-1 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold transition-colors">
                                <x-icon name="add" class="text-[18px]" />
                                <span>ثبت اولین تیکت</span>
                            </a>
                        </div>
                    @endif

                    <p data-filter-empty hidden class="p-8 text-center text-xs text-dx-muted">تیکتی با این مشخصات یافت نشد.</p>
                </div>
            </section>
        </div>
    </div>
@endsection
