{{-- فیلد متنی فرم‌های ورود/ثبت‌نام با حالت خطا (الگوی Stitch: وضعیت‌های اعتبارسنجی) --}}
@props(['name', 'label', 'icon', 'type' => 'text', 'id' => null, 'ltr' => false, 'mono' => false, 'digits' => false, 'toggle' => false, 'optional' => false, 'value' => null, 'hideError' => false])
@php
    $id ??= $name;
    $error = $hideError ? null : $errors->first($name);
    $isPassword = $type === 'password';
@endphp
<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-xs font-bold text-dx-ink">
        {{ $label }}
        @if ($optional)<span class="text-dx-muted font-normal">(اختیاری)</span>@endif
    </label>
    @isset($aside){{ $aside }}@endisset
    <div class="relative">
        <x-icon :name="$icon" class="{{ $error ? 'text-red-600' : 'text-dx-muted' }} text-[19px] absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @unless ($isPassword) value="{{ $value ?? old($name) }}" @endunless
            @if ($ltr) dir="ltr" @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->class([
                'w-full pr-10 py-3 rounded-xl border text-sm text-dx-ink placeholder:text-dx-muted/70 focus:bg-dx-surface',
                'pl-11' => $toggle,
                'pl-4' => ! $toggle,
                'font-mono tabular-nums' => $mono,
                'tabular-nums' => $digits,
                'text-left' => $ltr,
                'bg-red-50/70 border-red-600 focus:border-red-600 focus:ring-2 focus:ring-red-500/20' => $error,
                'bg-dx-surface-alt border-dx-border focus:border-dx-orange focus:ring-2 focus:ring-dx-orange/20' => ! $error,
            ]) }}>
        @if ($toggle)
            <button type="button" data-toggle-password="{{ $id }}" aria-label="نمایش رمز عبور" aria-pressed="false" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-dx-muted hover:text-dx-ink p-1.5 rounded-md">
                <x-icon name="visibility" data-eye="show" class="text-[19px]" />
                <x-icon name="visibility_off" data-eye="hide" class="hidden text-[19px]" />
            </button>
        @endif
    </div>
    @if ($error)
        <p id="{{ $id }}-error" class="flex items-center gap-1.5 text-xs font-semibold text-red-700">
            <x-icon name="cancel" class="text-[15px]" />
            <span>{{ $error }}</span>
        </p>
    @elseif (isset($help))
        <span class="text-xs text-dx-muted">{{ $help }}</span>
    @endif
</div>
