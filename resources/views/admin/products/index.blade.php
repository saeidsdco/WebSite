@extends('layouts.panel')

@section('title', 'مدیریت محصولات — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'محصولات')
@section('panel_subtitle', 'تعریف و مدیریت نرم‌افزارها و محصولات بردیا سیستم')

@section('content')

    @php
        $fa = fn ($n) => \App\Support\Fa::digits($n);
        // پنجره‌ی افزودن/ویرایش بعد از خطای اعتبارسنجی با همان مقدارها دوباره باز می‌شود
        $reopen = $errors->hasAny(['code', 'name', 'description', 'icon']);
        $editingId = old('editing_id');
        $formAction = $editingId ? route('admin.products.update', $editingId) : route('admin.products.store');
        $isPublicValue = old('_dialog') ? (bool) old('is_public') : true;
        $editingProduct = $editingId ? $products->firstWhere('id', $editingId) : null;
        $previewUrl = $editingProduct?->icon_url;
    @endphp

    {{-- شاخص‌ها --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-dx-surface border border-dx-border rounded-2xl p-4 flex items-center justify-between gap-3">
            <div class="flex flex-col gap-1">
                <span class="text-xs font-semibold text-dx-muted">کل محصولات تعریف‌شده</span>
                <span class="font-headline text-2xl font-extrabold text-dx-ink">{{ $fa($total) }} محصول</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                <x-icon name="inventory_2" class="text-[22px]" />
            </div>
        </div>
        <div class="bg-dx-surface border border-dx-border rounded-2xl p-4 flex items-center justify-between gap-3">
            <div class="flex flex-col gap-1">
                <span class="text-xs font-semibold text-dx-muted">محصولات عمومی</span>
                <span class="font-headline text-2xl font-extrabold text-dx-ink">{{ $fa($publicCount) }} محصول</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 border border-blue-200 text-dx-blue flex items-center justify-center shrink-0">
                <x-icon name="public" class="text-[22px]" />
            </div>
        </div>
        <div class="bg-dx-surface border border-dx-border rounded-2xl p-4 flex items-center justify-between gap-3">
            <div class="flex flex-col gap-1">
                <span class="text-xs font-semibold text-dx-muted">مجموع نرم‌افزارهای فعال</span>
                <span class="font-headline text-2xl font-extrabold text-dx-ink">{{ $fa($activeSoftware) }} نرم‌افزار</span>
            </div>
            <div class="w-11 h-11 rounded-xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center shrink-0">
                <x-icon name="verified_user" class="text-[22px]" />
            </div>
        </div>
    </div>

    {{-- فهرست محصولات --}}
    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-2.5">
                <h2 class="font-headline text-base font-extrabold text-dx-ink">لیست نرم‌افزارها و محصولات</h2>
                <span data-filter-count class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold">{{ $fa($total) }} مورد</span>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div role="group" aria-label="وضعیت محصول" class="flex items-center gap-1 p-1 rounded-xl bg-dx-surface-alt border border-dx-border">
                    @foreach (['all' => 'همه', 'public' => 'عمومی', 'private' => 'خصوصی'] as $value => $label)
                        <button type="button" data-filter-btn data-filter-value="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="px-3 py-1.5 rounded-lg text-xs transition-colors aria-pressed:bg-dx-surface aria-pressed:text-dx-ink aria-pressed:shadow-xs aria-pressed:font-bold aria-[pressed=false]:text-dx-muted aria-[pressed=false]:hover:text-dx-ink aria-[pressed=false]:font-semibold">{{ $label }}</button>
                    @endforeach
                </div>

                <div class="relative w-full sm:w-56">
                    <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-filter-search type="search" autocomplete="off" aria-label="جستجوی محصول" placeholder="جستجوی نام یا کلید..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                </div>

                <button type="button" data-form-dialog-open="product-dialog" data-action="{{ route('admin.products.store') }}" data-method="POST" data-dialog-title="افزودن محصول جدید" data-dialog-subtitle="کلید محصول، نام، توضیحات و وضعیت دسترسی را وارد کنید." data-submit-label="افزودن محصول" data-field-code="" data-icon-url="" data-field-name="" data-field-description="" data-field-is_public="1" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                    <x-icon name="add_circle" class="text-[18px]" />
                    <span>افزودن محصول</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                        <th class="py-3.5 px-5">نام و کلید محصول</th>
                        <th class="py-3.5 px-4">توضیحات</th>
                        <th class="py-3.5 px-4">مشتریان فعال</th>
                        <th class="py-3.5 px-4">وضعیت</th>
                        <th class="py-3.5 px-5 text-left">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dx-border text-xs">
                    @foreach ($products as $product)
                        <tr data-filter-item data-filter-category="{{ $product->is_public ? 'public' : 'private' }}" data-search="{{ $product->name }} {{ $product->description }} {{ $product->code }} {{ $fa($product->code) }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <x-product-icon :product="$product" size="w-11 h-11" />
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-bold text-dx-ink text-sm">{{ $product->name }}</span>
                                        <span class="text-[11px] text-dx-muted tabular-nums">کلید: {{ $fa($product->code) }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4 text-dx-muted max-w-xs">{{ $product->description ?: '—' }}</td>
                            <td class="py-4 px-4 font-semibold text-dx-ink whitespace-nowrap">{{ $fa(0) }} مشتری</td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if ($product->is_public)
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[11px]">عمومی</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold text-[11px]">خصوصی</span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-left whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" aria-label="ویرایش" title="ویرایش" data-form-dialog-open="product-dialog" data-action="{{ route('admin.products.update', $product) }}" data-method="PUT" data-editing-id="{{ $product->id }}" data-dialog-title="ویرایش محصول: {{ $product->name }}" data-dialog-subtitle="اطلاعات محصول را ویرایش و ذخیره کنید." data-submit-label="ذخیره تغییرات" data-field-code="{{ $fa($product->code) }}" data-icon-url="{{ $product->icon_url }}" data-field-name="{{ $product->name }}" data-field-description="{{ $product->description }}" data-field-is_public="{{ $product->is_public ? '1' : '0' }}" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-navy transition-colors">
                                        <x-icon name="edit" class="text-[18px]" />
                                    </button>
                                    <button type="button" aria-label="حذف" title="حذف" data-form-dialog-open="delete-dialog" data-action="{{ route('admin.products.destroy', $product) }}" data-method="DELETE" data-name="{{ $product->name }}" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-red-200 bg-red-50/60 hover:bg-red-100 text-red-600 transition-colors">
                                        <x-icon name="delete" class="text-[18px]" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @if (! $products->count())
                        <tr>
                            <td colspan="5" class="p-8 text-center text-xs text-dx-muted">هیچ محصولی ثبت نشده است. روی دکمه «افزودن محصول» کلیک کنید.</td>
                        </tr>
                    @endif

                    <tr data-filter-empty hidden>
                        <td colspan="5" class="p-8 text-center text-xs text-dx-muted">محصولی با این عبارت یا وضعیت یافت نشد.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- پنجره‌ی افزودن / ویرایش محصول --}}
    <dialog id="product-dialog" aria-labelledby="product-dialog-title" @if ($reopen) data-auto-open @endif class="m-auto w-[calc(100%-2rem)] max-w-2xl p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <div class="flex flex-col max-h-[90dvh] overflow-y-auto">
            <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/70 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-icon name="add_box" class="text-[19px]" />
                    </div>
                    <div class="flex flex-col">
                        <h3 id="product-dialog-title" data-dialog-title class="font-headline text-sm font-extrabold text-dx-ink">{{ $editingId ? 'ویرایش محصول' : 'افزودن محصول جدید' }}</h3>
                        <span data-dialog-subtitle class="text-[11px] text-dx-muted">{{ $editingId ? 'اطلاعات محصول را ویرایش و ذخیره کنید.' : 'کلید محصول، نام، توضیحات و وضعیت دسترسی را وارد کنید.' }}</span>
                    </div>
                </div>
                <button type="button" data-close-dialog aria-label="بستن پنجره" class="p-1.5 rounded-lg text-dx-muted hover:text-dx-ink hover:bg-slate-200/70">
                    <x-icon name="close" class="text-[20px]" />
                </button>
            </div>

            <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                @csrf
                <input type="hidden" name="_method" value="{{ $editingId ? 'PUT' : 'POST' }}" @if (! $editingId) disabled @endif>
                <input type="hidden" name="_dialog" value="product">
                <input type="hidden" name="editing_id" value="{{ $editingId }}">

                <div class="md:col-span-2">
                    <x-panel-field name="name" id="product-name" label="نام محصول" placeholder="مثلاً: اتوماسیون فروش و پخش مویرگی" required />
                </div>

                <x-panel-field name="code" id="product-code" label="کلید محصول" inputmode="numeric" data-fa-digits ltr digits required />

                <div class="md:col-span-2">
                    <x-panel-field name="description" id="product-description" label="توضیحات" placeholder="توضیحات کوتاه درباره محصول..." />
                </div>

                <div class="flex flex-col gap-1.5">
                    <span class="text-xs font-bold text-dx-ink">وضعیت</span>
                    <label class="group h-[42px] px-3 rounded-xl border border-dx-border bg-dx-surface-alt flex items-center justify-between gap-3 cursor-pointer">
                        <input type="checkbox" name="is_public" value="1" role="switch" class="sr-only" @checked($isPublicValue)>
                        <span class="text-xs font-bold text-amber-700 group-has-[:checked]:hidden">خصوصی</span>
                        <span class="hidden text-xs font-bold text-emerald-700 group-has-[:checked]:inline">عمومی</span>
                        <span dir="ltr" aria-hidden="true" class="relative inline-flex h-6 w-11 shrink-0 rounded-full bg-slate-300 transition-colors duration-200 group-has-[:checked]:bg-emerald-600 group-has-[:focus-visible]:ring-2 group-has-[:focus-visible]:ring-emerald-500/40">
                            <span class="pointer-events-none absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform duration-200 group-has-[:checked]:translate-x-5"></span>
                        </span>
                    </label>
                </div>

                <div class="md:col-span-3 flex flex-col gap-2 min-w-0">
                    <span class="text-xs font-bold text-dx-ink">آیکن محصول (PNG) <span class="text-red-600" aria-hidden="true">*</span></span>
                    <div class="flex items-center gap-4">
                        <div class="w-20 h-20 rounded-2xl border border-dx-border bg-white flex items-center justify-center overflow-hidden shrink-0">
                            <img data-icon-preview-img @if ($previewUrl) src="{{ $previewUrl }}" @endif alt="پیش‌نمایش آیکن" class="{{ $previewUrl ? '' : 'hidden' }} w-full h-full object-contain p-1.5">
                            <x-icon data-icon-preview-placeholder name="inventory_2" class="{{ $previewUrl ? 'hidden' : '' }} text-dx-muted text-[30px]" />
                        </div>
                        <div class="flex flex-col gap-1.5 min-w-0">
                            <label for="product-icon" class="inline-flex self-start items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface-alt hover:bg-slate-100 text-xs font-bold text-dx-ink transition-colors cursor-pointer">
                                <x-icon name="upload" class="text-[17px]" />
                                <span>انتخاب فایل PNG</span>
                            </label>
                            <input id="product-icon" type="file" name="icon" accept="image/png" data-icon-input data-original-url="{{ $previewUrl }}" @if (! $editingId) required @endif class="sr-only">
                            <span data-icon-filename class="text-[11px] text-dx-muted">{{ $previewUrl ? 'آیکن فعلی حفظ می‌شود، مگر فایل جدیدی انتخاب کنید.' : 'فایلی انتخاب نشده است.' }}</span>
                            <p class="text-[11px] text-dx-muted leading-relaxed">PNG (ترجیحاً با پس‌زمینه شفاف)، حداقل ۶۴×۶۴ و حداکثر ۱۰۲۴×۱۰۲۴ پیکسل، حداکثر ۵۱۲ کیلوبایت.</p>
                            <p data-icon-error class="hidden text-[11px] font-semibold text-red-700"></p>
                            @error('icon')
                                <p class="text-[11px] font-semibold text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="md:col-span-3 flex items-center justify-end gap-2.5 pt-3 border-t border-dx-border">
                    <button type="button" data-close-dialog class="px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-xs font-bold text-dx-muted hover:text-dx-ink transition-colors">انصراف</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                        <x-icon name="save" class="text-[17px]" />
                        <span data-submit-label>{{ $editingId ? 'ذخیره تغییرات' : 'افزودن محصول' }}</span>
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
                <p class="text-sm text-dx-muted leading-8">آیا از حذف <span data-delete-name class="font-bold text-dx-ink"></span> مطمئن هستید؟ این عملیات قابل بازگشت نیست.</p>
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
