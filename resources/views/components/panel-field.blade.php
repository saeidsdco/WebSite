{{-- فیلد فرم‌های پنل (الگوی صفحه «تنظیمات حساب»)؛ خطا با $errors->first($name) --}}
@props(['name', 'label', 'type' => 'text', 'id' => null, 'ltr' => false, 'mono' => false, 'digits' => false, 'readonly' => false, 'value' => null, 'help' => null, 'wide' => false])
@php
    $id ??= $name;
    $error = $errors->first($name);
    $display = $type === 'password' ? null : old($name, $value);
    if ($digits && $display !== null) {
        $display = \App\Support\Fa::digits($display);
    }
@endphp
<div @class(['flex flex-col gap-1.5', 'md:col-span-2' => $wide])>
    <div class="flex items-center justify-between gap-2">
        <label for="{{ $id }}" class="text-xs font-bold text-dx-ink">{{ $label }}</label>
        @isset($badge){{ $badge }}@endisset
    </div>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ $display }}" @endif
        @if ($ltr) dir="ltr" @endif
        @if ($readonly) readonly tabindex="-1" @endif
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->class([
            'w-full rounded-xl border px-3.5 py-2.5 text-sm',
            'text-left' => $ltr,
            'font-mono' => $mono,
            'tabular-nums' => $digits,
            'bg-dx-surface-alt text-dx-muted cursor-not-allowed border-dx-border' => $readonly,
            'bg-white text-dx-ink border-dx-border focus:border-dx-orange focus:ring-dx-orange' => ! $readonly && ! $error,
            'bg-red-50/70 text-dx-ink border-red-600 focus:border-red-600 focus:ring-red-500/30' => ! $readonly && $error,
        ]) }}>
    @if ($error)
        <p id="{{ $id }}-error" class="text-[11px] font-semibold text-red-700 flex items-center gap-1">
            <x-icon name="error" class="text-[14px]" />
            <span>{{ $error }}</span>
        </p>
    @elseif ($help)
        <p class="text-[11px] text-dx-muted">{{ $help }}</p>
    @endif
</div>
