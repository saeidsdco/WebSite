@extends('layouts.panel')

@section('title', 'پاسخگویی به تیکت‌ها — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'پاسخگویی به تیکت‌ها')
@section('panel_subtitle', 'صف تیکت‌های دریافتی مشتریان و پیگیری درخواست‌های پشتیبانی')

@section('content')
    @php
        use App\Support\Fa;

        $fa = fn ($value) => Fa::digits($value);
        $statusClass = [
            'waiting' => 'bg-amber-50 border-amber-200 text-amber-800',
            'review' => 'bg-blue-50 border-blue-200 text-dx-blue',
            'answered' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
            'closed' => 'bg-slate-100 border-slate-200 text-dx-muted',
        ];
        $filters = [
            'all' => 'همه',
            'waiting' => 'منتظر پاسخ',
            'review' => 'در حال بررسی',
            'answered' => 'پاسخ‌داده‌شده',
            'closed' => 'بسته‌شده',
        ];
        $cards = [
            ['label' => 'کل تیکت‌های صف', 'value' => $tickets->count(), 'icon' => 'inbox', 'tone' => 'bg-dx-surface-alt text-dx-ink', 'hint' => 'تیکت ثبت‌شده'],
            ['label' => 'منتظر پاسخ کارشناس', 'value' => $counts['waiting'] ?? 0, 'icon' => 'mark_chat_unread', 'tone' => 'bg-amber-50 text-amber-700', 'hint' => 'نیازمند رسیدگی'],
            ['label' => 'در حال بررسی فنی', 'value' => $counts['review'] ?? 0, 'icon' => 'engineering', 'tone' => 'bg-blue-50 text-dx-blue', 'hint' => 'در صف بررسی'],
            ['label' => 'پاسخ‌داده‌شده', 'value' => $counts['answered'] ?? 0, 'icon' => 'task_alt', 'tone' => 'bg-emerald-50 text-emerald-700', 'hint' => 'پاسخ ارسال شده'],
        ];
    @endphp

    <div class="flex flex-col gap-6">
        <section aria-label="خلاصه تیکت‌ها" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">
            @foreach ($cards as $card)
                <div class="bg-dx-surface rounded-2xl border border-dx-border p-4 flex items-center justify-between gap-3 shadow-xs">
                    <div class="min-w-0 flex flex-col gap-1.5">
                        <span class="text-[11px] font-semibold text-dx-muted">{{ $card['label'] }}</span>
                        <strong class="text-xl font-extrabold text-dx-ink tabular-nums">{{ $fa($card['value']) }}</strong>
                        <span class="text-[10px] text-dx-muted">{{ $card['hint'] }}</span>
                    </div>
                    <span class="w-11 h-11 rounded-xl {{ $card['tone'] }} flex items-center justify-center shrink-0">
                        <x-icon :name="$card['icon']" class="text-[23px]" />
                    </span>
                </div>
            @endforeach
        </section>

        <div data-filter-scope class="flex flex-col gap-4">
            <section class="bg-dx-surface rounded-2xl border border-dx-border p-4 flex flex-wrap items-center justify-between gap-3 shadow-xs">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                    @foreach ($filters as $value => $label)
                        <button type="button" data-filter-btn data-filter-value="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            class="shrink-0 px-3 py-2 rounded-xl text-[11px] transition-colors aria-pressed:bg-dx-navy aria-pressed:text-white aria-pressed:font-bold aria-[pressed=false]:bg-dx-surface-alt aria-[pressed=false]:border aria-[pressed=false]:border-dx-border aria-[pressed=false]:text-dx-muted aria-[pressed=false]:font-semibold">
                            {{ $label }} <span class="opacity-75">({{ $fa($value === 'all' ? $tickets->count() : ($counts[$value] ?? 0)) }})</span>
                        </button>
                    @endforeach
                </div>
                <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
                    <label class="relative block sm:w-64">
                        <x-icon name="search" class="absolute right-3 top-1/2 -translate-y-1/2 text-dx-muted text-[18px] pointer-events-none" />
                        <input type="search" data-filter-search autocomplete="off" aria-label="جستجو در تیکت‌ها" placeholder="شماره، موضوع یا نام مشتری..."
                            class="w-full pr-9 pl-3 py-2.5 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                    </label>
                    <span data-filter-count data-unit="تیکت" class="px-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-[11px] font-bold text-dx-ink whitespace-nowrap">{{ $fa($tickets->count()) }} تیکت</span>
                </div>
            </section>

            <section class="bg-dx-surface rounded-2xl border border-dx-border overflow-hidden flex flex-col shadow-xs">
                <header class="p-4 sm:p-5 border-b border-dx-border flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-dx-surface-alt border border-dx-border flex items-center justify-center text-dx-muted">
                            <x-icon name="quickreply" class="text-[21px]" />
                        </span>
                        <div class="flex flex-col gap-0.5">
                            <h2 class="font-headline text-sm md:text-base font-extrabold text-dx-ink">صف تیکت‌های دریافتی مشتریان</h2>
                            <p class="text-[11px] text-dx-muted">برای بررسی و ارسال پاسخ روی هر تیکت کلیک کنید.</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] text-dx-muted">نمایش {{ $fa($tickets->count()) }} تیکت</span>
                        <a href="{{ route('admin.tickets.templates.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-[11px] font-bold text-emerald-800 transition-colors">
                            <x-icon name="quickreply" class="text-[16px]" />
                            <span>مدیریت متن‌های آماده</span>
                        </a>
                    </div>
                </header>

                <div class="hidden md:grid grid-cols-12 gap-4 px-5 py-3 bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                    <span class="col-span-1">شماره تیکت</span>
                    <span class="col-span-4">موضوع و خلاصه پیام</span>
                    <span class="col-span-2">مشتری و شرکت</span>
                    <span class="col-span-2">نرم‌افزار و وضعیت پشتیبانی</span>
                    <span class="col-span-2">وضعیت و تاریخ</span>
                    <span class="col-span-1" aria-hidden="true"></span>
                </div>

                <div class="divide-y divide-dx-border">
                    @foreach ($tickets as $ticket)
                        @php
                            $lastMessage = $ticket->latestMessage;
                            $preview = $lastMessage?->body
                                ? \Illuminate\Support\Str::limit($lastMessage->body, 105)
                                : 'هنوز پیامی برای این تیکت ثبت نشده است.';
                            $userProduct = $ticket->user?->userProducts?->firstWhere('product_id', $ticket->product_id);
                            $supportStatus = match (true) {
                                ! $ticket->product_id => ['label' => 'نرم‌افزار مشخص نیست', 'class' => 'bg-slate-100 border-slate-200 text-dx-muted'],
                                ! $userProduct => ['label' => 'اطلاعات پشتیبانی ثبت نشده', 'class' => 'bg-slate-100 border-slate-200 text-dx-muted'],
                                ! $userProduct->is_active => ['label' => 'نرم‌افزار غیرفعال', 'class' => 'bg-slate-100 border-slate-200 text-dx-muted'],
                                $userProduct->support_expires_at === null && $userProduct->is_demo => ['label' => 'نسخه آزمایشی', 'class' => 'bg-amber-50 border-amber-200 text-amber-800'],
                                $userProduct->support_expires_at === null => ['label' => 'پشتیبانی نامحدود', 'class' => 'bg-emerald-50 border-emerald-200 text-emerald-700'],
                                $userProduct->supportExpired() => ['label' => 'پشتیبانی تمام شده', 'class' => 'bg-red-50 border-red-200 text-red-700'],
                                default => ['label' => 'پشتیبانی فعال', 'class' => 'bg-emerald-50 border-emerald-200 text-emerald-700'],
                            };
                            $supportDate = $userProduct?->is_active && $userProduct->support_expires_at
                                ? (($userProduct->supportExpired() ? 'تاریخ انقضا: ' : 'اعتبار تا: ').Fa::jalali($userProduct->support_expires_at))
                                : null;
                            $searchText = trim($ticket->number.' '.$ticket->subject.' '.($ticket->user?->name ?? '').' '.($ticket->user?->company_name ?? '').' '.($ticket->product?->name ?? '').' '.$supportStatus['label'].' '.$preview);
                            $activity = $ticket->last_message_at ?? $ticket->created_at;
                        @endphp
                        <a href="{{ route('admin.tickets.show', $ticket) }}" data-filter-item data-filter-category="{{ $ticket->status }}"
                           data-search="{{ $searchText }}"
                           class="grid grid-cols-1 md:grid-cols-12 gap-3 md:gap-4 items-center px-4 sm:px-5 py-4 hover:bg-orange-50/40 transition-colors group">
                            <div class="md:col-span-1 flex md:flex-col items-center md:items-start justify-between gap-1">
                                <span class="text-[11px] font-bold text-dx-muted tabular-nums">تیکت {{ $ticket->number }}</span>
                                @if ($ticket->priority === 'urgent')
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-red-700"><x-icon name="report_problem" class="text-[14px]" /> فوری</span>
                                @endif
                            </div>
                            <div class="md:col-span-4 min-w-0 flex flex-col gap-1.5">
                                <span class="text-xs sm:text-sm font-bold text-dx-ink leading-relaxed group-hover:text-dx-orange">{{ $ticket->subject }}</span>
                                <span class="text-[11px] text-dx-muted leading-6 line-clamp-2">
                                    @if ($lastMessage)<strong>{{ $lastMessage->is_staff ? 'پاسخ کارشناس:' : 'پیام مشتری:' }}</strong> @endif{{ $preview }}
                                </span>
                            </div>
                            <div class="md:col-span-2 min-w-0 flex flex-col gap-1">
                                <span class="text-[11px] font-bold text-dx-ink truncate">{{ $ticket->user?->name ?: 'کاربر حذف‌شده' }}</span>
                                <span class="text-[10px] text-dx-muted truncate">{{ $ticket->user?->company_name ?: '—' }}</span>
                            </div>
                            <div class="md:col-span-2 min-w-0 flex flex-col items-start gap-1.5">
                                <div class="flex items-center gap-2 min-w-0">
                                    @if ($ticket->product)
                                        <x-product-icon :product="$ticket->product" size="w-8 h-8" />
                                        <span class="text-[11px] font-semibold text-dx-ink truncate">{{ $ticket->product->name }}</span>
                                    @else
                                        <span class="text-[11px] font-semibold text-dx-muted">پشتیبانی عمومی</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex px-2 py-1 rounded-full border text-[10px] font-bold whitespace-nowrap {{ $supportStatus['class'] }}">{{ $supportStatus['label'] }}</span>
                                    @if ($supportDate)
                                        <span class="text-[10px] text-dx-muted tabular-nums whitespace-nowrap">{{ $supportDate }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="md:col-span-2 flex md:flex-col items-start md:items-start justify-between gap-1.5">
                                <span class="px-2.5 py-1 rounded-full border text-[10px] font-bold {{ $statusClass[$ticket->status] ?? $statusClass['closed'] }}">{{ $ticket->status_label }}</span>
                                <span class="text-[10px] text-dx-muted tabular-nums whitespace-nowrap">{{ Fa::jalali($activity, true) }}</span>
                            </div>
                            <div class="md:col-span-1 flex items-center justify-end text-dx-muted group-hover:text-dx-orange transition-colors">
                                <x-icon name="chevron_left" class="text-[20px]" />
                            </div>
                        </a>
                    @endforeach

                    @if (! $tickets->count())
                        <div class="p-12 flex flex-col items-center text-center gap-3">
                            <span class="w-14 h-14 rounded-2xl bg-dx-surface-alt border border-dx-border flex items-center justify-center text-dx-muted"><x-icon name="support_agent" class="text-[28px]" /></span>
                            <h3 class="text-sm font-bold text-dx-ink">هنوز تیکتی ثبت نشده است</h3>
                            <p class="text-xs text-dx-muted">پس از ثبت تیکت توسط مشتریان، درخواست‌ها در این قسمت نمایش داده می‌شوند.</p>
                        </div>
                    @endif
                    <p data-filter-empty hidden class="p-8 text-center text-xs text-dx-muted">تیکتی با این مشخصات یافت نشد.</p>
                </div>
            </section>
        </div>
    </div>
@endsection
