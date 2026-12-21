@extends('layouts.panel')

@section('title', 'معرفی سوالات متداول — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'معرفی سوالات متداول')
@section('panel_subtitle', 'مدیریت پرسش‌ها، پاسخ‌ها و فایل‌های کمکی رفع مشکل')

@section('content')

    @php
        use App\Models\FaqFile;
        use App\Support\RichText;

        $fa = fn ($n) => \App\Support\Fa::digits($n);
        $tagNames = $tags->pluck('name')->all();
        $fileJson = fn ($files) => json_encode($files, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $tagJson = fn ($names) => json_encode(array_values($names), JSON_UNESCAPED_UNICODE);

        // پنجره‌ی افزودن/ویرایش بعد از خطای اعتبارسنجی با همان مقدارها دوباره باز می‌شود
        $fileErrors = collect($errors->getMessages())->filter(fn ($m, $key) => str_starts_with($key, 'files'))->flatten()->unique()->values();
        $reopen = $errors->hasAny(['tags', 'tags.*', 'question', 'answer']) || $fileErrors->isNotEmpty();
        $editingId = old('editing_id');
        $editingFaq = $editingId ? $faqs->firstWhere('id', (int) $editingId) : null;
        $formAction = $editingFaq ? route('admin.faqs.update', $editingFaq) : route('admin.faqs.store');

        // ردیف‌های فایل بعد از خطا: فایل‌های موجود و لینک‌ها برمی‌گردند؛ فایل‌های تازه‌انتخاب‌شده را مرورگر نگه نمی‌دارد
        $initialFiles = [];
        $lostUploads = false;
        if ($reopen) {
            $existing = $editingFaq?->files->keyBy('id') ?? collect();
            foreach ((array) old('files', []) as $row) {
                $file = $existing->get((int) ($row['id'] ?? 0));
                if ($file) {
                    $initialFiles[] = ['id' => $file->id, 'title' => $row['title'] ?? $file->title, 'name' => $file->name, 'size' => $row['size'] ?? $file->size, 'url' => $file->url ?? ''];
                } elseif (! empty($row['url'])) {
                    $initialFiles[] = ['id' => '', 'title' => $row['title'] ?? '', 'name' => FaqFile::nameFromUrl($row['url']), 'size' => $row['size'] ?? '', 'url' => $row['url']];
                } else {
                    $lostUploads = true;
                }
            }
        }
        if ($lostUploads) {
            $fileErrors->push('فایل‌های تازه‌انتخاب‌شده ذخیره نشدند؛ آن‌ها را دوباره انتخاب کنید.');
        }
    @endphp

    {{-- فهرست سوالات --}}
    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-2.5">
                <h2 class="font-headline text-base font-extrabold text-dx-ink whitespace-nowrap">سوالات متداول ثبت‌شده</h2>
                <span data-filter-count class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($faqs->count()) }} مورد</span>
            </div>

            <div class="flex flex-wrap items-center lg:justify-end gap-3">
                <div role="group" aria-label="گروه سوال" class="flex flex-wrap items-center gap-1 p-1 rounded-xl bg-dx-surface-alt border border-dx-border">
                    @foreach (['all' => 'همه'] + $tags->pluck('name', 'id')->all() as $value => $label)
                        <button type="button" data-filter-btn data-filter-value="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="px-3 py-1.5 rounded-lg text-xs whitespace-nowrap transition-colors aria-pressed:bg-dx-surface aria-pressed:text-dx-ink aria-pressed:shadow-xs aria-pressed:font-bold aria-[pressed=false]:text-dx-muted aria-[pressed=false]:hover:text-dx-ink aria-[pressed=false]:font-semibold">{{ $label }}</button>
                    @endforeach
                </div>

                <div class="relative w-full sm:w-56">
                    <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-filter-search type="search" autocomplete="off" aria-label="جستجوی سوال" placeholder="جستجوی سوال یا پاسخ..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                </div>

                <a href="{{ route('faq') }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-dx-ink text-xs font-bold transition-colors">
                    <x-icon name="visibility" class="text-[18px]" />
                    <span>مشاهده صفحه</span>
                </a>

                <button type="button" data-form-dialog-open="faq-dialog" data-action="{{ route('admin.faqs.store') }}" data-method="POST" data-dialog-title="افزودن سوال متداول" data-dialog-subtitle="عنوان سوال، متن پاسخ و در صورت نیاز یک یا چند فایل دانلودی رفع مشکل را ثبت کنید." data-submit-label="ذخیره و انتشار" data-tags="[]" data-field-question="" data-field-answer="" data-files="[]" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                    <x-icon name="add_circle" class="text-[18px]" />
                    <span>افزودن سوال</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                        <th class="py-3.5 px-5">عنوان سوال</th>
                        <th class="py-3.5 px-4">گروه‌ها</th>
                        <th class="py-3.5 px-4">فایل‌های پیوست</th>
                        <th class="py-3.5 px-5 text-left">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dx-border text-xs">
                    @foreach ($faqs as $faq)
                        @php
                            $rowFiles = $faq->files->map(fn ($f) => ['id' => $f->id, 'title' => $f->title, 'name' => $f->name, 'size' => $f->size ?? '', 'url' => $f->url ?? ''])->all();
                        @endphp
                        <tr data-filter-item data-filter-category="{{ $faq->tags->pluck('id')->implode(' ') }}" data-search="{{ $faq->question }} {{ RichText::plain($faq->answer) }} {{ $faq->tags->pluck('name')->implode(' ') }} @foreach ($faq->files as $file){{ $file->title }} {{ $file->name }} @endforeach" class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-4 px-5 font-bold text-dx-ink text-sm max-w-md">{{ $faq->question }}</td>
                            <td class="py-4 px-4">
                                <div class="flex flex-wrap items-center gap-1.5 max-w-56">
                                    @foreach ($faq->tags as $tag)
                                        <span class="px-2 py-0.5 rounded-lg bg-dx-surface-alt border border-dx-border text-[11px] font-semibold text-dx-muted whitespace-nowrap">{{ $tag->name }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                @if ($faq->files->count())
                                    <div class="flex flex-col items-start gap-1.5">
                                        @foreach ($faq->files as $file)
                                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-orange-50 border border-orange-200 text-[11px]">
                                                <x-icon name="download" class="text-dx-orange text-[14px] shrink-0" />
                                                <span class="font-bold text-dx-ink">{{ $file->title }}</span>
                                                <span class="text-dx-muted tabular-nums">({{ $file->size ?: '—' }})</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-[11px] text-dx-muted">ندارد</span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-left whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" aria-label="ویرایش" title="ویرایش" data-form-dialog-open="faq-dialog" data-action="{{ route('admin.faqs.update', $faq) }}" data-method="PUT" data-editing-id="{{ $faq->id }}" data-dialog-title="ویرایش سوال متداول" data-dialog-subtitle="{{ $faq->question }}" data-submit-label="ذخیره تغییرات" data-tags="{{ $tagJson($faq->tags->pluck('name')->all()) }}" data-field-question="{{ $faq->question }}" data-field-answer="{{ RichText::sanitize($faq->answer) }}" data-files="{{ $fileJson($rowFiles) }}" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-navy transition-colors">
                                        <x-icon name="edit" class="text-[18px]" />
                                    </button>
                                    <button type="button" aria-label="حذف" title="حذف" data-form-dialog-open="delete-dialog" data-action="{{ route('admin.faqs.destroy', $faq) }}" data-method="DELETE" data-name="{{ $faq->question }}" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-red-200 bg-red-50/60 hover:bg-red-100 text-red-600 transition-colors">
                                        <x-icon name="delete" class="text-[18px]" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @if (! $faqs->count())
                        <tr>
                            <td colspan="4" class="p-8 text-center text-xs text-dx-muted">هنوز سوالی ثبت نشده است. روی دکمه «افزودن سوال» کلیک کنید.</td>
                        </tr>
                    @endif

                    <tr data-filter-empty hidden>
                        <td colspan="4" class="p-8 text-center text-xs text-dx-muted">سوالی با این مشخصات یافت نشد.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- پنجره‌ی افزودن / ویرایش سوال --}}
    <dialog id="faq-dialog" aria-labelledby="faq-dialog-title" @if ($reopen) data-auto-open @endif class="m-auto w-[calc(100%-2rem)] max-w-2xl p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <div class="flex flex-col max-h-[90dvh] overflow-y-auto">
            <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/70 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-icon name="quiz" class="text-[19px]" />
                    </div>
                    <div class="flex flex-col min-w-0">
                        <h3 id="faq-dialog-title" data-dialog-title class="font-headline text-sm font-extrabold text-dx-ink">{{ $editingFaq ? 'ویرایش سوال متداول' : 'افزودن سوال متداول' }}</h3>
                        <span data-dialog-subtitle class="text-[11px] text-dx-muted truncate">{{ $editingFaq ? $editingFaq->question : 'عنوان سوال، متن پاسخ و در صورت نیاز یک یا چند فایل دانلودی رفع مشکل را ثبت کنید.' }}</span>
                    </div>
                </div>
                <button type="button" data-close-dialog aria-label="بستن پنجره" class="p-1.5 rounded-lg text-dx-muted hover:text-dx-ink hover:bg-slate-200/70">
                    <x-icon name="close" class="text-[20px]" />
                </button>
            </div>

            <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="p-6 flex flex-col gap-4">
                @csrf
                <input type="hidden" name="_method" value="{{ $editingFaq ? 'PUT' : 'POST' }}" @if (! $editingFaq) disabled @endif>
                <input type="hidden" name="_dialog" value="faq">
                <input type="hidden" name="editing_id" value="{{ $editingFaq?->id }}">

                <x-panel-field name="question" id="faq-question" label="عنوان سوال" maxlength="300" placeholder="مثلاً: هنگام اتصال کلاینت به سرور خطای SQL Network دریافت می‌کنم" required />

                <x-tag-input name="tags" id="faq-tags" label="گروه‌ها (تگ)" :suggestions="$tagNames" placeholder="مثلاً: نصب و راه‌اندازی — بعد Enter" />

                {{-- ویرایشگر متن پاسخ (JS: initRichEditors): پررنگ و رنگ متن؛ HTML در textarea مخفی «answer» ارسال و در سرور با RichText::sanitize پاک‌سازی می‌شود --}}
                @php
                    $answerColors = ['#b83e00' => 'نارنجی', '#dc2626' => 'قرمز', '#047857' => 'سبز', '#1d4ed8' => 'آبی', '#111827' => 'مشکی'];
                @endphp
                <div data-rich class="flex flex-col gap-1.5">
                    <span id="faq-answer-label" class="text-xs font-bold text-dx-ink">متن پاسخ</span>
                    <div class="rounded-xl border border-dx-border bg-white overflow-hidden focus-within:border-dx-orange focus-within:ring-1 focus-within:ring-dx-orange has-aria-invalid:border-red-600">
                        <div role="toolbar" aria-label="قالب‌بندی متن پاسخ" class="flex flex-wrap items-center gap-1.5 px-2.5 py-2 border-b border-dx-border bg-dx-surface-alt">
                            <button type="button" data-rich-cmd="bold" aria-pressed="false" aria-label="پررنگ" title="پررنگ (Ctrl+B)" class="w-8 h-8 rounded-lg border border-dx-border bg-white text-sm font-black text-dx-ink hover:bg-slate-100 aria-pressed:bg-dx-navy aria-pressed:text-white aria-pressed:border-dx-navy transition-colors">B</button>
                            <span class="w-px h-5 bg-dx-border mx-1" aria-hidden="true"></span>
                            <span class="text-[11px] font-semibold text-dx-muted">رنگ متن:</span>
                            @foreach ($answerColors as $hex => $colorName)
                                <button type="button" data-rich-color="{{ $hex }}" aria-label="رنگ {{ $colorName }}" title="{{ $colorName }}" style="background-color: {{ $hex }}" class="w-6 h-6 rounded-full border-2 border-white ring-1 ring-dx-border hover:ring-2 hover:ring-dx-ink transition-shadow"></button>
                            @endforeach
                            <span class="w-px h-5 bg-dx-border mx-1" aria-hidden="true"></span>
                            <button type="button" data-rich-cmd="removeFormat" title="برداشتن پررنگ و رنگ از متن انتخاب‌شده" class="px-2.5 h-8 rounded-lg border border-dx-border bg-white text-[11px] font-bold text-dx-muted hover:text-dx-ink hover:bg-slate-100 transition-colors">حذف قالب</button>
                        </div>
                        <div id="faq-answer" data-rich-editor contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="faq-answer-label" data-placeholder="توضیح کامل و گام‌به‌گام برای حل سوال کاربر..." @error('answer') aria-invalid="true" @enderror class="dx-rich-editor min-h-28 max-h-72 overflow-y-auto px-3.5 py-2.5 text-sm text-dx-ink leading-relaxed outline-none aria-invalid:bg-red-50/70"></div>
                    </div>
                    <textarea name="answer" data-rich-input hidden>{{ RichText::sanitize(old('answer')) }}</textarea>
                    <p class="text-[11px] text-dx-muted">بخشی از متن را انتخاب کنید و سپس «B» یا یکی از رنگ‌ها را بزنید.</p>
                    @error('answer')
                        <p id="faq-answer-error" class="text-[11px] font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                {{-- فایل‌های پیوست (JS: initFaqFiles)؛ هر ردیف با نام files[n][id|title|size|url|upload] ارسال می‌شود --}}
                <div data-faq-files data-initial="{{ $fileJson($initialFiles) }}" data-max="{{ FaqFile::MAX_PER_FAQ }}" data-extensions="{{ implode(',', FaqFile::EXTENSIONS) }}" class="rounded-xl bg-dx-surface-alt border border-dx-border p-4 flex flex-col gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-dx-ink">فایل‌های پیوست برای دانلود (اختیاری — چند فایلی)</span>
                        <span data-faq-files-count class="text-[11px] font-semibold text-dx-muted tabular-nums">۰ فایل</span>
                    </div>

                    <div data-faq-files-list class="flex flex-col gap-2"></div>

                    <template>
                        <div class="bg-white border border-dx-border rounded-xl p-3 flex flex-col gap-2">
                            <input type="hidden" data-f="id">
                            <input type="hidden" data-f="url">
                            <input type="file" data-f="upload" tabindex="-1" class="hidden">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <x-icon name="description" class="text-dx-orange text-[18px] shrink-0" />
                                    <span data-f-name dir="ltr" class="font-mono text-[11px] text-dx-ink truncate"></span>
                                    <span data-f-kind class="px-2 py-0.5 rounded-full bg-dx-surface-alt border border-dx-border text-[10px] font-bold text-dx-muted shrink-0"></span>
                                </div>
                                <button type="button" data-faq-file-remove aria-label="حذف فایل" class="p-1 rounded-lg text-dx-muted hover:text-red-600 hover:bg-red-50 shrink-0">
                                    <x-icon name="close" class="text-[16px]" />
                                </button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <label class="sm:col-span-2 flex flex-col gap-1">
                                    <span class="text-[10px] font-bold text-dx-muted">عنوان فایل</span>
                                    <input type="text" data-f="title" maxlength="150" placeholder="مثلاً: نسخه ۶۴ بیتی ویندوز ۱۰ و ۱۱" class="w-full px-3 py-1.5 rounded-lg border border-dx-border bg-white text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                                </label>
                                <label class="flex flex-col gap-1">
                                    <span class="text-[10px] font-bold text-dx-muted">حجم فایل</span>
                                    <input type="text" data-f="size" maxlength="50" placeholder="مثلاً: ۳.۲ مگابایت" class="w-full px-3 py-1.5 rounded-lg border border-dx-border bg-white text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                                </label>
                            </div>
                        </div>
                    </template>

                    <label for="faq-file-picker" class="cursor-pointer rounded-xl border-2 border-dashed border-dx-border hover:border-dx-orange bg-white p-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <x-icon name="attach_file" class="text-dx-orange text-[20px]" />
                            <span class="text-xs font-bold text-dx-ink">افزودن یک یا چند فایل رفع مشکل (EXE, BAT, REG, PDF, ZIP و...)</span>
                        </div>
                        <span class="px-3 py-1.5 rounded-lg bg-dx-surface-alt border border-dx-border text-[11px] font-bold text-dx-ink">انتخاب فایل‌ها</span>
                        <input id="faq-file-picker" type="file" multiple data-faq-file-picker class="hidden">
                    </label>
                    <p class="text-[11px] text-dx-muted leading-relaxed">هر سوال حداکثر {{ $fa(FaqFile::MAX_PER_FAQ) }} فایل. اگر هاست فایل حجیمی را نپذیرفت، آن را با «لینک مستقیم» اضافه کنید.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center pt-1">
                        <input type="text" data-faq-link-title aria-label="عنوان فایل لینک" placeholder="عنوان فایل (مثلاً: نسخه ۶۴ بیتی ویندوز ۱۱)" class="sm:col-span-4 px-3 py-2 rounded-xl border border-dx-border bg-white text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                        <input type="text" data-faq-link-size aria-label="حجم فایل لینک" placeholder="حجم (مثلاً: ۳.۲ مگابایت)" class="sm:col-span-2 px-3 py-2 rounded-xl border border-dx-border bg-white text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                        <input type="url" data-faq-link-url dir="ltr" aria-label="لینک مستقیم فایل" placeholder="لینک مستقیم فایل (https://...)" class="sm:col-span-4 px-3 py-2 rounded-xl border border-dx-border bg-white font-mono text-xs text-dx-ink text-left focus:border-dx-orange focus:ring-dx-orange">
                        <button type="button" data-faq-link-add class="sm:col-span-2 px-3 py-2 rounded-xl bg-dx-navy hover:bg-dx-slate text-white text-xs font-bold transition-colors">افزودن لینک</button>
                    </div>

                    <p data-faq-files-error role="alert" class="{{ $fileErrors->isEmpty() ? 'hidden' : '' }} text-[11px] font-semibold text-red-700 leading-relaxed">{{ $fileErrors->implode(' ') }}</p>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-dx-border">
                    <button type="button" data-close-dialog class="px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-xs font-bold text-dx-muted hover:text-dx-ink transition-colors">انصراف</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                        <x-icon name="publish" class="text-[17px]" />
                        <span data-submit-label>{{ $editingFaq ? 'ذخیره تغییرات' : 'ذخیره و انتشار' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- پنجره‌ی تایید حذف --}}
    <dialog id="delete-dialog" aria-labelledby="delete-dialog-title" class="m-auto w-[calc(100%-2rem)] max-w-md p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <form method="POST" action="#" class="flex flex-col">
            @csrf
            @method('DELETE')
            <div class="p-8 flex flex-col items-center text-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-red-50 border border-red-200 text-red-600 flex items-center justify-center">
                    <x-icon name="delete_forever" class="text-[30px]" />
                </div>
                <h3 id="delete-dialog-title" class="font-headline text-lg font-extrabold text-dx-ink">تایید حذف</h3>
                <p class="text-sm text-dx-muted leading-8">آیا از حذف سوال <span data-delete-name class="font-bold text-dx-ink"></span> مطمئن هستید؟ فایل‌های پیوست آن هم حذف می‌شوند.</p>
            </div>
            <div class="px-6 py-4 bg-dx-surface-alt/70 border-t border-dx-border flex items-center justify-end gap-2.5">
                <button type="button" data-close-dialog class="px-5 py-2.5 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-xs font-bold text-dx-muted hover:text-dx-ink transition-colors">انصراف</button>
                <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-xs transition-colors">
                    <x-icon name="delete" class="text-[18px]" />
                    <span>بله، حذف شود</span>
                </button>
            </div>
        </form>
    </dialog>

@endsection
