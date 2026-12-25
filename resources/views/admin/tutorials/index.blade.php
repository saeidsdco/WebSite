@extends('layouts.panel')

@section('title', 'مدیریت آموزش‌ها — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'مدیریت آموزش‌ها')
@section('panel_subtitle', 'انتشار و مدیریت محتوای آموزشی سایت و پنل کاربر')

@section('content')

    @php
        use App\Models\Tutorial;
        use App\Support\Fa;
        use App\Support\RichText;

        $fa = fn ($n) => Fa::digits($n);
        $tagJson = fn ($names) => json_encode(array_values($names), JSON_UNESCAPED_UNICODE);

        // پنجره‌ی افزودن/ویرایش بعد از خطای اعتبارسنجی با همان مقدارها دوباره باز می‌شود
        $reopen = $errors->hasAny(['product_id', 'tags', 'published_at', 'title', 'source', 'duration', 'iframe_code', 'file', 'content']);
        $editingId = old('editing_id');
        $editing = $editingId ? $tutorials->firstWhere('id', (int) $editingId) : null;
        $formAction = $editing ? route('admin.tutorials.update', $editing) : route('admin.tutorials.store');
        $source = old('source', $editing && $editing->source !== 'none' ? $editing->source : '');
        $currentFile = $editing?->file_path ? $editing->file_name : '';
        $durationValue = Fa::latin((string) old('duration', $editing?->duration ?? ''));
        $durationParts = preg_match('/^(\\d{2}):(\\d{2})$/', $durationValue, $durationMatch)
            ? [$durationMatch[1], $durationMatch[2]]
            : ['', ''];
        [$durationHour, $durationMinute] = $durationParts;
        $emptyFile = 'فایل ویدئو را انتخاب کنید (MP4، WebM، OGG و...)';
        $checked = fn (string $name) => old('_dialog') ? (bool) old($name) : true;
        $inputClass = 'w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs text-dx-ink focus:border-emerald-600 focus:ring-emerald-600 aria-invalid:border-red-600 aria-invalid:bg-red-50/70';
        $pill = 'px-2.5 py-1 rounded-full border text-[11px] transition-colors cursor-pointer';
        $pillOff = 'bg-slate-100 border-dx-border text-dx-muted line-through';
        $segment = 'px-3 py-1.5 rounded-lg text-xs whitespace-nowrap transition-colors aria-pressed:bg-dx-surface aria-pressed:text-dx-ink aria-pressed:shadow-xs aria-pressed:font-bold aria-[pressed=false]:text-dx-muted aria-[pressed=false]:hover:text-dx-ink aria-[pressed=false]:font-semibold';
    @endphp

    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-2.5">
                <h2 class="font-headline text-base font-extrabold text-dx-ink whitespace-nowrap">آموزش‌های منتشرشده</h2>
                <span data-filter-count class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($tutorials->count()) }} مورد</span>
            </div>

            <div class="flex flex-wrap items-center lg:justify-end gap-3">
                <div role="group" aria-label="گروه آموزش" class="flex flex-wrap items-center gap-1 p-1 rounded-xl bg-dx-surface-alt border border-dx-border">
                    @foreach (['all' => 'همه'] + $tags->pluck('name', 'id')->all() as $value => $label)
                        <button type="button" data-filter-btn data-filter-value="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="{{ $segment }}">{{ $label }}</button>
                    @endforeach
                </div>

                <div class="relative w-full sm:w-52">
                    <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-filter-search type="search" autocomplete="off" aria-label="جستجوی آموزش" placeholder="جستجوی عنوان یا نرم‌افزار..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                </div>

                <a href="{{ route('training') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface-alt hover:bg-slate-100 text-xs font-bold text-dx-ink transition-colors">
                    <x-icon name="visibility" class="text-[16px] text-dx-orange" />
                    <span>مشاهده صفحه</span>
                </a>

                <button type="button" data-form-dialog-open="tutorial-dialog" data-action="{{ route('admin.tutorials.store') }}" data-method="POST" data-dialog-title="افزودن آموزش جدید" data-dialog-subtitle="محتوای آموزشی را برای سایت عمومی و پنل کاربر ثبت کنید." data-submit-label="انتشار آموزش" data-field-product_id="" data-field-title="" data-field-published_at="{{ Fa::jalali(today()) }}" data-tags="[]" data-field-duration="" data-field-source="" data-field-iframe_code="" data-field-content="" data-field-show_public="1" data-field-show_portal="1" data-file-name="" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                    <x-icon name="add_circle" class="text-[18px]" />
                    <span>افزودن آموزش</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                        <th class="py-3.5 px-5">عنوان آموزش</th>
                        <th class="py-3.5 px-4">نرم‌افزار</th>
                        <th class="py-3.5 px-4">منبع</th>
                        <th class="py-3.5 px-4">محل انتشار</th>
                        <th class="py-3.5 px-4">تاریخ انتشار</th>
                        <th class="py-3.5 px-5 text-left">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dx-border text-xs">
                    @foreach ($tutorials as $tutorial)
                        <tr data-filter-item data-filter-category="{{ $tutorial->tags->pluck('id')->implode(' ') }}" data-search="{{ $tutorial->title }} {{ $tutorial->product?->name }} {{ $tutorial->tags->pluck('name')->implode(' ') }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl border border-dx-border bg-dx-surface-alt text-dx-navy flex items-center justify-center shrink-0">
                                        <x-icon name="menu_book" class="text-[19px]" />
                                    </div>
                                    <div class="flex flex-col gap-0.5 max-w-xs">
                                        <span class="font-bold text-dx-ink text-sm leading-relaxed">{{ $tutorial->title }}</span>
                                        @if ($tutorial->duration)
                                            <span class="text-[11px] text-dx-muted tabular-nums">{{ $fa($tutorial->duration) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if ($tutorial->product)
                                    <span class="inline-flex items-center gap-2 font-semibold text-dx-ink">
                                        <x-product-icon :product="$tutorial->product" size="w-6 h-6" />
                                        <span>{{ $tutorial->product->name }}</span>
                                    </span>
                                @else
                                    <span class="text-dx-muted">همه نرم‌افزارها</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if ($tutorial->source === 'aparat')
                                    <span class="text-[11px] font-semibold text-dx-muted">آپارات</span>
                                @elseif ($tutorial->source === 'upload')
                                    <span class="text-[11px] font-semibold text-dx-muted">فایل ویدئو</span>
                                @else
                                    <span class="text-dx-muted">—</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <form method="POST" action="{{ route('admin.tutorials.toggle', $tutorial) }}" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" name="field" value="show_public" aria-pressed="{{ $tutorial->show_public ? 'true' : 'false' }}" title="تغییر وضعیت نمایش در سایت عمومی" class="{{ $pill }} {{ $tutorial->show_public ? 'bg-orange-50 border-orange-200 text-dx-orange font-bold' : $pillOff }}">سایت عمومی</button>
                                    <button type="submit" name="field" value="show_portal" aria-pressed="{{ $tutorial->show_portal ? 'true' : 'false' }}" title="تغییر وضعیت نمایش در پنل کاربر" class="{{ $pill }} {{ $tutorial->show_portal ? 'bg-blue-50 border-blue-200 text-dx-blue font-bold' : $pillOff }}">پنل کاربر</button>
                                </form>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap text-dx-muted tabular-nums">{{ Fa::jalali($tutorial->published_at ?? $tutorial->created_at) }}</td>
                            <td class="py-4 px-5 text-left whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" aria-label="ویرایش" title="ویرایش" data-form-dialog-open="tutorial-dialog" data-action="{{ route('admin.tutorials.update', $tutorial) }}" data-method="PUT" data-editing-id="{{ $tutorial->id }}" data-dialog-title="ویرایش آموزش" data-dialog-subtitle="{{ $tutorial->title }}" data-submit-label="ذخیره تغییرات" data-field-product_id="{{ $tutorial->product_id }}" data-field-title="{{ $tutorial->title }}" data-field-published_at="{{ Fa::jalali($tutorial->published_at) }}" data-tags="{{ $tagJson($tutorial->tags->pluck('name')->all()) }}" data-field-duration="{{ Fa::latin($tutorial->duration ?? '') }}" data-field-source="{{ $tutorial->source === 'none' ? '' : $tutorial->source }}" data-field-iframe_code="{{ $tutorial->embed_url }}" data-field-content="{{ RichText::sanitize((string) $tutorial->content) }}" data-field-show_public="{{ $tutorial->show_public ? '1' : '0' }}" data-field-show_portal="{{ $tutorial->show_portal ? '1' : '0' }}" data-file-name="{{ $tutorial->file_path ? $tutorial->file_name : '' }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-navy transition-colors">
                                        <x-icon name="edit" class="text-[16px]" />
                                    </button>
                                    <button type="button" aria-label="حذف" title="حذف" data-form-dialog-open="delete-dialog" data-action="{{ route('admin.tutorials.destroy', $tutorial) }}" data-method="DELETE" data-name="{{ $tutorial->title }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-red-200 bg-red-50/60 hover:bg-red-100 text-red-600 transition-colors">
                                        <x-icon name="delete" class="text-[16px]" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @if (! $tutorials->count())
                        <tr>
                            <td colspan="6" class="p-8 text-center text-xs text-dx-muted">هیچ آموزشی ثبت نشده است. روی دکمه «افزودن آموزش» کلیک کنید.</td>
                        </tr>
                    @endif

                    <tr data-filter-empty hidden>
                        <td colspan="6" class="p-8 text-center text-xs text-dx-muted">آموزشی با این مشخصات یافت نشد.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- پنجره‌ی افزودن / ویرایش آموزش --}}
    <dialog id="tutorial-dialog" aria-labelledby="tutorial-dialog-title" @if ($reopen) data-auto-open @endif class="fixed inset-0 m-auto h-[min(92dvh,860px)] w-[calc(100vw-2rem)] max-w-3xl overflow-hidden p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <div class="flex h-full min-h-0 w-full flex-col overflow-hidden">
            <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/60 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-icon name="video_library" class="text-[19px]" />
                    </div>
                    <div class="flex flex-col min-w-0">
                        <h3 id="tutorial-dialog-title" data-dialog-title class="font-headline text-sm font-extrabold text-dx-ink">{{ $editing ? 'ویرایش آموزش' : 'افزودن آموزش جدید' }}</h3>
                        <span data-dialog-subtitle class="text-[11px] text-dx-muted truncate">{{ $editing ? $editing->title : 'محتوای آموزشی را برای سایت عمومی و پنل کاربر ثبت کنید.' }}</span>
                    </div>
                </div>
                <button type="button" data-close-dialog aria-label="بستن پنجره" class="p-1.5 rounded-lg text-dx-muted hover:text-dx-ink hover:bg-slate-200/70">
                    <x-icon name="close" class="text-[20px]" />
                </button>
            </div>

            <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="min-h-0 min-w-0 flex-1 p-5 sm:p-6 flex flex-col gap-4 overflow-y-auto overflow-x-hidden overscroll-contain" data-track-upload>
                @csrf
                <div data-upload-progress hidden class="rounded-xl border border-dx-border bg-dx-surface-alt p-3 flex flex-col gap-2" aria-live="polite">
                    <div class="flex items-center justify-between gap-3 text-[11px] font-semibold text-dx-muted">
                        <span data-upload-progress-label>در حال بارگذاری فایل...</span>
                        <span data-upload-progress-percent class="tabular-nums">۰٪</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="پیشرفت بارگذاری فایل" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                        <div data-upload-progress-bar class="h-full w-0 rounded-full bg-emerald-600 transition-[width] duration-150"></div>
                    </div>
                    <p data-upload-progress-status class="text-[10px] text-dx-muted">لطفاً تا پایان بارگذاری، پنجره را نبندید.</p>
                </div>

                <input type="hidden" name="_method" value="{{ $editing ? 'PUT' : 'POST' }}" @if (! $editing) disabled @endif>
                <input type="hidden" name="_dialog" value="tutorial">
                <input type="hidden" name="editing_id" value="{{ $editing?->id }}">

                @if ($reopen)
                    <x-form-alert type="error">
                        @foreach (collect($errors->all())->unique() as $message)
                            <span class="block">{{ $message }}</span>
                        @endforeach
                    </x-form-alert>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="md:col-span-2">
                        <x-tag-input name="tags" id="tutorial-tags" label="گروه‌بندی آموزش" :suggestions="$tags->pluck('name')->all()" :value="$editing?->tags->pluck('name')->all() ?? []" />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="tutorial-published-at" class="text-xs font-bold text-dx-ink">تاریخ انتشار (شمسی)</label>
                        <div class="relative" data-jalali-picker>
                            <div class="relative">
                                <input id="tutorial-published-at" name="published_at" type="text" inputmode="numeric" dir="rtl" maxlength="10" autocomplete="off" required value="{{ old('published_at', $editing?->published_at ? Fa::jalali($editing->published_at) : Fa::jalali(today())) }}" placeholder="مثلاً: ۱۴۰۵/۱۲/۲۹" data-jalali-input data-fa-digits @error('published_at') aria-invalid="true" @enderror class="{{ $inputClass }} pl-10 text-right tabular-nums cursor-pointer">
                                <button type="button" data-jalali-toggle aria-label="باز کردن تقویم شمسی" aria-expanded="false" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-dx-muted hover:text-emerald-600 transition-colors">
                                    <x-icon name="calendar_month" class="text-[18px]" />
                                </button>
                            </div>
                            <div data-jalali-panel class="hidden absolute z-[100] w-72 max-w-[calc(100vw-2rem)] bg-dx-surface border border-dx-border rounded-2xl shadow-xl p-3.5 flex-col gap-3" role="group" aria-label="تقویم شمسی">
                                <div class="flex items-center justify-between gap-1.5">
                                    <button type="button" data-jalali-prev aria-label="ماه قبل" class="w-7 h-7 rounded-lg border border-dx-border hover:bg-dx-surface-alt flex items-center justify-center text-dx-ink shrink-0"><x-icon name="chevron_right" class="text-[16px]" /></button>
                                    <div class="flex items-center gap-1.5 flex-1 justify-center">
                                        <select data-jalali-month aria-label="انتخاب ماه" class="rounded-lg border border-dx-border bg-dx-surface-alt py-1 pr-2 pl-6 text-xs font-extrabold text-dx-ink focus:border-emerald-600 focus:ring-emerald-600 cursor-pointer"></select>
                                        <select data-jalali-year aria-label="انتخاب سال" class="rounded-lg border border-dx-border bg-dx-surface-alt py-1 pr-2 pl-6 text-xs font-extrabold text-emerald-700 tabular-nums focus:border-emerald-600 focus:ring-emerald-600 cursor-pointer"></select>
                                    </div>
                                    <button type="button" data-jalali-next aria-label="ماه بعد" class="w-7 h-7 rounded-lg border border-dx-border hover:bg-dx-surface-alt flex items-center justify-center text-dx-ink shrink-0"><x-icon name="chevron_left" class="text-[16px]" /></button>
                                </div>
                                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold text-dx-muted"><span>ش</span><span>ی</span><span>د</span><span>س</span><span>چ</span><span>پ</span><span class="text-rose-500">ج</span></div>
                                <div data-jalali-days class="grid grid-cols-7 gap-1 text-center text-xs"></div>
                                <div class="flex items-center justify-between pt-2 border-t border-dx-border">
                                    <button type="button" data-jalali-today class="text-[11px] font-bold text-emerald-700 hover:underline">امروز</button>
                                    <button type="button" data-jalali-close class="text-[11px] font-semibold text-dx-muted hover:text-dx-ink">بستن</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="tutorial-product" class="text-xs font-bold text-dx-ink">نرم‌افزار مربوطه</label>
                        <select id="tutorial-product" name="product_id" class="{{ $inputClass }} pl-9 bg-[position:left_0.6rem_center]">
                            <option value="">همه نرم‌افزارها</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>{{ $product->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5 md:col-span-2">
                        <label for="tutorial-title" class="text-xs font-bold text-dx-ink">عنوان آموزش <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="tutorial-title" name="title" type="text" required maxlength="200" value="{{ old('title') }}" placeholder="مثلاً: آموزش صدور صورتحساب اصلاحی در سامانه مودیان" @error('title') aria-invalid="true" @enderror class="{{ $inputClass }}">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="tutorial-duration-hour" class="text-xs font-bold text-dx-ink">مدت زمان</label>
                        <input id="tutorial-duration" name="duration" type="hidden" value="{{ $durationValue }}">
                        <div data-time-picker data-time-field="duration" dir="ltr" class="inline-flex w-fit items-center gap-1.5 rounded-xl border border-dx-border bg-white p-1.5">
                            <select id="tutorial-duration-hour" data-time-hour aria-label="ساعت" style="-webkit-appearance:none !important; -moz-appearance:none !important; appearance:none !important; background-image:none !important;" class="w-[4.25rem] rounded-lg border border-dx-border bg-dx-surface-alt px-1.5 py-2 text-center text-xs font-semibold text-dx-ink focus:border-emerald-600 focus:ring-emerald-600">
                                <option value="">ساعت</option>
                                @for ($hour = 0; $hour < 24; $hour++)
                                    <option value="{{ sprintf('%02d', $hour) }}" @selected($durationHour === sprintf('%02d', $hour))>{{ $fa(sprintf('%02d', $hour)) }}</option>
                                @endfor
                            </select>
                            <span class="text-sm font-bold text-dx-muted">:</span>
                            <select data-time-minute aria-label="دقیقه" style="-webkit-appearance:none !important; -moz-appearance:none !important; appearance:none !important; background-image:none !important;" class="w-[4.25rem] rounded-lg border border-dx-border bg-dx-surface-alt px-1.5 py-2 text-center text-xs font-semibold text-dx-ink focus:border-emerald-600 focus:ring-emerald-600">
                                <option value="">دقیقه</option>
                                @for ($minute = 0; $minute < 60; $minute++)
                                    <option value="{{ sprintf('%02d', $minute) }}" @selected($durationMinute === sprintf('%02d', $minute))>{{ $fa(sprintf('%02d', $minute)) }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    <div class="md:col-span-2 flex flex-col gap-2 min-w-0">
                        <span class="text-xs font-bold text-dx-ink">منبع محتوا</span>
                        <div class="group/src rounded-xl border border-dx-border bg-dx-surface-alt p-3 flex flex-col gap-3">
                            <div class="flex flex-wrap items-center gap-2">
                                @foreach (['' => 'بدون رسانه', 'aparat' => 'آپارات', 'upload' => 'بارگذاری ویدئو'] as $value => $label)
                                    <label class="px-3 py-1.5 rounded-lg border text-[11px] cursor-pointer transition-colors bg-white border-dx-border text-dx-muted font-semibold hover:text-dx-ink has-[:checked]:bg-dx-navy has-[:checked]:border-dx-navy has-[:checked]:text-white has-[:checked]:font-bold">
                                        <input type="radio" name="source" value="{{ $value }}" class="sr-only" @checked((string) $source === (string) $value)>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="hidden flex-col gap-1.5 group-has-[[value=aparat]:checked]/src:flex">
                                <label for="tutorial-iframe-code" class="text-xs font-semibold text-dx-ink">کد iframe آپارات</label>
                                <textarea id="tutorial-iframe-code" name="iframe_code" rows="3" dir="ltr" data-keep-latin maxlength="5000" placeholder='<iframe src="https://www.aparat.com/video/video/embed/videohash/..." ...></iframe>' @error('iframe_code') aria-invalid="true" @enderror class="{{ $inputClass }} text-left font-mono text-[11px] leading-relaxed">{{ old('iframe_code', $editing?->embed_url ?? '') }}</textarea>
                            </div>

                            <div class="hidden flex-col gap-1.5 group-has-[[value=upload]:checked]/src:flex">
                                <label for="tutorial-file" class="cursor-pointer rounded-xl border-2 border-dashed border-dx-border hover:border-dx-orange bg-white p-3 flex flex-wrap items-center justify-between gap-3">
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <x-icon name="cloud_upload" class="text-dx-orange text-[20px] shrink-0" />
                                        <span data-file-pick-label data-empty="{{ $emptyFile }}" class="text-xs font-bold text-dx-ink break-all">{{ $currentFile ? 'فایل فعلی: '.$currentFile : $emptyFile }}</span>
                                    </span>
                                    <span class="px-3 py-1.5 rounded-lg bg-dx-surface-alt border border-dx-border text-[11px] font-bold text-dx-ink">انتخاب فایل ویدئو</span>
                                </label>
                                <input id="tutorial-file" name="file" type="file" data-file-pick data-current="{{ $currentFile }}" accept=".mp4,.webm,.ogv,.ogg,.mov,.m4v,video/mp4,video/webm,video/ogg,video/quicktime" class="sr-only">
                            </div>
                        </div>
                    </div>
                </div>

                <x-rich-editor name="content" id="tutorial-content" label="توضیحات آموزش" :value="old('content')" :max-length="20000" optional compact />

                <div class="flex flex-col gap-2">
                    <span class="text-xs font-bold text-dx-ink">محل انتشار آموزش</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="cursor-pointer flex items-center gap-3 p-3 rounded-xl border border-dx-border bg-dx-surface-alt hover:border-dx-orange/50 transition-colors">
                            <input type="checkbox" name="show_public" value="1" @checked($checked('show_public')) class="w-4 h-4 rounded border-dx-border text-emerald-600 focus:ring-emerald-600">
                            <span class="flex flex-col">
                                <span class="text-xs font-bold text-dx-ink">صفحه عمومی سایت (آموزش)</span>
                                <span class="text-[11px] text-dx-muted">نمایش برای همه بازدیدکنندگان سایت</span>
                            </span>
                        </label>
                        <label class="cursor-pointer flex items-center gap-3 p-3 rounded-xl border border-dx-border bg-dx-surface-alt hover:border-dx-blue/50 transition-colors">
                            <input type="checkbox" name="show_portal" value="1" @checked($checked('show_portal')) class="w-4 h-4 rounded border-dx-border text-emerald-600 focus:ring-emerald-600">
                            <span class="flex flex-col">
                                <span class="text-xs font-bold text-dx-ink">پنل کاربری (آموزش‌ها)</span>
                                <span class="text-[11px] text-dx-muted">نمایش به تفکیک نرم‌افزار در پورتال</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-dx-border">
                    <button type="button" data-close-dialog class="px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-dx-ink text-xs font-bold transition-colors">انصراف</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                        <x-icon name="publish" class="text-[17px]" />
                        <span data-submit-label>{{ $editing ? 'ذخیره تغییرات' : 'انتشار آموزش' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    @include('admin.partials.delete-dialog')

@endsection
