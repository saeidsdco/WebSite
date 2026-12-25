@extends('layouts.panel')

{{-- یک قالب برای دو صفحه: $mode = files (فایل‌های نصبی یک محصول) | updates (آپدیت‌های یک فایل نصبی) --}}
@php
    use App\Models\ReleaseFile;
    use App\Support\Fa;

    $fa = fn ($n) => Fa::digits($n);
    $isFiles = $mode === 'files';
    $noun = $isFiles ? 'فایل نصبی' : 'آپدیت';
    $unit = $isFiles ? 'فایل' : 'آپدیت';
    $storeUrl = $isFiles ? route('admin.releases.files.store', $product) : route('admin.releases.updates.store', $file);
    $itemRoute = fn (string $action, $item) => route('admin.releases.'.$mode.'.'.$action, $item);

    // پنجره بعد از خطای اعتبارسنجی با همان مقدارها دوباره باز می‌شود
    $reopen = $errors->any();
    $editingId = old('editing_id');
    $editing = $editingId ? $items->firstWhere('id', (int) $editingId) : null;
    $formAction = $editing ? $itemRoute('update', $editing) : $storeUrl;
    $currentFile = $editing ? $editing->file_name : '';
    $emptyFile = 'برای انتخاب فایل '.($isFiles ? 'نصبی' : 'آپدیت').' کلیک کنید (فقط ZIP)';
    $addTitle = $isFiles ? 'افزودن فایل نصبی جدید' : 'افزودن آپدیت جدید';
    $submit = $isFiles ? 'ذخیره فایل نصبی' : 'ذخیره آپدیت';

    $inputClass = 'w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs text-dx-ink focus:border-emerald-600 focus:ring-emerald-600 aria-invalid:border-red-600 aria-invalid:bg-red-50/70';
    $switch = "relative shrink-0 w-10 h-5 rounded-full bg-slate-300 transition-colors after:content-[''] after:absolute after:top-0.5 after:right-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:bg-rose-600 peer-checked:after:-translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500/40";
@endphp

@section('title', ($isFiles ? 'فایل‌های نصبی محصول' : 'آپدیت‌های فایل نصبی').' — بردیا سیستم | سیگما پلاس')
@section('panel_title', $isFiles ? 'فایل‌های نصبی محصول' : 'آپدیت‌های فایل نصبی')
@section('panel_subtitle', $product->name)

@section('content')

    {{-- محصول / فایل نصبی انتخاب‌شده --}}
    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-11 h-11 rounded-xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center shrink-0">
                <x-icon :name="$isFiles ? 'folder_zip' : 'system_update_alt'" class="text-[22px]" />
            </div>
            <div class="flex flex-col gap-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-headline text-base font-extrabold text-dx-ink">{{ $product->name }}</h2>
                    <span dir="ltr" class="px-2 py-0.5 rounded-full bg-slate-100 text-dx-muted text-[11px] font-bold font-mono tabular-nums">#{{ $fa($product->code) }}</span>
                    @unless ($isFiles)
                        <span class="px-2 py-0.5 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-[11px] font-bold tabular-nums">نسخه پایه <span dir="ltr">{{ $file->version_fa }}</span></span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold">{{ $file->group_label }}</span>
                    @endunless
                </div>
                @if ($isFiles)
                    <span class="text-xs text-dx-muted">فایل‌های نصبی این محصول به تفکیک نسخه و گروه کاربری</span>
                @else
                    <span class="text-xs text-dx-muted break-all">فایل نصبی: <span dir="ltr" class="font-mono">{{ $file->file_name }}</span></span>
                @endif
            </div>
        </div>
        <a href="{{ $isFiles ? route('admin.releases.index') : route('admin.releases.files', $product) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface-alt hover:bg-slate-100 text-xs font-bold text-dx-ink transition-colors whitespace-nowrap self-start md:self-auto">
            <x-icon name="arrow_forward" class="text-[16px]" />
            <span>{{ $isFiles ? 'بازگشت به لیست محصولات' : 'بازگشت به فایل‌های نصبی' }}</span>
        </a>
    </section>

    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-2.5">
                <h2 class="font-headline text-base font-extrabold text-dx-ink whitespace-nowrap">{{ $isFiles ? 'لیست فایل‌های نصبی' : 'لیست آپدیت‌ها' }}</h2>
                <span data-filter-count data-unit="{{ $unit }}" class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($items->count()) }} {{ $unit }}</span>
            </div>

            <div class="flex flex-wrap items-center lg:justify-end gap-3">
                <select data-filter-select aria-label="{{ $isFiles ? 'فیلتر گروه' : 'فیلتر نوع آپدیت' }}" class="rounded-xl border border-dx-border bg-dx-surface-alt py-2 pr-3 pl-9 bg-[position:left_0.6rem_center] text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                    @if ($isFiles)
                        <option value="all">همه گروه‌ها</option>
                        @foreach (ReleaseFile::GROUPS as $no => $label)
                            <option value="g{{ $no }}">{{ $label }}</option>
                        @endforeach
                    @else
                        <option value="all">همه نوع‌ها</option>
                        <option value="required">ضروری</option>
                        <option value="optional">اختیاری</option>
                    @endif
                </select>

                <div class="relative w-full sm:w-56">
                    <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-filter-search type="search" autocomplete="off" aria-label="جستجو" placeholder="جستجوی نسخه، توضیحات یا فایل..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                </div>

                <button type="button" data-form-dialog-open="release-dialog" data-action="{{ $storeUrl }}" data-method="POST" data-dialog-title="{{ $addTitle }}" data-submit-label="{{ $submit }}" data-field-version="" data-field-group_no="0" data-field-is_required="0" data-field-description="" data-file-name="" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors whitespace-nowrap">
                    <x-icon name="upload_file" class="text-[18px]" />
                    <span>افزودن {{ $noun }}</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                        <th class="py-3.5 px-5">نسخه</th>
                        <th class="py-3.5 px-4">{{ $isFiles ? 'گروه' : 'نوع' }}</th>
                        <th class="py-3.5 px-4">توضیحات</th>
                        <th class="py-3.5 px-4">{{ $isFiles ? 'فایل نصبی' : 'فایل آپدیت' }}</th>
                        <th class="py-3.5 px-5 text-left">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dx-border text-xs">
                    @foreach ($items as $item)
                        @php
                            $category = $isFiles ? 'g'.$item->group_no : ($item->is_required ? 'required' : 'optional');
                            $tag = $isFiles ? $item->group_label : ($item->is_required ? 'ضروری' : 'اختیاری');
                            $tagClass = $isFiles
                                ? ($item->group_no === 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-slate-100 border-slate-200 text-dx-ink')
                                : ($item->is_required ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-blue-50 border-blue-200 text-dx-blue');
                        @endphp
                        <tr data-filter-item data-filter-category="{{ $category }}" data-search="{{ $item->version }} {{ $item->version_fa }} {{ $tag }} {{ $item->description }} {{ $item->file_name }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-4 px-5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full bg-orange-50 border border-orange-200 text-dx-orange font-bold text-[11px] tabular-nums">نسخه <span dir="ltr">{{ $item->version_fa }}</span></span>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full border font-bold text-[11px] {{ $tagClass }}">{{ $tag }}</span>
                            </td>
                            <td class="py-4 px-4 text-dx-ink leading-relaxed min-w-[220px] max-w-md">{{ $item->description }}</td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <a href="{{ $itemRoute('download', $item) }}" title="دانلود فایل" class="inline-flex items-center gap-1.5 text-dx-navy hover:text-dx-orange font-semibold">
                                    <x-icon name="folder_zip" class="text-[17px] text-dx-orange" />
                                    <span dir="ltr" class="font-mono max-w-[200px] truncate">{{ $item->file_name }}</span>
                                    <span class="text-dx-muted font-normal">({{ $item->size_label }})</span>
                                </a>
                            </td>
                            <td class="py-4 px-5 text-left whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    @if ($isFiles)
                                        <a href="{{ route('admin.releases.updates', $item) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-[11px] font-bold text-dx-navy transition-colors">
                                            <x-icon name="system_update_alt" class="text-[15px] text-dx-orange" />
                                            <span>آپدیت‌ها ({{ $fa($item->updates_count) }})</span>
                                        </a>
                                    @endif
                                    <button type="button" aria-label="ویرایش" title="ویرایش" data-form-dialog-open="release-dialog" data-action="{{ $itemRoute('update', $item) }}" data-method="PUT" data-editing-id="{{ $item->id }}" data-dialog-title="ویرایش {{ $noun }} نسخه {{ $item->version_fa }}" data-submit-label="ذخیره تغییرات" data-field-version="{{ $item->version_fa }}" data-field-group_no="{{ $item->group_no ?? 0 }}" data-field-is_required="{{ $item->is_required ? '1' : '0' }}" data-field-description="{{ $item->description }}" data-file-name="{{ $item->file_name }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-navy transition-colors">
                                        <x-icon name="edit" class="text-[16px]" />
                                    </button>
                                    <button type="button" aria-label="حذف" title="حذف" data-form-dialog-open="delete-dialog" data-action="{{ $itemRoute('destroy', $item) }}" data-method="DELETE" data-name="{{ $noun }} نسخه {{ $item->version_fa }} ({{ $tag }})" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-red-200 bg-red-50/60 hover:bg-red-100 text-red-600 transition-colors">
                                        <x-icon name="delete" class="text-[16px]" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @if (! $items->count())
                        <tr>
                            <td colspan="5" class="p-8 text-center text-xs text-dx-muted">هنوز {{ $noun }} ثبت نشده است. روی دکمه «افزودن {{ $noun }}» کلیک کنید.</td>
                        </tr>
                    @endif

                    <tr data-filter-empty hidden>
                        <td colspan="5" class="p-8 text-center text-xs text-dx-muted">{{ $noun }} با این مشخصات یافت نشد.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- پنجره‌ی افزودن / ویرایش --}}
    <dialog id="release-dialog" aria-labelledby="release-dialog-title" @if ($reopen) data-auto-open @endif class="m-auto w-[calc(100%-2rem)] max-w-xl p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <div class="flex flex-col max-h-[92dvh]">
            <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/60 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-icon :name="$isFiles ? 'upload_file' : 'system_update_alt'" class="text-[19px]" />
                    </div>
                    <h3 id="release-dialog-title" data-dialog-title class="font-headline text-sm font-extrabold text-dx-ink">{{ $editing ? 'ویرایش '.$noun.' نسخه '.$editing->version_fa : $addTitle }}</h3>
                </div>
                <button type="button" data-close-dialog aria-label="بستن پنجره" class="p-1.5 rounded-lg text-dx-muted hover:text-dx-ink hover:bg-slate-200/70">
                    <x-icon name="close" class="text-[20px]" />
                </button>
            </div>

            <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="p-6 flex flex-col gap-4 overflow-y-auto" data-track-upload>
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
                <input type="hidden" name="editing_id" value="{{ $editing?->id }}">

                @if ($reopen)
                    <x-form-alert type="error">
                        @foreach (collect($errors->all())->unique() as $message)
                            <span class="block">{{ $message }}</span>
                        @endforeach
                    </x-form-alert>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="release-version" class="text-xs font-bold text-dx-ink">نسخه <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="release-version" name="version" type="text" inputmode="decimal" required maxlength="12" dir="ltr" value="{{ $fa(old('version', '')) }}" placeholder="{{ $isFiles ? '۴.۱۲' : '۴.۱۴' }}" @error('version') aria-invalid="true" @enderror class="{{ $inputClass }} text-left tabular-nums">
                    </div>
                    @if ($isFiles)
                        <div class="flex flex-col gap-1.5">
                            <label for="release-group" class="text-xs font-bold text-dx-ink">گروه</label>
                            <select id="release-group" name="group_no" class="{{ $inputClass }} pl-9 bg-[position:left_0.6rem_center]">
                                @foreach (ReleaseFile::GROUPS as $no => $label)
                                    <option value="{{ $no }}" @selected((string) old('group_no', '0') === (string) $no)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div class="flex flex-col gap-1.5">
                            <span class="text-xs font-bold text-dx-ink">نوع آپدیت</span>
                            <label class="cursor-pointer flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl border border-dx-border bg-dx-surface-alt">
                                <span class="text-xs font-bold text-dx-ink">آپدیت ضروری است</span>
                                <input type="checkbox" name="is_required" value="1" @checked(old('is_required')) class="peer sr-only">
                                <span class="{{ $switch }}"></span>
                            </label>
                        </div>
                    @endif
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="release-description" class="text-xs font-bold text-dx-ink">توضیحات <span class="text-red-600" aria-hidden="true">*</span></label>
                    <textarea id="release-description" name="description" rows="3" required maxlength="1000" placeholder="{{ $isFiles ? 'شرح تغییرات، پیش‌نیازها یا نکات نصب این فایل...' : 'شرح تغییرات، رفع اشکالات یا امکانات جدید این آپدیت...' }}" @error('description') aria-invalid="true" @enderror class="{{ $inputClass }} leading-relaxed">{{ old('description') }}</textarea>
                </div>

                <div class="flex flex-col gap-1.5">
                    <span class="text-xs font-bold text-dx-ink">{{ $isFiles ? 'آپلود فایل (فقط ZIP)' : 'فایل آپدیت (فقط ZIP)' }}</span>
                    <label for="release-file" class="cursor-pointer rounded-xl border-2 border-dashed border-dx-border hover:border-dx-orange bg-white p-4 flex flex-wrap items-center justify-between gap-3">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <x-icon name="cloud_upload" class="text-dx-orange text-[22px] shrink-0" />
                            <span data-file-pick-label data-empty="{{ $emptyFile }}" class="text-xs font-bold text-dx-ink break-all">{{ $currentFile ? 'فایل فعلی: '.$currentFile : $emptyFile }}</span>
                        </span>
                        <span class="px-3 py-1.5 rounded-lg bg-dx-surface-alt border border-dx-border text-[11px] font-bold text-dx-ink">انتخاب فایل ZIP</span>
                    </label>
                    <input id="release-file" name="file" type="file" data-file-pick data-current="{{ $currentFile }}" accept=".zip" class="sr-only">
                    <p class="text-[11px] text-dx-muted leading-relaxed">در ویرایش، اگر فایلی انتخاب نشود فایل فعلی حفظ می‌شود.</p>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-dx-border">
                    <button type="button" data-close-dialog class="px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-dx-ink text-xs font-bold transition-colors">انصراف</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                        <x-icon name="save" class="text-[17px]" />
                        <span data-submit-label>{{ $editing ? 'ذخیره تغییرات' : $submit }}</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    @include('admin.partials.delete-dialog', ['title' => 'حذف '.$noun, 'note' => $isFiles ? 'آپدیت‌های این فایل نصبی هم حذف می‌شوند و این عملیات قابل بازگشت نیست.' : 'این عملیات قابل بازگشت نیست.'])

@endsection
