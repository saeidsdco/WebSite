{{-- نشانگر دو مرحله ثبت‌نام --}}
@php
    $done = 'bg-emerald-50 border-emerald-200 text-emerald-700 font-bold';
    $current = 'bg-orange-50 border-orange-200 text-dx-orange font-bold';
    $todo = 'bg-dx-surface-alt border-dx-border text-dx-muted font-semibold';
@endphp
<ol class="grid grid-cols-2 gap-2 pt-2" aria-label="مراحل ثبت‌نام">
    @foreach (['اطلاعات ثبت‌نام', 'تایید پیامکی موبایل'] as $i => $label)
        @php($state = $i + 1 < $step ? 'done' : ($i + 1 === $step ? 'current' : 'todo'))
        <li @if ($state === 'current') aria-current="step" @endif class="flex items-center gap-2 px-3 py-2 rounded-xl border text-xs {{ $$state }}">
            <span class="w-5 h-5 rounded-full font-mono text-[11px] flex items-center justify-center shrink-0 {{ $state === 'done' ? 'bg-emerald-600 text-white' : ($state === 'current' ? 'bg-dx-orange text-white' : 'bg-slate-200 text-dx-muted') }}">{{ \App\Support\Fa::digits($i + 1) }}</span>
            <span>{{ $label }}</span>
        </li>
    @endforeach
</ol>
