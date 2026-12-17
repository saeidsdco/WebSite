{{--
    ورودی تگ (گروه) چندتایی برای فرم‌های پنل؛ JS: initTagInputs().
    هر تگ به شکل یک input مخفی با نام {{ name }}[] ارسال می‌شود؛ نام تازه در سرور تگ جدید می‌شود (HasTags::syncTags).
    پارامترها: name, label, suggestions (نام تگ‌های موجود همان بخش), value (نام‌های انتخاب‌شده), placeholder.
    در پنجره‌ی فرم: دکمه‌ی بازکننده فهرست فعلی را در data-<name> (JSON) می‌دهد، مثلاً data-tags='["نصب"]'.
--}}
@props(['name' => 'tags', 'label' => 'گروه‌ها', 'id' => null, 'suggestions' => [], 'value' => [], 'placeholder' => 'نام گروه را بنویسید و Enter بزنید'])
@php
    use App\Models\Tag;

    $id ??= $name;
    $error = $errors->first($name) ?: $errors->first($name.'.*');
    $selected = array_values(array_filter((array) old($name, $value), 'is_string'));
    $json = fn ($list) => json_encode(array_values((array) $list), JSON_UNESCAPED_UNICODE);
@endphp
<div data-tag-input data-name="{{ $name }}" data-max="{{ Tag::MAX_PER_ITEM }}" data-max-length="{{ Tag::MAX_LENGTH }}" data-initial="{{ $json($selected) }}" {{ $attributes->class(['flex flex-col gap-1.5']) }}>
    <label for="{{ $id }}" class="text-xs font-bold text-dx-ink">{{ $label }}</label>

    <div data-tag-box @if ($error) aria-invalid="true" @endif class="w-full rounded-xl border border-dx-border bg-white px-2.5 py-2 flex flex-wrap items-center gap-1.5 cursor-text focus-within:border-dx-orange focus-within:ring-1 focus-within:ring-dx-orange aria-invalid:border-red-600 aria-invalid:bg-red-50/70">
        <template>
            <span data-tag class="inline-flex items-center gap-1 pr-2.5 pl-1 py-1 rounded-lg bg-orange-50 border border-orange-200 text-xs font-bold text-dx-ink">
                <span data-tag-label></span>
                <input type="hidden">
                <button type="button" data-tag-remove class="p-0.5 rounded-md text-dx-muted hover:text-red-600 hover:bg-red-50">
                    <x-icon name="close" class="text-[14px]" />
                </button>
            </span>
        </template>
        <input id="{{ $id }}" type="text" data-tag-text autocomplete="off" maxlength="{{ Tag::MAX_LENGTH }}" placeholder="{{ $placeholder }}" @if ($error) aria-describedby="{{ $id }}-error" @endif class="flex-1 min-w-40 border-0 bg-transparent p-1 text-sm text-dx-ink focus:ring-0">
    </div>

    @if ($error)
        <p id="{{ $id }}-error" class="text-[11px] font-semibold text-red-700">{{ $error }}</p>
    @endif

    <div data-tag-suggestions class="flex flex-wrap items-center gap-1.5 {{ count($suggestions) ? '' : 'hidden' }}">
        <span class="text-[11px] text-dx-muted">گروه‌های موجود:</span>
        @foreach ($suggestions as $suggestion)
            <button type="button" data-tag-suggest="{{ $suggestion }}" class="px-2.5 py-1 rounded-lg border border-dx-border bg-dx-surface-alt hover:border-dx-orange hover:text-dx-orange text-[11px] font-semibold text-dx-muted transition-colors">{{ $suggestion }}</button>
        @endforeach
    </div>
    <p class="text-[11px] text-dx-muted leading-relaxed">می‌توانید چند گروه وارد کنید. نام تازه، گروه جدید می‌سازد.</p>
</div>
