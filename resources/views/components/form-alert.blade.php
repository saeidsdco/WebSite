{{-- پیام خطا/موفقیت سطح فرم (الگوی صفحه «وضعیت‌های هشدار و اعتبارسنجی») --}}
@props(['type' => 'error', 'title' => null])
@php
    $styles = [
        'error' => ['bg-red-50 border-red-200 text-red-900', 'text-red-600', 'error', 'alert'],
        'success' => ['bg-emerald-50 border-emerald-200 text-emerald-950', 'text-emerald-600', 'check_circle', 'status'],
        'info' => ['bg-sky-50 border-sky-200 text-sky-950', 'text-sky-600', 'info', 'note'],
    ][$type];
@endphp
<div role="{{ $styles[3] }}" class="flex items-start gap-3 p-3.5 rounded-xl border {{ $styles[0] }}">
    <x-icon :name="$styles[2]" class="{{ $styles[1] }} text-[20px] mt-0.5" />
    <div class="flex-1 flex flex-col gap-0.5 text-xs">
        @if ($title)
            <span class="font-extrabold">{{ $title }}</span>
        @endif
        <span>{{ $slot }}</span>
    </div>
</div>
