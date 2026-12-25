@extends('layouts.panel')

@section('title', 'گفتگوی تیکت '.$ticket->number.' — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'گفتگوی تیکت پشتیبانی')
@section('panel_subtitle', 'پیگیری درخواست و ارسال پیام به کارشناسان بردیا سیستم')

@section('panel_actions')
    <a href="{{ route('panel.tickets.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface hover:border-dx-ink text-xs font-bold text-dx-ink transition-colors">
        <x-icon name="arrow_forward" class="text-[17px]" />
        <span>بازگشت به فهرست تیکت‌ها</span>
    </a>
@endsection

@section('content')
    @php
        use App\Support\Fa;

        $statusClass = [
            'waiting' => 'bg-amber-50 border-amber-200 text-amber-800',
            'review' => 'bg-blue-50 border-blue-200 text-dx-blue',
            'answered' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
            'closed' => 'bg-slate-100 border-slate-200 text-dx-muted',
        ];
    @endphp

    <div class="flex flex-col gap-5">
        <section class="bg-dx-surface rounded-2xl border border-dx-border p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4 shadow-xs">
            <div class="min-w-0 flex flex-col gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-dx-muted tabular-nums">تیکت {{ $ticket->number }}</span>
                    <span class="px-2.5 py-1 rounded-full border text-[10px] font-bold {{ $statusClass[$ticket->status] ?? $statusClass['closed'] }}">{{ $ticket->status_label }}</span>
                    @if ($ticket->priority === 'urgent')
                        <span class="px-2.5 py-1 rounded-full bg-red-50 border border-red-200 text-red-700 text-[10px] font-bold">اولویت فوری</span>
                    @endif
                    @if ($ticket->product)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-dx-surface-alt border border-dx-border text-dx-ink text-[10px] font-semibold">
                            <x-product-icon :product="$ticket->product" size="w-5 h-5" />
                            <span>{{ $ticket->product->name }}</span>
                        </span>
                    @endif
                </div>
                <h2 class="font-headline text-base sm:text-lg font-extrabold text-dx-ink leading-relaxed">{{ $ticket->subject }}</h2>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-dx-muted">
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="calendar_month" class="text-[15px]" />
                        تاریخ ثبت: {{ Fa::jalali($ticket->created_at) }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="schedule" class="text-[15px]" />
                        آخرین بروزرسانی: {{ Fa::jalali($ticket->last_message_at ?? $ticket->updated_at, true) }}
                    </span>
                </div>
            </div>

            @if ($ticket->status !== 'closed')
                <form method="POST" action="{{ route('panel.tickets.close', $ticket) }}" class="shrink-0">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface hover:border-emerald-600 hover:bg-emerald-50/60 hover:text-emerald-700 text-xs font-bold text-dx-ink transition-colors">
                        <x-icon name="task_alt" class="text-[17px]" />
                        <span>تأیید و بستن تیکت</span>
                    </button>
                </form>
            @endif
        </section>

        <section class="bg-dx-surface rounded-2xl border border-dx-border overflow-hidden flex flex-col shadow-xs">
            <header class="p-4 sm:px-5 border-b border-dx-border flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-700 flex items-center justify-center">
                        <x-icon name="support_agent" class="text-[21px]" />
                    </span>
                    <div class="flex flex-col gap-0.5">
                        <h2 class="text-xs font-extrabold text-dx-ink">گفتگوی پشتیبانی</h2>
                        <span class="text-[10px] text-dx-muted">پیام‌های شما و پاسخ کارشناسان</span>
                    </div>
                </div>
                <span class="text-[10px] text-dx-muted inline-flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    تاریخ ثبت: {{ Fa::jalali($ticket->created_at) }}
                </span>
            </header>

            <div class="p-4 sm:p-6 flex flex-col gap-4 bg-dx-surface-alt/50">
                @forelse ($ticket->messages as $message)
                    <article class="flex {{ $message->is_staff ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[92%] sm:max-w-[82%] rounded-2xl p-3.5 sm:p-4 flex flex-col gap-2 shadow-sm {{ $message->is_staff ? 'rounded-tl-sm bg-dx-surface border border-dx-border' : 'rounded-tr-sm bg-dx-navy border border-dx-navy text-white' }}">
                            <div class="flex items-center justify-between gap-4 text-[11px]">
                                <span class="inline-flex items-center gap-1.5 font-bold {{ $message->is_staff ? 'text-dx-ink' : 'text-white' }}">
                                    <x-icon :name="$message->is_staff ? 'support_agent' : 'person'" class="text-[16px]" />
                                    {{ $message->is_staff ? 'پشتیبانی فنی بردیا سیستم' : 'شما' }}
                                </span>
                                <time class="tabular-nums whitespace-nowrap {{ $message->is_staff ? 'text-dx-muted' : 'text-slate-300' }}">{{ Fa::jalali($message->created_at, true) }}</time>
                            </div>

                            <p class="text-xs sm:text-[13px] leading-7 whitespace-pre-line break-words {{ $message->is_staff ? 'text-dx-ink' : 'text-slate-100' }}">{{ $message->body }}</p>

                            @if ($message->attachment_path)
                                <a href="{{ route('panel.tickets.attachment', $message) }}" class="mt-1 inline-flex items-center gap-1.5 self-start px-2.5 py-1.5 rounded-lg bg-white/80 border border-dx-border hover:border-dx-orange text-[11px] font-semibold text-dx-ink transition-colors">
                                    <x-icon name="attach_file" class="text-[16px] text-dx-orange" />
                                    <span class="max-w-[14rem] truncate">{{ $message->attachment_name ?: 'دانلود فایل پیوست' }}</span>
                                </a>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="py-12 text-center text-xs text-dx-muted">هنوز پیامی در این گفتگو ثبت نشده است.</div>
                @endforelse
            </div>

            @if ($ticket->status !== 'closed')
                <form method="POST" action="{{ route('panel.tickets.reply', $ticket) }}" enctype="multipart/form-data" class="p-4 sm:p-5 border-t border-dx-border bg-dx-surface flex flex-col gap-3" data-track-upload>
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

                    <label for="ticket-reply-body" class="text-xs font-bold text-dx-ink">متن پیام</label>
                    <textarea id="ticket-reply-body" name="body" rows="4" required maxlength="5000" placeholder="پیام خود را برای کارشناس پشتیبانی بنویسید..." @error('body') aria-invalid="true" @enderror class="w-full rounded-xl border border-dx-border bg-white px-3.5 py-3 text-xs leading-7 text-dx-ink focus:border-dx-orange focus:ring-dx-orange aria-invalid:border-red-600 aria-invalid:bg-red-50/70">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-col gap-1">
                            <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-dx-border bg-dx-surface-alt hover:border-dx-orange text-[11px] font-semibold text-dx-ink transition-colors">
                                <x-icon name="attach_file" class="text-[16px] text-dx-muted" />
                                <span data-file-name="ticket-reply-file">پیوست فایل (حداکثر ۱۰ مگابایت)</span>
                                <input type="file" name="attachment" data-file-label="ticket-reply-file" class="sr-only">
                            </label>
                            @error('attachment')
                                <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold shadow-xs transition-colors">
                            <x-icon name="send" class="text-[17px]" />
                            <span>ارسال پیام</span>
                        </button>
                    </div>
                </form>
            @else
                <div class="p-4 border-t border-dx-border bg-dx-surface-alt/60 text-center text-xs text-dx-muted font-semibold">
                    این تیکت بسته شده است. برای موضوع جدید می‌توانید تیکت تازه ثبت کنید.
                    <a href="{{ route('panel.tickets.create') }}" class="text-dx-orange hover:underline mr-1">ثبت تیکت جدید</a>
                </div>
            @endif
        </section>
    </div>
@endsection
