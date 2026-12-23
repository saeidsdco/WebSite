@extends('layouts.panel')

@php
    use App\Support\Fa;

    $fa = fn ($n) => Fa::digits($n);
    $active = $sessions->where('is_active', true)->count();
    $segment = 'px-3 py-1.5 rounded-lg text-xs whitespace-nowrap transition-colors aria-pressed:bg-dx-surface aria-pressed:text-dx-ink aria-pressed:shadow-xs aria-pressed:font-bold aria-[pressed=false]:text-dx-muted aria-[pressed=false]:hover:text-dx-ink aria-[pressed=false]:font-semibold';
@endphp

@section('title', 'نشست‌های محصول — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'نشست‌های محصول')
@section('panel_subtitle', $product->name.' — '.$user->name)

@section('content')

    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-11 h-11 rounded-xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center shrink-0">
                <x-icon name="devices" class="text-[22px]" />
            </div>
            <div class="flex flex-col gap-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-headline text-base font-extrabold text-dx-ink">{{ $product->name }}</h2>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold whitespace-nowrap">{{ $fa($active) }} نشست فعال از {{ $fa($userProduct->install_limit) }} نصب مجاز</span>
                </div>
                <span class="text-xs text-dx-muted">کاربر: <span class="font-bold text-dx-ink">{{ $user->name }}</span>@if ($user->company_name) • شرکت: <span class="font-bold text-dx-ink">{{ $user->company_name }}</span>@endif</span>
            </div>
        </div>
        <a href="{{ route('admin.users.products', $user) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface-alt hover:bg-slate-100 text-xs font-bold text-dx-ink transition-colors whitespace-nowrap self-start md:self-auto">
            <x-icon name="arrow_forward" class="text-[16px]" />
            <span>بازگشت به محصولات کاربر</span>
        </a>
    </section>

    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-2.5">
                <h2 class="font-headline text-base font-extrabold text-dx-ink whitespace-nowrap">لیست نشست‌ها</h2>
                <span data-filter-count data-unit="نشست" class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($sessions->count()) }} نشست</span>
            </div>
            <div class="flex flex-wrap items-center lg:justify-end gap-3">
                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-dx-surface-alt border border-dx-border" role="group" aria-label="فیلتر وضعیت نشست">
                    @foreach (['all' => 'همه', 'active' => 'فعال', 'inactive' => 'غیرفعال'] as $value => $label)
                        <button type="button" data-filter-btn data-filter-value="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="{{ $segment }}">{{ $label }}</button>
                    @endforeach
                </div>
                <div class="relative w-full sm:w-72">
                    <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-filter-search type="search" autocomplete="off" aria-label="جستجوی نشست" placeholder="جستجوی API Key، سیستم، کامپیوتر، یوزر یا نسخه..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted whitespace-nowrap">
                        <th class="py-3.5 px-5">API Key</th>
                        <th class="py-3.5 px-4">شناسه سیستم</th>
                        <th class="py-3.5 px-4">وضعیت</th>
                        <th class="py-3.5 px-4">تاریخ ثبت</th>
                        <th class="py-3.5 px-4">نام کامپیوتر</th>
                        <th class="py-3.5 px-4">نام یوزر</th>
                        <th class="py-3.5 px-4">آخرین ورود</th>
                        <th class="py-3.5 px-4">نسخه</th>
                        <th class="py-3.5 px-4">تعداد ورود</th>
                        <th class="py-3.5 px-5 text-left">حذف</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dx-border text-xs">
                    @foreach ($sessions as $session)
                        <tr data-filter-item data-filter-category="{{ $session->is_active ? 'active' : 'inactive' }}" data-search="{{ $session->api_key }} {{ $session->system_id }} {{ $session->computer_name }} {{ $session->username }} {{ $session->version }} {{ $fa((string) $session->version) }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-4 px-5"><span dir="ltr" class="font-mono text-[11px] text-dx-ink break-all">{{ $session->api_key }}</span></td>
                            <td class="py-4 px-4"><span dir="ltr" class="font-mono text-[11px] text-dx-muted break-all">{{ $session->system_id }}</span></td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <form method="POST" action="{{ route('admin.users.sessions.toggle', $session) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" aria-pressed="{{ $session->is_active ? 'true' : 'false' }}" title="{{ $session->is_active ? 'غیرفعال کردن نشست' : 'فعال کردن نشست' }}" class="px-2.5 py-1 rounded-full border font-bold text-[11px] transition-colors {{ $session->is_active ? 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100' : 'bg-rose-50 border-rose-200 text-rose-700 hover:bg-rose-100' }}">{{ $session->is_active ? 'فعال' : 'غیرفعال' }}</button>
                                </form>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap tabular-nums text-dx-muted">{{ Fa::jalali($session->created_at) }}</td>
                            <td class="py-4 px-4 font-semibold text-dx-ink"><span dir="ltr">{{ $session->computer_name ?: '—' }}</span></td>
                            <td class="py-4 px-4 text-dx-ink"><span dir="ltr">{{ $session->username ?: '—' }}</span></td>
                            <td class="py-4 px-4 whitespace-nowrap tabular-nums text-dx-muted">{{ Fa::jalali($session->last_login_at, true) }}</td>
                            <td class="py-4 px-4 whitespace-nowrap tabular-nums"><span dir="ltr">{{ $session->version ? $fa($session->version) : '—' }}</span></td>
                            <td class="py-4 px-4 whitespace-nowrap tabular-nums font-semibold text-dx-ink">{{ $fa($session->login_count) }}</td>
                            <td class="py-4 px-5 text-left whitespace-nowrap">
                                <button type="button" aria-label="حذف نشست" title="حذف" data-form-dialog-open="delete-dialog" data-action="{{ route('admin.users.sessions.destroy', $session) }}" data-method="DELETE" data-name="نشست {{ $session->computer_name ?: $session->system_id }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-red-200 bg-red-50/60 hover:bg-red-100 text-red-600 transition-colors">
                                    <x-icon name="delete" class="text-[16px]" />
                                </button>
                            </td>
                        </tr>
                    @endforeach

                    @if (! $sessions->count())
                        <tr>
                            <td colspan="10" class="p-8 text-center text-xs text-dx-muted">هنوز نشستی برای این محصول ثبت نشده است. نشست‌ها با اولین ورود نرم‌افزار روی هر سیستم ثبت می‌شوند.</td>
                        </tr>
                    @endif

                    <tr data-filter-empty hidden>
                        <td colspan="10" class="p-8 text-center text-xs text-dx-muted">نشستی با این مشخصات یافت نشد.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    @include('admin.partials.delete-dialog', ['title' => 'حذف نشست', 'note' => 'این عملیات قابل بازگشت نیست.'])

@endsection
