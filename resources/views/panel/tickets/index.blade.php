@extends('layouts.panel')

@section('title', 'تیکت‌های پشتیبانی — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'تیکت‌های پشتیبانی')
@section('panel_subtitle', 'پیگیری درخواست‌ها و گفتگو با کارشناسان پشتیبانی بردیا سیستم')

@section('panel_actions')
    <a href="{{ route('panel.tickets.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold shadow-xs transition-colors">
        <x-icon name="add" class="text-[18px]" />
        <span>ثبت تیکت جدید</span>
    </a>
@endsection

@section('content')

    @php
        use App\Support\Fa;

        $fa = fn ($n) => Fa::digits($n);
        $statusClass = [
            'waiting' => 'bg-amber-50 border-amber-200 text-amber-800 font-bold',
            'review' => 'bg-blue-50 border-blue-200 text-dx-blue font-bold',
            'answered' => 'bg-emerald-50 border-emerald-200 text-emerald-700 font-bold',
            'closed' => 'bg-slate-100 border-slate-200 text-dx-muted font-semibold',
        ];
        $statusFilters = [
            'all' => 'همه ('.$fa($tickets->count()).')',
            'answered' => 'پاسخ کارشناس ('.$fa($counts['answered'] ?? 0).')',
            'waiting' => 'منتظر پاسخ ('.$fa($counts['waiting'] ?? 0).')',
            'review' => 'در حال بررسی ('.$fa($counts['review'] ?? 0).')',
            'closed' => 'بسته‌شده ('.$fa($counts['closed'] ?? 0).')',
        ];
    @endphp

    <section class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
        {{-- لیست تیکت‌های کاربر --}}
        <div data-filter-scope class="lg:col-span-2 bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden flex flex-col">
            <div class="p-4 border-b border-dx-border flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-headline text-sm font-extrabold text-dx-ink">لیست تیکت‌ها</h2>
                    <span data-filter-count data-unit="تیکت" class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($tickets->count()) }} تیکت</span>
                </div>

                <div class="relative">
                    <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-filter-search type="search" autocomplete="off" aria-label="جستجو با شماره تیکت یا موضوع" placeholder="جستجو با شماره تیکت یا موضوع..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                </div>

                @if ($products->count() > 1)
                    <select data-filter-group aria-label="فیلتر بر اساس نرم‌افزار" class="w-full rounded-xl border border-dx-border bg-dx-surface-alt py-2 pr-3 pl-9 bg-[position:left_0.6rem_center] text-xs font-semibold text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                        <option value="all">همه نرم‌افزارها</option>
                        @foreach ($products as $product)
                            <option value="p{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                @endif

                <div role="group" aria-label="وضعیت تیکت" class="flex flex-wrap items-center gap-1 p-1 rounded-xl bg-dx-surface-alt border border-dx-border">
                    @foreach ($statusFilters as $value => $label)
                        <button type="button" data-filter-btn data-filter-value="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="px-2.5 py-1.5 rounded-lg text-[11px] whitespace-nowrap transition-colors cursor-pointer aria-pressed:bg-dx-surface aria-pressed:text-dx-ink aria-pressed:shadow-xs aria-pressed:font-bold aria-[pressed=false]:text-dx-muted aria-[pressed=false]:hover:text-dx-ink aria-[pressed=false]:font-semibold">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col divide-y divide-dx-border max-h-[36rem] overflow-y-auto">
                @foreach ($tickets as $ticket)
                    @php($isActive = $active && $ticket->is($active))
                    <a href="{{ route('panel.tickets.index', ['ticket' => $ticket->id]) }}" @if ($isActive) aria-current="true" @endif data-filter-item data-filter-category="{{ $ticket->status }}" data-filter-group="{{ $ticket->product_id ? 'p'.$ticket->product_id : 'none' }}" data-search="{{ $ticket->number }} {{ $ticket->id }} {{ $ticket->subject }} {{ $ticket->product?->name }}" class="p-4 flex flex-col gap-2 transition-colors border-r-4 {{ $isActive ? 'bg-orange-50/60 border-dx-orange' : 'border-transparent hover:bg-slate-50' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-dx-muted tabular-nums">تیکت {{ $ticket->number }}</span>
                            <span class="px-2.5 py-0.5 rounded-full border text-[11px] {{ $statusClass[$ticket->status] ?? $statusClass['closed'] }}">{{ $ticket->status_label }}</span>
                        </div>
                        <span class="text-xs font-bold text-dx-ink leading-relaxed">{{ $ticket->subject }}</span>
                        <div class="flex items-center justify-between gap-2 text-[11px] text-dx-muted">
                            <span class="truncate">{{ $ticket->product?->name ?: 'پشتیبانی عمومی' }}</span>
                            <span class="whitespace-nowrap tabular-nums">{{ Fa::jalali($ticket->last_message_at ?? $ticket->created_at, true) }}</span>
                        </div>
                    </a>
                @endforeach

                @if (! $tickets->count())
                    <p class="p-8 text-center text-xs text-dx-muted">هنوز تیکتی ثبت نکرده‌اید.</p>
                @endif
                <p data-filter-empty hidden class="p-8 text-center text-xs text-dx-muted">تیکتی با این مشخصات یافت نشد.</p>
            </div>
        </div>

        {{-- جزئیات تیکت و ارسال پاسخ --}}
        <div class="lg:col-span-3 bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden flex flex-col">
            @if ($active)
                <div class="p-5 border-b border-dx-border flex flex-wrap items-start justify-between gap-3">
                    <div class="flex flex-col gap-2 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold text-dx-muted tabular-nums">تیکت {{ $active->number }}</span>
                            <span class="px-2.5 py-0.5 rounded-full border text-[11px] {{ $statusClass[$active->status] ?? $statusClass['closed'] }}">{{ $active->status_label }}</span>
                            @if ($active->priority === 'urgent')
                                <span class="px-2.5 py-0.5 rounded-full bg-red-50 border border-red-200 text-red-700 text-[11px] font-bold">اولویت فوری</span>
                            @endif
                            @if ($active->product)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-dx-surface-alt border border-dx-border text-dx-ink text-[11px] font-semibold">
                                    <x-product-icon :product="$active->product" size="w-4 h-4" />
                                    <span>{{ $active->product->name }}</span>
                                </span>
                            @endif
                        </div>
                        <h2 class="font-headline text-base font-extrabold text-dx-ink leading-relaxed">{{ $active->subject }}</h2>
                    </div>

                    @if ($active->status !== 'closed')
                        <form method="POST" action="{{ route('panel.tickets.close', $active) }}" class="shrink-0">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface-alt hover:border-emerald-600 hover:text-emerald-700 text-xs font-bold text-dx-ink transition-colors cursor-pointer">
                                <x-icon name="task_alt" class="text-[17px]" />
                                <span>تأیید و بستن تیکت</span>
                            </button>
                        </form>
                    @endif
                </div>

                <div class="p-5 flex flex-col gap-3 bg-dx-surface-alt/40 max-h-[26rem] overflow-y-auto">
                    @foreach ($active->messages as $message)
                        <div class="flex {{ $message->is_staff ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[85%] rounded-2xl border p-3.5 flex flex-col gap-1.5 {{ $message->is_staff ? 'bg-emerald-50 border-emerald-200' : 'bg-dx-surface border-dx-border' }}">
                                <div class="flex items-center justify-between gap-4 text-[11px]">
                                    <span class="font-bold {{ $message->is_staff ? 'text-emerald-800' : 'text-dx-ink' }}">{{ $message->is_staff ? 'پشتیبانی فنی بردیا سیستم' : 'شما' }}</span>
                                    <span class="text-dx-muted tabular-nums whitespace-nowrap">{{ Fa::jalali($message->created_at, true) }}</span>
                                </div>
                                <p class="text-xs text-dx-ink leading-7 whitespace-pre-line break-words">{{ $message->body }}</p>
                                @if ($message->attachment_path)
                                    <a href="{{ route('panel.tickets.attachment', $message) }}" class="mt-1 inline-flex items-center gap-1.5 self-start px-2.5 py-1 rounded-lg bg-white/80 border border-dx-border hover:border-dx-orange text-[11px] font-semibold text-dx-ink transition-colors">
                                        <x-icon name="attach_file" class="text-[15px] text-dx-orange" />
                                        <span class="max-w-[14rem] truncate">{{ $message->attachment_name ?: 'دانلود فایل پیوست' }}</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($active->status !== 'closed')
                    <form method="POST" action="{{ route('panel.tickets.reply', $active) }}" enctype="multipart/form-data" class="p-5 border-t border-dx-border flex flex-col gap-3" data-track-upload>
                        @csrf
                        <div data-upload-progress hidden class="rounded-xl border border-dx-border bg-dx-surface-alt p-3 flex flex-col gap-2" aria-live="polite">
                            <div class="flex items-center justify-between gap-3 text-[11px] font-semibold text-dx-muted">
                                <span data-upload-progress-label>در حال بارگذاری فایل...</span>
                                <span data-upload-progress-percent class="tabular-nums">۰٪</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="پیشرفت بارگذاری فایل" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                                <div data-upload-progress-bar class="h-full w-0 rounded-full bg-emerald-600 transition-[width] duration-150"></div>
                            </div>
                            <p data-upload-progress-status class="text-[10px] text-dx-muted">لطفاً تا پایان بارگذاری، پنجره را نبندید.</p>
                        </div>

                        <label for="user-reply-body" class="text-xs font-bold text-dx-ink">ارسال پاسخ جدید</label>
                        <textarea id="user-reply-body" name="body" rows="3" required maxlength="5000" placeholder="پاسخ یا توضیحات تکمیلی خود را بنویسید..." @error('body') aria-invalid="true" @enderror class="w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs leading-7 text-dx-ink focus:border-dx-orange focus:ring-dx-orange aria-invalid:border-red-600 aria-invalid:bg-red-50/70">{{ old('body') }}</textarea>
                        @error('body')
                            <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-col gap-1">
                                <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-dx-border bg-dx-surface-alt hover:border-dx-orange text-[11px] font-semibold text-dx-ink transition-colors">
                                    <x-icon name="attach_file" class="text-[16px] text-dx-muted" />
                                    <span data-file-name="user-reply-file">پیوست فایل (حداکثر ۱۰ مگابایت)</span>
                                    <input type="file" name="attachment" data-file-label="user-reply-file" class="sr-only">
                                </label>
                                @error('attachment')
                                    <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                                <x-icon name="send" class="text-[17px]" />
                                <span>ارسال پاسخ</span>
                            </button>
                        </div>
                    </form>
                @else
                    <div class="p-4 border-t border-dx-border bg-dx-surface-alt/60 text-center text-xs text-dx-muted font-semibold">
                        این تیکت بسته شده است. برای موضوع جدید می‌توانید تیکت تازه ثبت کنید.
                    </div>
                @endif
            @else
                <div class="p-12 flex flex-col items-center text-center gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-dx-surface-alt border border-dx-border text-dx-muted flex items-center justify-center">
                        <x-icon name="support_agent" class="text-[28px]" />
                    </div>
                    <p class="text-sm font-bold text-dx-ink">هنوز تیکتی ثبت نکرده‌اید</p>
                    <p class="text-xs text-dx-muted leading-7">برای دریافت پشتیبانی فنی یا طرح سؤال درباره نرم‌افزارهای خود، تیکت جدید ثبت کنید.</p>
                    <a href="{{ route('panel.tickets.create') }}" class="mt-1 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold">
                        <x-icon name="add" class="text-[18px]" />
                        <span>ثبت اولین تیکت</span>
                    </a>
                </div>
            @endif
        </div>
    </section>

@endsection
