@extends('layouts.panel')

@section('title', 'پاسخگویی به تیکت‌ها — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'پاسخگویی به تیکت‌ها')
@section('panel_subtitle', 'صف تیکت‌های دریافتی مشتریان و ارسال پاسخ کارشناس')

@section('content')

    @php
        use App\Models\Ticket;
        use App\Support\Fa;

        $fa = fn ($n) => Fa::digits($n);
        $statusClass = [
            'waiting' => 'bg-amber-50 border-amber-200 text-amber-800 font-bold',
            'review' => 'bg-blue-50 border-blue-200 text-dx-blue font-bold',
            'answered' => 'bg-emerald-50 border-emerald-200 text-emerald-700 font-bold',
            'closed' => 'bg-slate-100 border-slate-200 text-dx-muted font-semibold',
        ];
        $kpis = [
            ['waiting', 'منتظر پاسخ کارشناس', 'mark_chat_unread', 'bg-amber-50 border-amber-200 text-amber-700'],
            ['review', 'در حال بررسی فنی', 'engineering', 'bg-blue-50 border-blue-200 text-dx-blue'],
            ['answered', 'پاسخ‌داده‌شده', 'task_alt', 'bg-emerald-50 border-emerald-200 text-emerald-700'],
        ];
        $templates = [
            'بروزرسانی نسخه' => 'با سلام، لطفاً آخرین نسخه نرم‌افزار را از بخش «ابزار مورد نیاز» دریافت و نصب بفرمایید و مجدداً بررسی نمایید.',
            'درخواست AnyDesk' => 'با سلام، لطفاً کد AnyDesk سیستم خود را ارسال فرمایید تا کارشناس فنی به‌صورت ریموت بررسی نماید.',
            'رفع مشکل' => 'با سلام، مورد بررسی و برطرف شد. در صورت نیاز مجدد در همین تیکت اطلاع دهید.',
        ];
    @endphp

    {{-- شمارنده‌های وضعیت --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach ($kpis as [$key, $label, $icon, $tone])
            <div class="bg-dx-surface border border-dx-border rounded-2xl p-5 shadow-xs flex items-center justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <span class="text-xs font-semibold text-dx-muted">{{ $label }}</span>
                    <span class="font-headline text-lg font-extrabold text-dx-ink">{{ $fa($counts[$key] ?? 0) }} تیکت</span>
                </div>
                <div class="w-11 h-11 rounded-xl border flex items-center justify-center shrink-0 {{ $tone }}">
                    <x-icon :name="$icon" class="text-[22px]" />
                </div>
            </div>
        @endforeach
    </div>

    <section class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
        {{-- صف تیکت‌ها --}}
        <div class="lg:col-span-2 bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden flex flex-col">
            <div class="p-4 border-b border-dx-border flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-headline text-sm font-extrabold text-dx-ink">صف تیکت‌های دریافتی</h2>
                    <span data-filter-count class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($tickets->count()) }} مورد</span>
                </div>
                <div class="relative">
                    <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-filter-search type="search" autocomplete="off" aria-label="جستجوی تیکت" placeholder="جستجوی شماره تیکت، مشتری یا موضوع..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                </div>
                <div role="group" aria-label="وضعیت تیکت" class="flex flex-wrap items-center gap-1 p-1 rounded-xl bg-dx-surface-alt border border-dx-border">
                    @foreach (['all' => 'همه', 'waiting' => 'منتظر پاسخ', 'answered' => 'پاسخ‌داده‌شده', 'closed' => 'بسته‌شده'] as $value => $label)
                        <button type="button" data-filter-btn data-filter-value="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="flex-1 px-2.5 py-1.5 rounded-lg text-[11px] whitespace-nowrap transition-colors aria-pressed:bg-dx-surface aria-pressed:text-dx-ink aria-pressed:shadow-xs aria-pressed:font-bold aria-[pressed=false]:text-dx-muted aria-[pressed=false]:hover:text-dx-ink aria-[pressed=false]:font-semibold">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col divide-y divide-dx-border max-h-[34rem] overflow-y-auto">
                @foreach ($tickets as $ticket)
                    @php($isActive = $active && $ticket->is($active))
                    <a href="{{ route('admin.tickets.index', ['ticket' => $ticket->id]) }}" @if ($isActive) aria-current="true" @endif data-filter-item data-filter-category="{{ $ticket->status }}" data-search="{{ $ticket->number }} {{ $ticket->id }} {{ $ticket->subject }} {{ $ticket->user?->name }} {{ $ticket->user?->company_name }} {{ $ticket->user?->mobile }}" class="p-4 flex flex-col gap-2 transition-colors border-r-4 {{ $isActive ? 'bg-orange-50/60 border-dx-orange' : 'border-transparent hover:bg-slate-50' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-dx-muted tabular-nums">تیکت {{ $ticket->number }}</span>
                            <span class="px-2.5 py-0.5 rounded-full border text-[11px] {{ $statusClass[$ticket->status] ?? $statusClass['closed'] }}">{{ $ticket->status_label }}</span>
                        </div>
                        <span class="text-xs font-bold text-dx-ink leading-relaxed">{{ $ticket->subject }}</span>
                        <div class="flex items-center justify-between gap-2 text-[11px] text-dx-muted">
                            <span class="truncate">{{ $ticket->user?->name }}@if ($ticket->user?->company_name) · {{ $ticket->user->company_name }}@endif</span>
                            <span class="whitespace-nowrap tabular-nums">{{ Fa::jalali($ticket->last_message_at ?? $ticket->created_at, true) }}</span>
                        </div>
                    </a>
                @endforeach

                @if (! $tickets->count())
                    <p class="p-8 text-center text-xs text-dx-muted">هنوز تیکتی ثبت نشده است.</p>
                @endif
                <p data-filter-empty hidden class="p-8 text-center text-xs text-dx-muted">تیکتی با این مشخصات یافت نشد.</p>
            </div>
        </div>

        {{-- جزئیات تیکت و پاسخ --}}
        <div class="lg:col-span-3 bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden flex flex-col">
            @if ($active)
                <div class="p-5 border-b border-dx-border flex flex-col gap-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex flex-col gap-2 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-dx-muted tabular-nums">تیکت {{ $active->number }}</span>
                                @if ($active->priority === 'urgent')
                                    <span class="px-2.5 py-0.5 rounded-full bg-red-50 border border-red-200 text-red-700 text-[11px] font-bold">اولویت فوری</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-dx-surface-alt border border-dx-border text-dx-muted text-[11px] font-semibold">اولویت عادی</span>
                                @endif
                                @if ($active->product)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-dx-surface-alt border border-dx-border text-dx-ink text-[11px] font-semibold">
                                        <x-product-icon :product="$active->product" size="w-4 h-4" />
                                        <span>{{ $active->product->name }}</span>
                                    </span>
                                @endif
                            </div>
                            <h3 class="font-headline text-base font-extrabold text-dx-ink leading-relaxed">{{ $active->subject }}</h3>
                        </div>
                        <form method="POST" action="{{ route('admin.tickets.status', $active) }}" class="shrink-0">
                            @csrf
                            @method('PATCH')
                            <select name="status" data-auto-submit aria-label="تغییر وضعیت تیکت" class="rounded-xl border border-dx-border bg-dx-surface-alt py-2 pr-3 pl-9 bg-[position:left_0.6rem_center] text-xs font-bold text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                                @foreach (Ticket::STATUSES as $value => $label)
                                    <option value="{{ $value }}" @selected($active->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-dx-muted">
                        <div class="flex items-center gap-1.5">
                            <x-icon name="person" class="text-[16px]" />
                            <span class="font-bold text-dx-ink">{{ $active->user?->name ?: 'کاربر حذف‌شده' }}</span>
                            @if ($active->user?->company_name)
                                <span>·</span>
                                <span>{{ $active->user->company_name }}</span>
                            @endif
                        </div>
                        <span class="tabular-nums font-semibold" dir="ltr">{{ $fa($active->user?->mobile ?? '') }}</span>
                    </div>
                </div>

                <div class="p-5 flex flex-col gap-3 bg-dx-surface-alt/40 max-h-[26rem] overflow-y-auto">
                    @foreach ($active->messages as $message)
                        <div class="flex {{ $message->is_staff ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[85%] rounded-2xl border p-3.5 flex flex-col gap-1.5 {{ $message->is_staff ? 'bg-emerald-50 border-emerald-200' : 'bg-dx-surface border-dx-border' }}">
                                <div class="flex items-center justify-between gap-4 text-[11px]">
                                    <span class="font-bold {{ $message->is_staff ? 'text-emerald-800' : 'text-dx-ink' }}">{{ $message->is_staff ? 'پشتیبانی فنی'.($message->user ? ' · '.$message->user->name : '') : ($message->user?->name ?: 'مشتری') }}</span>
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
                    @if (! $active->messages->count())
                        <p class="py-6 text-center text-xs text-dx-muted">این تیکت هنوز پیامی ندارد.</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('admin.tickets.reply', $active) }}" enctype="multipart/form-data" class="p-5 border-t border-dx-border flex flex-col gap-3" data-track-upload>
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

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="reply-body" class="text-xs font-bold text-dx-ink">پاسخ کارشناس پشتیبانی</label>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] text-dx-muted">پاسخ آماده:</span>
                            @foreach ($templates as $label => $text)
                                <button type="button" data-template="{{ $text }}" data-template-target="reply-body" class="px-2.5 py-1 rounded-lg border border-dx-border bg-dx-surface-alt hover:border-dx-orange text-[11px] font-semibold text-dx-ink transition-colors">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                    <textarea id="reply-body" name="body" rows="3" required maxlength="5000" placeholder="متن پاسخ خود را برای مشتری بنویسید..." @error('body') aria-invalid="true" @enderror class="w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs leading-7 text-dx-ink focus:border-emerald-600 focus:ring-emerald-600 aria-invalid:border-red-600 aria-invalid:bg-red-50/70">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-dx-border bg-dx-surface-alt hover:border-emerald-600 text-[11px] font-semibold text-dx-ink transition-colors">
                            <x-icon name="attach_file" class="text-[16px] text-dx-muted" />
                            <span data-file-name="admin-reply-file">پیوست فایل (حداکثر ۱۰ مگابایت)</span>
                            <input type="file" name="attachment" data-file-label="admin-reply-file" class="sr-only">
                        </label>
                        @error('attachment')
                            <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="cursor-pointer inline-flex items-center gap-2 text-xs text-dx-ink">
                            <input type="checkbox" name="mark_answered" value="1" checked class="w-4 h-4 rounded border-dx-border text-emerald-600 focus:ring-emerald-600">
                            <span>تغییر وضعیت تیکت به «پاسخ‌داده‌شده» پس از ارسال</span>
                        </label>
                        <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                            <x-icon name="send" class="text-[17px]" />
                            <span>ارسال پاسخ</span>
                        </button>
                    </div>
                </form>
            @else
                <div class="p-12 flex flex-col items-center text-center gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-dx-surface-alt border border-dx-border text-dx-muted flex items-center justify-center">
                        <x-icon name="quickreply" class="text-[28px]" />
                    </div>
                    <p class="text-sm font-bold text-dx-ink">تیکتی برای نمایش وجود ندارد</p>
                    <p class="text-xs text-dx-muted leading-7">هر تیکتی که مشتریان ثبت کنند در صف سمت راست دیده می‌شود و از همین‌جا پاسخ داده می‌شود.</p>
                </div>
            @endif
        </div>
    </section>

@endsection
