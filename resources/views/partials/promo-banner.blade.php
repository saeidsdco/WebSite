@php
    $promo = config('site.promo');
    $ribbons = [
        'red' => ['#DC2626', '#B91C1C'],
        'orange' => ['#EA580C', '#B83E00'],
        'emerald' => ['#059669', '#047857'],
    ];
    [$ribbonTop, $ribbonBottom] = $ribbons[$promo['ribbon_color'] ?? 'red'] ?? $ribbons['red'];
    $badge = trim($promo['badge_text'] ?? '');
    $before = trim($promo['before_text'] ?? '');
    $after = trim($promo['after_text'] ?? '');
    $showPhones = ($promo['show_phones'] ?? true) && filled(config('site.contact.phones_text'));
@endphp

@if ($promo['enabled'] ?? false)
    {{-- بنر تخفیف بالای سایت (با روبان آویزان) --}}
    <div class="relative z-40 bg-dx-surface border-b border-dx-border">
        <div class="max-w-[1200px] mx-auto px-4 md:px-6 h-11 flex items-center justify-between text-xs gap-2">
            <div class="flex items-center gap-2.5 text-dx-ink font-semibold">
                <x-icon :name="$badge !== '' ? 'local_offer' : 'campaign'" class="text-dx-orange text-[17px]" />

                @if ($before !== '')
                    <span>{{ $before }}</span>
                @endif

                @if ($badge !== '')
                    <span class="relative inline-flex items-center justify-center w-14 h-11 shrink-0" style="filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.35));">
                        <span class="absolute top-0 inset-x-0 h-14 flex items-center justify-center pb-2.5">
                            <svg viewBox="0 0 56 56" class="absolute inset-0 w-full h-full" preserveAspectRatio="none" aria-hidden="true">
                                <defs>
                                    <linearGradient id="promo-ribbon" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="{{ $ribbonTop }}"/>
                                        <stop offset="100%" stop-color="{{ $ribbonBottom }}"/>
                                    </linearGradient>
                                </defs>
                                <polygon points="0,0 56,0 56,56 28,44 0,56" fill="url(#promo-ribbon)"/>
                                <polyline points="3.5,0 3.5,51.2 28,40.5 52.5,51.2 52.5,0" fill="none" stroke="#FCD34D" stroke-width="1.5" stroke-dasharray="3.5 2.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span class="relative z-10 text-white font-extrabold text-base tracking-tight tabular-nums">{{ $badge }}</span>
                        </span>
                    </span>
                @endif

                @if ($after !== '')
                    <span>{{ $after }}</span>
                @endif
            </div>

            @if ($showPhones)
                <div class="hidden md:flex items-center gap-2 text-dx-muted">
                    <x-icon name="call" class="text-dx-orange text-[16px]" />
                    <span class="font-body font-medium text-dx-ink tabular-nums" dir="ltr">{{ config('site.contact.phones_text') }}</span>
                </div>
            @endif
        </div>
    </div>
@endif
