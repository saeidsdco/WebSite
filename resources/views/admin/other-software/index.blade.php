@extends('layouts.panel')

@section('title', 'سایر نرم‌افزارها — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'سایر نرم‌افزارها')
@section('panel_subtitle', 'مدیریت نرم‌افزارهای قابل دانلود در صفحه اصلی سایت')

@section('content')
    @php
        use App\Support\Fa;
        $fa = fn ($value) => Fa::digits($value);
        $inputClass = 'w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange aria-invalid:border-red-600';
        $editing = $softwareItems->firstWhere('id', (int) old('editing_id'));
        $source = old('file_source', $editing?->file_url ? 'link' : 'upload');
        $reopen = $errors->any();
    @endphp

    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <h2 class="font-headline text-base font-extrabold text-dx-ink">فهرست نرم‌افزارها</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold">{{ $fa($softwareItems->count()) }} مورد</span>
            </div>
            <button type="button" data-form-dialog-open="software-dialog" data-action="{{ route('admin.other-software.store') }}" data-method="POST" data-dialog-title="افزودن نرم‌افزار" data-name="" data-field-name="" data-field-file_source="upload" data-field-file_url="" data-file-name="" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                <x-icon name="add" class="text-[18px]" />
                <span>افزودن نرم‌افزار</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                        <th class="py-3.5 px-5">نام نرم‌افزار</th>
                        <th class="py-3.5 px-4">فایل اجرایی</th>
                        <th class="py-3.5 px-4">حجم</th>
                        <th class="py-3.5 px-5 text-left">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dx-border text-xs">
                    @forelse ($softwareItems as $software)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-5 font-bold text-sm text-dx-ink">{{ $software->name }}</td>
                            <td class="py-4 px-4">
                                @if ($software->file_url)
                                    <span class="text-dx-blue font-semibold">لینک مستقیم</span>
                                @else
                                    <span dir="ltr" class="font-mono text-dx-muted">{{ $software->file_name }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">{{ $software->file_url ? '—' : Fa::fileSize((int) $software->file_size) }}</td>
                            <td class="py-4 px-5 text-left whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('other-software.download', $software) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-[11px] font-bold text-dx-navy">
                                        <x-icon name="download" class="text-[15px]" /> دانلود
                                    </a>
                                    <button type="button" aria-label="ویرایش" title="ویرایش" data-form-dialog-open="software-dialog" data-action="{{ route('admin.other-software.update', $software) }}" data-method="PUT" data-editing-id="{{ $software->id }}" data-dialog-title="ویرایش نرم‌افزار" data-name="{{ $software->name }}" data-field-name="{{ $software->name }}" data-field-file_source="{{ $software->file_url ? 'link' : 'upload' }}" data-file-name="{{ $software->file_path ? $software->file_name : '' }}" data-field-file_url="{{ $software->file_url }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-navy">
                                        <x-icon name="edit" class="text-[16px]" />
                                    </button>
                                    <button type="button" aria-label="حذف" title="حذف" data-form-dialog-open="delete-dialog" data-action="{{ route('admin.other-software.destroy', $software) }}" data-method="DELETE" data-name="{{ $software->name }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-red-200 bg-red-50/60 hover:bg-red-100 text-red-600">
                                        <x-icon name="delete" class="text-[16px]" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-10 text-center text-xs text-dx-muted">هنوز نرم‌افزاری ثبت نشده است. برای شروع روی «افزودن نرم‌افزار» کلیک کنید.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <dialog id="software-dialog" aria-labelledby="software-dialog-title" @if ($reopen) data-auto-open @endif class="m-auto w-[calc(100%-2rem)] max-w-lg p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <div class="flex flex-col max-h-[90dvh]">
            <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/60 flex items-center justify-between gap-3">
                <h3 id="software-dialog-title" data-dialog-title class="font-headline text-sm font-extrabold">{{ $editing ? 'ویرایش نرم‌افزار' : 'افزودن نرم‌افزار' }}</h3>
                <button type="button" data-close-dialog aria-label="بستن پنجره" class="p-1.5 rounded-lg text-dx-muted hover:text-dx-ink hover:bg-slate-200/70"><x-icon name="close" class="text-[20px]" /></button>
            </div>

            <form method="POST" action="{{ $editing ? route('admin.other-software.update', $editing) : route('admin.other-software.store') }}" enctype="multipart/form-data" class="p-6 flex flex-col gap-4" data-track-upload>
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
                        @foreach (collect($errors->all())->unique() as $message)<span class="block">{{ $message }}</span>@endforeach
                    </x-form-alert>
                @endif

                <div class="flex flex-col gap-1.5">
                    <label for="software-name" class="text-xs font-bold">نام نرم‌افزار <span class="text-red-600">*</span></label>
                    <input id="software-name" name="name" type="text" required maxlength="150" value="{{ old('name', $editing?->name) }}" placeholder="نام نرم‌افزار را وارد کنید" class="{{ $inputClass }}">
                    @error('name')<p class="text-[11px] text-red-600">{{ $message }}</p>@enderror
                </div>

                <div data-other-software-source class="flex flex-col gap-3">
                    <span class="text-xs font-bold">روش دریافت فایل <span class="text-red-600">*</span></span>

                    <div role="group" aria-label="روش دریافت فایل" class="inline-flex w-fit max-w-full items-center gap-1 rounded-xl border border-dx-border bg-dx-surface-alt p-1">
                        <label class="cursor-pointer rounded-lg border border-transparent px-3.5 py-2 text-xs font-semibold text-dx-muted transition-colors hover:text-dx-ink has-[:checked]:border-dx-navy has-[:checked]:bg-dx-navy has-[:checked]:text-white has-[:checked]:shadow-sm">
                            <input type="radio" name="file_source" value="upload" class="sr-only" @checked($source === 'upload')>
                            <span class="inline-flex items-center gap-1.5"><x-icon name="cloud_upload" class="text-[16px]" />آپلود فایل</span>
                        </label>
                        <label class="cursor-pointer rounded-lg border border-transparent px-3.5 py-2 text-xs font-semibold text-dx-muted transition-colors hover:text-dx-ink has-[:checked]:border-dx-navy has-[:checked]:bg-dx-navy has-[:checked]:text-white has-[:checked]:shadow-sm">
                            <input type="radio" name="file_source" value="link" class="sr-only" @checked($source === 'link')>
                            <span class="inline-flex items-center gap-1.5"><x-icon name="link" class="text-[16px]" />لینک مستقیم</span>
                        </label>
                    </div>

                    <div data-source-panel="upload" class="flex flex-col gap-1.5" @if ($source !== 'upload') hidden @endif>
                        <label for="software-file" class="cursor-pointer rounded-xl border-2 border-dashed border-dx-border hover:border-dx-orange bg-white p-4 flex flex-wrap items-center justify-between gap-3">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <x-icon name="cloud_upload" class="text-dx-orange text-[22px] shrink-0" />
                                <span data-file-pick-label data-empty="برای انتخاب فایل EXE کلیک کنید" class="text-xs font-bold text-dx-ink break-all">{{ $editing?->file_path ? 'فایل فعلی: '.$editing->file_name : 'برای انتخاب فایل EXE کلیک کنید' }}</span>
                            </span>
                            <span class="px-3 py-1.5 rounded-lg bg-dx-surface-alt border border-dx-border text-[11px] font-bold">انتخاب فایل</span>
                        </label>
                        <input id="software-file" name="file" type="file" data-file-pick data-current="{{ $editing?->file_path ? $editing->file_name : '' }}" accept=".exe" class="sr-only" @disabled($source !== 'upload')>
                        <p class="text-[11px] text-dx-muted">فایل EXE تا سقف ۵۰۰ مگابایت روی هاست سایت ذخیره می‌شود.</p>
                        @error('file')<p class="text-[11px] text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div data-source-panel="link" class="flex flex-col gap-1.5" @if ($source !== 'link') hidden @endif>
                        <label for="software-file-url" class="text-xs font-bold">نشانی مستقیم فایل (URL)</label>
                        <input id="software-file-url" name="file_url" type="url" dir="ltr" value="{{ old('file_url', $editing?->file_url) }}" maxlength="2048" placeholder="https://example.com/files/software.exe" class="{{ $inputClass }}" @disabled($source !== 'link')>
                        <p class="text-[11px] text-dx-muted">لینک مستقیم دانلود با HTTP یا HTTPS؛ فایل روی هاست سایت ذخیره نمی‌شود.</p>
                        @error('file_url')<p class="text-[11px] text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-dx-border">
                    <button type="button" data-close-dialog class="px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-xs font-bold">انصراف</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold"><x-icon name="save" class="text-[17px]" /><span data-submit-label>{{ $editing ? 'ذخیره تغییرات' : 'ذخیره نرم‌افزار' }}</span></button>
                </div>
            </form>
        </div>
    </dialog>

    @include('admin.partials.delete-dialog', ['title' => 'حذف نرم‌افزار', 'note' => 'فایل اجرایی مربوط به این نرم‌افزار نیز حذف می‌شود و این عملیات قابل بازگشت نیست.'])
@endsection
