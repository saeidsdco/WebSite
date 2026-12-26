@extends('layouts.panel')

@section('title', 'گفتگو و پاسخ به تیکت '.$ticket->number.' — پنل مدیریت | سیگما پلاس')
@section('panel_title', 'پاسخگویی به تیکت پشتیبانی')
@section('panel_subtitle', 'مشاهده تاریخچه گفتگو و ارسال پاسخ به مشتری')

@section('content')
    @php
        use App\Models\Ticket;
        use App\Support\Fa;

        $templates = [
            'بروزرسانی نسخه' => 'با سلام، لطفاً آخرین نسخه نرم‌افزار را از بخش «ابزار مورد نیاز» دریافت و نصب بفرمایید و مجدداً بررسی نمایید.',
            'درخواست AnyDesk' => 'با سلام، لطفاً کد AnyDesk سیستم خود را ارسال فرمایید تا کارشناس فنی به‌صورت ریموت بررسی نماید.',
            'رفع مشکل' => 'با سلام، مورد بررسی و برطرف شد. در صورت نیاز مجدد در همین تیکت اطلاع دهید.',
        ];
    @endphp

    <div class="flex flex-col gap-5">
        <section class="bg-dx-surface rounded-2xl border border-dx-border p-4 md:p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-start md:items-center gap-3.5 min-w-0">
                <a href="{{ route('admin.tickets.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-dx-surface-alt hover:bg-slate-200 border border-dx-border text-xs font-bold text-dx-ink shrink-0 transition-colors">
                    <x-icon name="arrow_forward" class="text-[18px]" /><span>بازگشت به صف تیکت‌ها</span>
                </a>
                <div class="flex flex-col gap-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-md">تیکت {{ $ticket->number }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold">{{ $ticket->priority === 'urgent' ? 'اولویت فوری' : 'اولویت عادی' }}</span>
                        @if ($ticket->product)
                            <span class="px-2.5 py-0.5 rounded-full bg-dx-surface-alt border border-dx-border text-dx-muted text-[11px] font-semibold">{{ $ticket->product->name }}</span>
                        @endif
                        <span class="text-[11px] text-dx-muted">· {{ $ticket->user?->name ?: 'کاربر حذف‌شده' }}@if ($ticket->user?->company_name) ({{ $ticket->user->company_name }}) @endif</span>
                    </div>
                    <h2 class="font-headline text-base md:text-lg font-extrabold text-dx-ink mt-0.5">{{ $ticket->subject }}</h2>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}" class="shrink-0">
                @csrf
                @method('PATCH')
                <label class="sr-only" for="detail-status-select">تغییر وضعیت تیکت</label>
                <select id="detail-status-select" name="status" data-auto-submit aria-label="تغییر وضعیت تیکت" class="rounded-xl border border-dx-border bg-dx-surface-alt focus:bg-dx-surface focus:border-emerald-600 focus:ring-0 px-3 py-2 text-xs font-bold text-dx-ink">
                    @foreach (Ticket::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </section>

        <section class="bg-dx-surface rounded-2xl border border-dx-border overflow-hidden flex flex-col">
            <div class="p-5 md:p-6 flex flex-col gap-4 bg-dx-surface-alt/40" id="chat-thread">
                @forelse ($ticket->messages as $message)
                    <article class="flex {{ $message->is_staff ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[92%] md:max-w-[75%] rounded-2xl p-4 flex flex-col gap-2 shadow-sm {{ $message->is_staff ? 'rounded-tl-sm bg-dx-surface border border-dx-border' : 'rounded-tr-sm bg-dx-navy text-white border border-dx-navy' }}">
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-7 h-7 rounded-full {{ $message->is_staff ? 'bg-emerald-100 text-emerald-800' : 'bg-dx-orange text-white' }} text-[11px] font-bold flex items-center justify-center shrink-0">{{ $message->is_staff ? 'پ' : mb_substr($message->user?->name ?: 'م', 0, 1) }}</span>
                                    <span class="text-xs font-bold {{ $message->is_staff ? 'text-dx-ink' : 'text-white' }}">
                                        {{ $message->is_staff ? 'پشتیبانی فنی'.($message->user ? ' · '.$message->user->name : '') : (($message->user?->name ?: 'مشتری').($ticket->user?->company_name ? ' — '.$ticket->user->company_name : '')) }}
                                    </span>
                                </div>
                                <span class="text-[11px] tabular-nums whitespace-nowrap {{ $message->is_staff ? 'text-dx-muted' : 'text-slate-300' }}">{{ Fa::digits($message->created_at->format('H:i')) }}</span>
                            </div>
                            <p class="text-xs md:text-sm leading-7 whitespace-pre-line break-words {{ $message->is_staff ? 'text-dx-ink' : 'text-slate-100' }}">{{ $message->body }}</p>
                            @if ($message->attachment_path)
                                <a href="{{ route('panel.tickets.attachment', $message) }}" class="pt-1 inline-flex items-center gap-1.5 self-start px-2.5 py-1.5 rounded-lg {{ $message->is_staff ? 'bg-dx-surface-alt text-dx-ink' : 'bg-white/10 border border-white/15 text-white' }} text-[11px] font-semibold">
                                    <x-icon name="attach_file" class="text-[15px]" /><span class="max-w-[14rem] truncate">{{ $message->attachment_name ?: 'دانلود فایل پیوست' }}</span>
                                </a>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="py-10 text-center text-xs text-dx-muted">این تیکت هنوز پیامی ندارد.</p>
                @endforelse
            </div>

            @if ($ticket->status !== 'closed')
                <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" enctype="multipart/form-data" class="p-4 md:p-5 border-t border-dx-border bg-dx-surface flex flex-col gap-3" data-track-upload>
                    @csrf
                    <div data-upload-progress hidden class="rounded-xl border border-dx-border bg-dx-surface-alt p-3 flex flex-col gap-2" aria-live="polite">
                        <div class="flex items-center justify-between gap-3 text-[11px] font-semibold text-dx-muted"><span data-upload-progress-label>در حال بارگذاری فایل...</span><span data-upload-progress-percent class="tabular-nums">۰٪</span></div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="پیشرفت بارگذاری فایل" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div data-upload-progress-bar class="h-full w-0 rounded-full bg-emerald-600 transition-[width] duration-150"></div></div>
                        <p data-upload-progress-status class="text-[10px] text-dx-muted">لطفاً تا پایان بارگذاری، پنجره را نبندید.</p>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-bold text-dx-ink" for="reply-textarea">پاسخ کارشناس پشتیبانی</label>
                        <div class="flex flex-wrap items-center gap-1.5"><span class="text-[11px] text-dx-muted">پاسخ آماده:</span>
                            @foreach ($templates as $label => $text)
                                <button type="button" data-template="{{ $text }}" data-template-target="reply-textarea" class="px-2.5 py-1 rounded-lg border border-dx-border bg-dx-surface-alt hover:bg-slate-200 text-[11px] font-semibold text-dx-ink transition-colors">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                    <textarea id="reply-textarea" name="body" rows="3" required maxlength="5000" placeholder="متن پاسخ خود را برای مشتری بنویسید..." @error('body') aria-invalid="true" @enderror class="w-full rounded-xl border border-dx-border bg-dx-surface-alt focus:bg-dx-surface focus:border-emerald-600 focus:ring-0 text-xs md:text-sm text-dx-ink p-3.5 resize-y aria-invalid:border-red-600">{{ old('body') }}</textarea>
                    @error('body')<p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>@enderror
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-dx-border bg-dx-surface-alt hover:bg-slate-200 text-[11px] font-semibold text-dx-ink transition-colors">
                                <x-icon name="attach_file" class="text-[16px]" /><span data-file-name="admin-reply-file">پیوست فایل یا راهنما (حداکثر ۱۰ مگابایت)</span><input type="file" name="attachment" data-file-label="admin-reply-file" class="sr-only">
                            </label>
                            @error('attachment')<p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>@enderror
                            <label class="inline-flex items-center gap-2 cursor-pointer"><input checked type="checkbox" name="mark_answered" value="1" class="rounded border-dx-border text-emerald-600 focus:ring-emerald-600 w-4 h-4"><span class="text-xs font-medium text-dx-muted">تغییر وضعیت تیکت به «پاسخ‌داده‌شده» پس از ارسال</span></label>
                        </div>
                        <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition-colors"><x-icon name="send" class="text-[17px]" /><span>ارسال پاسخ</span></button>
                    </div>
                </form>
            @else
                <div class="p-5 border-t border-dx-border bg-dx-surface-alt/60 text-center text-xs text-dx-muted font-semibold">این تیکت بسته شده است و امکان ارسال پاسخ جدید ندارد.</div>
            @endif
        </section>
    </div>
@endsection
