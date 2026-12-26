@extends('layouts.panel')

@section('title', 'مدیریت متن‌های آماده پاسخ — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'مدیریت متن‌های آماده پاسخ')
@section('panel_subtitle', 'افزودن، ویرایش و حذف پاسخ‌های آماده برای گفتگو با مشتریان')

@section('content')
    @php
        use App\Support\Fa;

        $fa = fn ($value) => Fa::digits($value);
        $reopen = $errors->hasAny(['subject', 'template_text']);
        $editingId = old('editing_id');
        $editing = $editingId ? $templates->firstWhere('id', (int) $editingId) : null;
        $formAction = $editing ? route('admin.tickets.templates.update', $editing) : route('admin.tickets.templates.store');
        $inputClass = 'w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs text-dx-ink focus:border-emerald-600 focus:ring-emerald-600 aria-invalid:border-red-600 aria-invalid:bg-red-50/70';
    @endphp

    <div class="flex flex-col gap-5">
        <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs p-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center">
                    <x-icon name="quickreply" class="text-[21px]" />
                </span>
                <div class="flex flex-col gap-1">
                    <h2 class="font-headline text-sm font-extrabold text-dx-ink">پاسخ‌های آماده‌ی پشتیبانی</h2>
                    <p class="text-[11px] text-dx-muted">موضوع به‌صورت دکمه در صفحه گفتگو نمایش داده می‌شود و با انتخاب آن، متن در کادر پاسخ قرار می‌گیرد.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.tickets.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface-alt hover:bg-slate-100 text-xs font-bold text-dx-ink transition-colors">
                    <x-icon name="arrow_forward" class="text-[16px]" />
                    <span>بازگشت به تیکت‌ها</span>
                </a>
                <button type="button" data-form-dialog-open="ticket-template-dialog" data-action="{{ route('admin.tickets.templates.store') }}" data-method="POST" data-dialog-title="افزودن متن آماده" data-submit-label="ذخیره متن آماده" data-field-subject="" data-field-template_text="" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                    <x-icon name="add_circle" class="text-[18px]" />
                    <span>افزودن متن آماده</span>
                </button>
            </div>
        </section>

        <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
            <div class="p-5 border-b border-dx-border flex items-center justify-between gap-3">
                <h2 class="font-headline text-sm font-extrabold text-dx-ink">فهرست متن‌های آماده</h2>
                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-dx-muted text-[11px] font-bold">{{ $fa($templates->count()) }} مورد</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-right border-collapse">
                    <thead>
                        <tr class="bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                            <th class="py-3.5 px-5 w-1/4">موضوع</th>
                            <th class="py-3.5 px-4">متن آماده</th>
                            <th class="py-3.5 px-5 text-left w-28">عملیات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dx-border text-xs">
                        @foreach ($templates as $template)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 px-5 align-top">
                                    <span class="font-bold text-dx-ink leading-6">{{ $template->subject }}</span>
                                </td>
                                <td class="py-4 px-4 align-top">
                                    <p class="max-w-3xl text-[11px] text-dx-muted leading-7 whitespace-pre-line break-words">{{ $template->template_text }}</p>
                                </td>
                                <td class="py-4 px-5 text-left align-top whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" aria-label="ویرایش {{ $template->subject }}" title="ویرایش" data-form-dialog-open="ticket-template-dialog" data-action="{{ route('admin.tickets.templates.update', $template) }}" data-method="PUT" data-editing-id="{{ $template->id }}" data-dialog-title="ویرایش متن آماده" data-submit-label="ذخیره تغییرات" data-field-subject="{{ $template->subject }}" data-field-template_text="{{ $template->template_text }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-navy transition-colors">
                                            <x-icon name="edit" class="text-[16px]" />
                                        </button>
                                        <button type="button" aria-label="حذف {{ $template->subject }}" title="حذف" data-form-dialog-open="delete-dialog" data-action="{{ route('admin.tickets.templates.destroy', $template) }}" data-method="DELETE" data-name="{{ $template->subject }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-red-200 bg-red-50/60 hover:bg-red-100 text-red-600 transition-colors">
                                            <x-icon name="delete" class="text-[16px]" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach

                        @if (! $templates->count())
                            <tr>
                                <td colspan="3" class="p-8 text-center text-xs text-dx-muted">هنوز متن آماده‌ای ثبت نشده است. روی دکمه «افزودن متن آماده» کلیک کنید.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- پنجره‌ی افزودن / ویرایش متن آماده --}}
    <dialog id="ticket-template-dialog" aria-labelledby="ticket-template-dialog-title" @if ($reopen) data-auto-open @endif class="m-auto w-[calc(100%-2rem)] max-w-2xl p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <div class="flex flex-col max-h-[92dvh]">
            <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/60 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-icon name="quickreply" class="text-[19px]" />
                    </div>
                    <div class="flex flex-col min-w-0">
                        <h3 id="ticket-template-dialog-title" data-dialog-title class="font-headline text-sm font-extrabold text-dx-ink">{{ $editing ? 'ویرایش متن آماده' : 'افزودن متن آماده' }}</h3>
                        <span class="text-[11px] text-dx-muted">موضوع و متن پاسخ را وارد کنید.</span>
                    </div>
                </div>
                <button type="button" data-close-dialog aria-label="بستن پنجره" class="p-1.5 rounded-lg text-dx-muted hover:text-dx-ink hover:bg-slate-200/70">
                    <x-icon name="close" class="text-[20px]" />
                </button>
            </div>

            <form method="POST" action="{{ $formAction }}" class="p-6 flex flex-col gap-4 overflow-y-auto">
                @csrf
                <input type="hidden" name="_method" value="{{ $editing ? 'PUT' : 'POST' }}" @if (! $editing) disabled @endif>
                <input type="hidden" name="_dialog" value="ticket-template">
                <input type="hidden" name="editing_id" value="{{ $editing?->id }}">

                @if ($reopen)
                    <x-form-alert type="error">
                        @foreach (collect($errors->all())->unique() as $message)
                            <span class="block">{{ $message }}</span>
                        @endforeach
                    </x-form-alert>
                @endif

                <div class="flex flex-col gap-1.5">
                    <label for="ticket-template-subject" class="text-xs font-bold text-dx-ink">موضوع <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="ticket-template-subject" name="subject" type="text" required maxlength="150" value="{{ old('subject', $editing?->subject) }}" placeholder="مثلاً: درخواست اطلاعات بیشتر" @error('subject') aria-invalid="true" @enderror class="{{ $inputClass }}">
                    @error('subject')<p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="ticket-template-text" class="text-xs font-bold text-dx-ink">متن آماده <span class="text-red-600" aria-hidden="true">*</span></label>
                    <textarea id="ticket-template-text" name="template_text" rows="7" maxlength="10000" required placeholder="متن کامل پاسخ آماده را بنویسید..." @error('template_text') aria-invalid="true" @enderror class="{{ $inputClass }} leading-7 resize-y">{{ old('template_text', $editing?->template_text) }}</textarea>
                    @error('template_text')<p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-dx-border">
                    <button type="button" data-close-dialog class="px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-dx-ink text-xs font-bold transition-colors">انصراف</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                        <x-icon name="save" class="text-[17px]" />
                        <span data-submit-label>{{ $editing ? 'ذخیره تغییرات' : 'ذخیره متن آماده' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    @include('admin.partials.delete-dialog', ['title' => 'حذف متن آماده', 'note' => 'این متن از فهرست پاسخ‌های آماده حذف می‌شود و قابل بازگشت نیست.'])
@endsection
