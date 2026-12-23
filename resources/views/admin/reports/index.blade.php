@extends('layouts.panel')

@section('title', 'گزارشات و آمار — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'گزارشات و آمار')
@section('panel_subtitle', 'وضعیت کلی سایت، کاربران و نسخه‌ها')

@section('content')

    @php
        use App\Support\Fa;

        $fa = fn ($n) => Fa::digits(number_format((int) $n, 0, '.', '٬'));
        $cards = [
            ['تعداد بازدیدکنندگان از سایت', $visits, 'مجموع بازدیدهای ثبت‌شده در سایت', 'visibility', 'bg-blue-50 border-blue-200 text-dx-blue', null, null],
            ['تعداد نسخه‌های دمو فعال', $demos, 'نسخه‌های آزمایشی در حال استفاده', 'deployed_code', 'bg-orange-50 border-orange-200 text-dx-orange', null, null],
            ['تعداد تیکت‌های پاسخ‌داده‌نشده', $waitingTickets, 'در انتظار اولین پاسخ کارشناس', 'mark_chat_unread', 'bg-rose-50 border-rose-200 text-rose-700', route('admin.tickets.index'), 'مشاهده تیکت‌ها'],
            ['تعداد کاربران', $users, 'کل حساب‌های کاربری ثبت‌شده', 'group', 'bg-emerald-50 border-emerald-200 text-emerald-700', route('admin.users.index'), 'مدیریت کاربران'],
        ];
        $tables = [
            ['expired', 'نسخه‌های فعال با پشتیبانی پایان‌یافته', 'نسخه‌های فعالی که تاریخ پشتیبانی آن‌ها به اتمام رسیده است', 'event_busy', 'bg-amber-50 border-amber-200 text-amber-700', $expired, 'جستجوی نام، موبایل یا نرم‌افزار...'],
            ['deactivated', 'لیست نسخه‌های غیرفعال‌شده', 'نسخه‌هایی که توسط مدیریت یا به دلیل اتمام اعتبار غیرفعال شده‌اند', 'block', 'bg-rose-50 border-rose-200 text-rose-700', $deactivated, 'جستجوی کاربر، شرکت یا نرم‌افزار...'],
        ];
    @endphp

    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach ($cards as [$title, $number, $hint, $icon, $tone, $url, $linkLabel])
            <div class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs p-5 flex flex-col gap-3">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-bold text-dx-muted leading-relaxed">{{ $title }}</span>
                    <span class="w-9 h-9 rounded-xl border flex items-center justify-center shrink-0 {{ $tone }}">
                        <x-icon :name="$icon" class="text-[19px]" />
                    </span>
                </div>
                <div class="flex items-end justify-between gap-2">
                    <span class="font-headline text-2xl font-extrabold text-dx-ink tabular-nums">{{ $fa($number) }}</span>
                    @if ($url)
                        <a href="{{ $url }}" class="text-[11px] font-bold text-dx-blue hover:underline whitespace-nowrap">{{ $linkLabel }}</a>
                    @endif
                </div>
                <span class="text-[11px] text-dx-muted">{{ $hint }}</span>
            </div>
        @endforeach
    </section>

    @foreach ($tables as [$key, $title, $hint, $icon, $tone, $rows, $placeholder])
        <section data-filter-scope class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
            <div class="p-5 border-b border-dx-border flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 {{ $tone }}">
                        <x-icon :name="$icon" class="text-[20px]" />
                    </span>
                    <div class="flex flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="font-headline text-base font-extrabold text-dx-ink">{{ $title }}</h2>
                            <span data-filter-count class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($rows->count()) }} مورد</span>
                        </div>
                        <span class="text-xs text-dx-muted leading-relaxed">{{ $hint }}</span>
                    </div>
                </div>
                <div class="relative w-full md:w-72">
                    <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-filter-search type="search" autocomplete="off" aria-label="{{ $placeholder }}" placeholder="{{ $placeholder }}" class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                            <th class="py-3.5 px-5">نام کاربر</th>
                            <th class="py-3.5 px-4">{{ $key === 'expired' ? 'موبایل' : 'شرکت' }}</th>
                            <th class="py-3.5 px-4">نام نرم‌افزار</th>
                            @if ($key === 'expired')
                                <th class="py-3.5 px-4">تاریخ اتمام پشتیبانی</th>
                            @endif
                            <th class="py-3.5 px-5 text-left">عملیات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dx-border text-xs">
                        @foreach ($rows as $row)
                            @php($expiry = Fa::jalali($row->support_expires_at))
                            <tr data-filter-item data-search="{{ $row->user->name }} {{ $row->user->company_name }} {{ $row->user->mobile }} {{ Fa::digits((string) $row->user->mobile) }} {{ $row->product->name }} {{ $key === 'expired' ? $expiry : '' }}" class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 px-5 font-bold text-dx-ink">{{ $row->user->name }}</td>
                                @if ($key === 'expired')
                                    <td class="py-4 px-4 text-dx-muted whitespace-nowrap tabular-nums"><span dir="ltr">{{ Fa::digits((string) $row->user->mobile) }}</span></td>
                                @else
                                    <td class="py-4 px-4 text-dx-muted">{{ $row->user->company_name ?: '—' }}</td>
                                @endif
                                <td class="py-4 px-4 font-semibold text-dx-ink">{{ $row->product->name }}</td>
                                @if ($key === 'expired')
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 font-bold text-[11px] tabular-nums">{{ $expiry }}</span>
                                    </td>
                                @endif
                                <td class="py-4 px-5 text-left whitespace-nowrap">
                                    <a href="{{ route('admin.users.index', ['q' => $row->user->mobile]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-[11px] font-bold text-dx-navy transition-colors">
                                        <x-icon name="group" class="text-[15px] text-dx-orange" />
                                        <span>مشاهده کاربر</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach

                        @if (! $rows->count())
                            <tr>
                                <td colspan="5" class="p-8 text-center text-xs text-dx-muted">موردی برای نمایش وجود ندارد.</td>
                            </tr>
                        @endif

                        <tr data-filter-empty hidden>
                            <td colspan="5" class="p-8 text-center text-xs text-dx-muted">موردی با این جستجو یافت نشد.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach

@endsection
