@php
    $linkBase = 'flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm';
    $linkActive = 'bg-dx-orange text-white font-bold shadow-sm';
    $linkIdle = 'text-slate-300 hover:bg-white/5 hover:text-white font-medium';
    $adminBase = 'flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs';
    $adminActive = 'bg-emerald-500/15 text-emerald-300 font-bold';
    $adminIdle = 'text-slate-300 hover:bg-white/5 hover:text-white font-medium';
    $soon = 'این بخش به‌زودی فعال می‌شود.';
@endphp

{{-- پس‌زمینه‌ی تیره‌ی منوی موبایل --}}
<div id="portal-sidebar-backdrop" data-panel-backdrop class="hidden fixed inset-0 z-30 bg-dx-obsidian/60 backdrop-blur-sm lg:hidden"></div>

<aside id="portal-sidebar" aria-label="منوی پنل" class="w-64 shrink-0 bg-dx-obsidian text-white border-l border-white/10 hidden lg:flex lg:fixed lg:top-0 lg:right-0 lg:bottom-0 lg:z-30 flex-col justify-between">
    <div class="flex flex-col flex-1 min-h-0">
        <div class="h-16 px-5 flex items-center gap-3 border-b border-white/10 shrink-0">
            <img src="{{ asset('images/sigma-plus-emblem.webp') }}" alt="" width="36" height="36" class="w-9 h-9 object-contain shrink-0">
            <div class="flex flex-col">
                <span class="font-headline text-sm font-extrabold text-white leading-tight">سیگما پلاس</span>
                <span class="text-[11px] text-slate-400">پورتال مشتریان بردیا سیستم</span>
            </div>
            <button type="button" data-panel-close aria-label="بستن منو" class="lg:hidden mr-auto w-8 h-8 rounded-lg bg-white/10 hover:bg-white/15 text-slate-300 hover:text-white flex items-center justify-center shrink-0 cursor-pointer">
                <x-icon name="close" class="text-[18px]" />
            </button>
        </div>

        <nav aria-label="منوی پنل کاربری" class="p-3.5 flex-1 overflow-y-auto flex flex-col gap-1">
            @php
                $panelUser = auth()->user();
                $canCustomer = $panelUser?->canAccessCustomerSections() ?? false;
                $answeredTickets = $canCustomer ? $panelUser->tickets()->where('status', 'answered')->count() : 0;
            @endphp
            @foreach (config('panel.menu') as $item)
                @continue(! empty($item['requires_product']) && ! $canCustomer)
                @php
                    $active = ! empty($item['route']) && request()->routeIs($item['route'], preg_replace('/\.index$/', '.*', $item['route']));
                    $badge = ($item['badge'] ?? null) === 'tickets' && $answeredTickets > 0
                        ? \App\Support\Fa::digits($answeredTickets)
                        : null;
                @endphp
                <a href="{{ ! empty($item['route']) ? route($item['route']) : '#' }}" @if (empty($item['route'])) data-toast="{{ $soon }}" @endif @if ($active) aria-current="page" @endif class="{{ $linkBase }} {{ $active ? $linkActive : $linkIdle }}">
                    <span class="flex items-center gap-3">
                        <x-icon :name="$item['icon']" class="text-[19px]" />
                        <span>{{ $item['label'] }}</span>
                    </span>
                    @if ($badge)
                        <span class="px-2 py-0.5 rounded-full bg-dx-orange text-white text-[10px] font-bold tabular-nums">{{ $badge }}</span>
                    @endif
                </a>
            @endforeach

            {{-- بخش مدیریت: فقط برای کاربر مجاز (Gate «admin») --}}
            @can('admin')
                <div class="my-1.5 border-t border-white/10"></div>

                <details data-accordion open data-open class="group">
                    <summary class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-slate-200 hover:bg-white/5 hover:text-white text-sm font-semibold cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                        <span class="flex items-center gap-3">
                            <x-icon name="admin_panel_settings" class="text-[19px] text-emerald-400" />
                            <span>مدیریت</span>
                        </span>
                        <span class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 text-[10px] font-bold">{{ $panelUser->isAdmin() ? 'مدیر' : 'پشتیبان' }}</span>
                            <x-icon name="expand_less" class="text-[17px] text-slate-400 transition-transform duration-300 rotate-180 group-data-open:rotate-0" />
                        </span>
                    </summary>

                    <div data-accordion-content class="mr-4 pr-3 mt-1 border-r border-emerald-500/30 flex flex-col gap-0.5">
                        @foreach (config('panel.admin_menu') as $item)
                            @continue(! $panelUser->isAdmin() && in_array($item['route'] ?? '', ['admin.products.index', 'admin.users.index', 'admin.promo.index', 'admin.reports.index', 'admin.releases.index', 'admin.sms.index', 'admin.other-software.index'], true))
                            @php($active = ! empty($item['route']) && request()->routeIs($item['route'], preg_replace('/\.index$/', '.*', $item['route'])))
                            <a href="{{ ! empty($item['route']) ? route($item['route']) : '#' }}" @if (empty($item['route'])) data-toast="{{ $soon }}" @endif @if ($active) aria-current="page" @endif class="{{ $adminBase }} {{ $active ? $adminActive : $adminIdle }}">
                                <x-icon :name="$item['icon']" class="text-[17px]" />
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </details>
            @endcan
        </nav>
    </div>

    <div class="p-3.5 border-t border-white/10 flex flex-col gap-2.5 shrink-0">
        <div class="p-3.5 rounded-xl bg-white/5 border border-white/10 flex flex-col gap-1.5">
            <div class="flex items-center gap-2 text-xs font-bold text-white">
                <x-icon name="call" class="text-dx-orange-bright text-[17px]" />
                <span>پشتیبانی مستقیم</span>
            </div>
            <a href="tel:{{ config('site.contact.mobile') }}" class="font-body text-xs font-semibold text-slate-300 hover:text-white tabular-nums" dir="ltr">{{ config('site.contact.mobile_display') }}</a>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-slate-300 hover:bg-white/5 hover:text-white text-xs font-semibold cursor-pointer">
                <x-icon name="logout" class="text-[18px]" />
                <span>خروج از حساب کاربری</span>
            </button>
        </form>
    </div>
</aside>
