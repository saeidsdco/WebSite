@php
    use App\Models\PromoSetting;

    // $promo: تنظیمات نوار (پیش‌فرض: تنظیمات فعلی سایت) · $preview: پیش‌نمایش زنده‌ی صفحه‌ی «تبلیغات و تخفیفات» (همه‌ی بخش‌ها رندر و با JS پنهان/پیدا می‌شوند)
    $promo ??= PromoSetting::current();
    $preview ??= false;
    [$ribbonTop, $ribbonBottom] = PromoSetting::RIBBONS[$promo->ribbon_color] ?? PromoSetting::RIBBONS['red'];
    $badge = trim((string) $promo->badge_text);
    $before = trim((string) $promo->before_text);
    $after = trim((string) $promo->after_text);
    $phones = trim((string) $promo->phones_text);
    $gradient = $preview ? 'promo-ribbon-preview' : 'promo-ribbon';
    $part = fn (string $name, bool $empty) => $preview ? 'data-promo-preview="'.$name.'"'.($empty ? ' hidden' : '') : '';
@endphp

@if ($preview || $promo->enabled)
    {{-- بنر تخفیف بالای سایت (با روبان آویزان) --}}
    <div {!! $part('banner', ! $promo->enabled) !!} class="relative z-40 bg-dx-surface border-b border-dx-border">
        <div class="max-w-[1200px] mx-auto px-4 md:px-6 h-11 flex items-center justify-between text-xs gap-2">
            <div class="flex items-center gap-2.5 text-dx-ink font-semibold">
                <x-icon :name="$badge !== '' ? 'local_offer' : 'campaign'" class="text-dx-orange text-[17px]" />

                @if ($preview || $before !== '')
                    <span {!! $part('before', $before === '') !!}>{{ $before }}</span>
                @endif

                @if ($preview || $badge !== '')
                    <span {!! $part('badge', $badge === '') !!} class="relative inline-flex items-center justify-center w-14 h-11 shrink-0" style="filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.35));">
                        <span class="absolute top-0 inset-x-0 h-14 flex items-center justify-center pb-2.5">
                            <svg viewBox="0 0 56 56" class="absolute inset-0 w-full h-full" preserveAspectRatio="none" aria-hidden="true">
                                <defs>
                                    <linearGradient id="{{ $gradient }}" x1="0" y1="0" x2="0" y2="1">
                                        <stop data-promo-stop="top" offset="0%" stop-color="{{ $ribbonTop }}"/>
                                        <stop data-promo-stop="bottom" offset="100%" stop-color="{{ $ribbonBottom }}"/>
                                    </linearGradient>
                                </defs>
                                <polygon points="0,0 56,0 56,56 28,44 0,56" fill="url(#{{ $gradient }})"/>
                                <polyline points="3.5,0 3.5,51.2 28,40.5 52.5,51.2 52.5,0" fill="none" stroke="#FCD34D" stroke-width="1.5" stroke-dasharray="3.5 2.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span data-promo-text class="relative z-10 text-white font-extrabold text-base tracking-tight tabular-nums">{{ $badge }}</span>
                        </span>
                    </span>
                @endif

                @if ($preview || $after !== '')
                    <span {!! $part('after', $after === '') !!}>{{ $after }}</span>
                @endif
            </div>

            @if ($preview || $phones !== '')
                <div {!! $part('phones', $phones === '') !!} class="hidden md:flex items-center gap-2 text-dx-muted">
                    <x-icon name="call" class="text-dx-orange text-[16px]" />
                    <span data-promo-text class="font-body font-medium text-dx-ink tabular-nums" dir="ltr">{{ $phones }}</span>
                </div>
            @endif
        </div>
    </div>
@endif
