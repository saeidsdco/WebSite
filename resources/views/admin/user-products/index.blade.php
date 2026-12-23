@extends('layouts.panel')

@php
    use App\Models\ReleaseFile;
    use App\Support\Fa;

    $fa = fn ($n) => Fa::digits($n);

    // پنجره بعد از خطای اعتبارسنجی با همان مقدارها دوباره باز می‌شود
    $reopen = $errors->any();
    $editingId = old('editing_id');
    $editing = $editingId ? $items->firstWhere('id', (int) $editingId) : null;
    $formAction = $editing ? route('admin.users.products.update', $editing) : route('admin.users.products.store', $user);
    $checked = fn (string $name, bool $default) => old('_dialog') ? (bool) old($name) : $default;

    $inputClass = 'w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs text-dx-ink focus:border-emerald-600 focus:ring-emerald-600 aria-invalid:border-red-600 aria-invalid:bg-red-50/70';
    $switch = "relative shrink-0 w-10 h-5 rounded-full bg-slate-300 transition-colors after:content-[''] after:absolute after:top-0.5 after:right-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:-translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500/40";
    $badge = 'px-2.5 py-1 rounded-full border font-bold text-[11px] whitespace-nowrap';
@endphp

@section('title', 'محصولات کاربر — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'محصولات کاربر')
@section('panel_subtitle', $user->name)

@section('content')

    {{-- کاربر انتخاب‌شده + جابه‌جایی سریع بین کاربران --}}
    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-11 h-11 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-base font-extrabold flex items-center justify-center shrink-0" aria-hidden="true">{{ mb_substr($user->name ?: '؟', 0, 1) }}</div>
            <div class="flex flex-col gap-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-headline text-base font-extrabold text-dx-ink">{{ $user->name }}</h2>
                    <span dir="ltr" class="px-2 py-0.5 rounded-full bg-slate-100 text-dx-muted text-[11px] font-bold tabular-nums">{{ $fa($user->mobile ?? '—') }}</span>
                    @unless ($user->is_active)
                        <span class="{{ $badge }} bg-rose-50 border-rose-200 text-rose-700">حساب غیرفعال</span>
                    @endunless
                </div>
                <span class="text-xs text-dx-muted">{{ $user->company_name ?: 'بدون نام شرکت' }}</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <select data-nav-select aria-label="انتخاب کاربر دیگر" class="w-full sm:w-64 rounded-xl border border-dx-border bg-dx-surface-alt py-2 pr-3 pl-9 bg-[position:left_0.6rem_center] text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                @foreach ($users as $other)
                    <option value="{{ route('admin.users.products', $other) }}" @selected($other->id === $user->id)>{{ $other->name }}{{ $other->company_name ? ' — '.$other->company_name : '' }}</option>
                @endforeach
            </select>
            <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface-alt hover:bg-slate-100 text-xs font-bold text-dx-ink transition-colors whitespace-nowrap">
                <x-icon name="arrow_forward" class="text-[16px]" />
                <span>بازگشت به لیست کاربران</span>
            </a>
        </div>
    </section>

    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-2.5">
                <h2 class="font-headline text-base font-extrabold text-dx-ink">محصولات تخصیص‌داده‌شده به کاربر</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($items->count()) }} محصول</span>
            </div>
            <button type="button" data-form-dialog-open="user-product-dialog" data-action="{{ route('admin.users.products.store', $user) }}" data-method="POST" data-dialog-title="افزودن محصول به کاربر" data-submit-label="ذخیره محصول" data-field-product_id="" data-field-group_no="0" data-field-support_expires_at="" data-field-install_limit="۱" data-field-is_active="1" data-field-is_demo="0" data-field-config="" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors whitespace-nowrap">
                <x-icon name="add_circle" class="text-[18px]" />
                <span>افزودن محصول</span>
            </button>
        </div>

        @if ($items->count())
            <div class="p-5 grid grid-cols-1 xl:grid-cols-2 gap-4">
                @foreach ($items as $item)
                    @php($expired = $item->supportExpired())
                    <article class="rounded-2xl border border-dx-border bg-white p-4 flex flex-col gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-orange-50 border border-orange-200 text-dx-orange flex items-center justify-center shrink-0">
                                    <x-icon name="inventory_2" class="text-[20px]" />
                                </div>
                                <div class="flex flex-col gap-1 min-w-0">
                                    <h3 class="font-headline text-sm font-extrabold text-dx-ink">{{ $item->product->name }}</h3>
                                    <span class="text-[11px] text-dx-muted">کلید محصول: <span dir="ltr" class="font-mono font-bold tabular-nums">{{ $fa($item->product->code) }}</span></span>
                                </div>
                            </div>
                            <div class="flex flex-wrap justify-end gap-1.5">
                                @if ($item->is_active)
                                    <span class="{{ $badge }} bg-emerald-50 border-emerald-200 text-emerald-700">فعال</span>
                                @else
                                    <span class="{{ $badge }} bg-rose-50 border-rose-200 text-rose-700">غیرفعال</span>
                                @endif
                                @if ($item->is_demo)
                                    <span class="{{ $badge }} bg-amber-50 border-amber-200 text-amber-800">دمو</span>
                                @else
                                    <span class="{{ $badge }} bg-blue-50 border-blue-200 text-dx-blue">عملیاتی</span>
                                @endif
                            </div>
                        </div>

                        <dl class="grid grid-cols-3 gap-2 text-xs">
                            <div class="rounded-xl bg-dx-surface-alt border border-dx-border p-2.5 flex flex-col gap-1">
                                <dt class="text-[11px] text-dx-muted">گروه</dt>
                                <dd class="font-bold text-dx-ink">{{ $item->group_label }}</dd>
                            </div>
                            <div class="rounded-xl border p-2.5 flex flex-col gap-1 {{ $expired ? 'bg-amber-50 border-amber-200' : 'bg-dx-surface-alt border-dx-border' }}">
                                <dt class="text-[11px] text-dx-muted">پایان پشتیبانی</dt>
                                <dd class="font-bold tabular-nums {{ $expired ? 'text-amber-800' : 'text-dx-ink' }}">{{ Fa::jalali($item->support_expires_at) }}@if ($expired) <span class="font-semibold text-[11px]">(تمام شده)</span>@endif</dd>
                            </div>
                            <div class="rounded-xl bg-dx-surface-alt border border-dx-border p-2.5 flex flex-col gap-1">
                                <dt class="text-[11px] text-dx-muted">نصب مجاز</dt>
                                <dd class="font-bold text-dx-ink tabular-nums">{{ $fa($item->install_limit) }} سیستم</dd>
                            </div>
                        </dl>

                        @if ($item->config)
                            <div class="flex flex-col gap-1">
                                <span class="text-[11px] text-dx-muted">کانفیگ</span>
                                <pre dir="ltr" class="rounded-xl bg-dx-surface-alt border border-dx-border p-2.5 text-[11px] font-mono text-dx-ink text-left whitespace-pre-wrap break-all max-h-24 overflow-y-auto">{{ $item->config }}</pre>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-dx-border mt-auto">
                            <a href="{{ route('admin.users.sessions', $item) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-[11px] font-bold text-dx-navy transition-colors">
                                <x-icon name="devices" class="text-[15px] text-dx-orange" />
                                <span>نشست‌ها ({{ $fa($item->active_sessions_count) }} فعال از {{ $fa($item->sessions_count) }})</span>
                            </a>
                            <div class="inline-flex items-center gap-2">
                                <button type="button" aria-label="ویرایش {{ $item->product->name }}" title="ویرایش" data-form-dialog-open="user-product-dialog" data-action="{{ route('admin.users.products.update', $item) }}" data-method="PUT" data-editing-id="{{ $item->id }}" data-dialog-title="ویرایش محصول کاربر" data-submit-label="ذخیره تغییرات" data-field-product_id="{{ $item->product_id }}" data-field-group_no="{{ $item->group_no }}" data-field-support_expires_at="{{ $item->support_expires_at ? Fa::jalali($item->support_expires_at) : '' }}" data-field-install_limit="{{ $fa($item->install_limit) }}" data-field-is_active="{{ $item->is_active ? '1' : '0' }}" data-field-is_demo="{{ $item->is_demo ? '1' : '0' }}" data-field-config="{{ $item->config }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-navy transition-colors">
                                    <x-icon name="edit" class="text-[16px]" />
                                </button>
                                <button type="button" aria-label="حذف {{ $item->product->name }}" title="حذف" data-form-dialog-open="delete-dialog" data-action="{{ route('admin.users.products.destroy', $item) }}" data-method="DELETE" data-name="{{ $item->product->name }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-red-200 bg-red-50/60 hover:bg-red-100 text-red-600 transition-colors">
                                    <x-icon name="delete" class="text-[16px]" />
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <p class="p-8 text-center text-xs text-dx-muted">هنوز محصولی به این کاربر تخصیص داده نشده است. روی دکمه «افزودن محصول» کلیک کنید.</p>
        @endif
    </section>

    {{-- پنجره‌ی افزودن / ویرایش محصول کاربر --}}
    <dialog id="user-product-dialog" aria-labelledby="user-product-dialog-title" @if ($reopen) data-auto-open @endif class="m-auto w-[calc(100%-2rem)] max-w-xl p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <div class="flex flex-col max-h-[92dvh]">
            <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/60 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-icon name="inventory_2" class="text-[19px]" />
                    </div>
                    <div class="flex flex-col min-w-0">
                        <h3 id="user-product-dialog-title" data-dialog-title class="font-headline text-sm font-extrabold text-dx-ink">{{ $editing ? 'ویرایش محصول کاربر' : 'افزودن محصول به کاربر' }}</h3>
                        <span class="text-[11px] text-dx-muted truncate">{{ $user->name }}</span>
                    </div>
                </div>
                <button type="button" data-close-dialog aria-label="بستن پنجره" class="p-1.5 rounded-lg text-dx-muted hover:text-dx-ink hover:bg-slate-200/70">
                    <x-icon name="close" class="text-[20px]" />
                </button>
            </div>

            <form method="POST" action="{{ $formAction }}" autocomplete="off" class="p-6 flex flex-col gap-4 overflow-y-auto">
                @csrf
                <input type="hidden" name="_method" value="{{ $editing ? 'PUT' : 'POST' }}" @if (! $editing) disabled @endif>
                <input type="hidden" name="_dialog" value="user-product">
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
                        <label for="up-product" class="text-xs font-bold text-dx-ink">محصول <span class="text-red-600" aria-hidden="true">*</span></label>
                        <select id="up-product" name="product_id" required @error('product_id') aria-invalid="true" @enderror class="{{ $inputClass }} pl-9 bg-[position:left_0.6rem_center]">
                            <option value="">انتخاب محصول...</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>{{ $product->name }} ({{ $fa($product->code) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="up-group" class="text-xs font-bold text-dx-ink">گروه</label>
                        <select id="up-group" name="group_no" @error('group_no') aria-invalid="true" @enderror class="{{ $inputClass }} pl-9 bg-[position:left_0.6rem_center]">
                            @foreach (ReleaseFile::GROUPS as $no => $label)
                                <option value="{{ $no }}" @selected((string) old('group_no', '0') === (string) $no)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="up-expiry" class="text-xs font-bold text-dx-ink">تاریخ پایان پشتیبانی (شمسی)</label>
                        <input id="up-expiry" name="support_expires_at" type="text" inputmode="numeric" dir="ltr" maxlength="10" value="{{ old('support_expires_at') }}" placeholder="۱۴۰۵/۱۲/۲۹" @error('support_expires_at') aria-invalid="true" @enderror class="{{ $inputClass }} text-left tabular-nums">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="up-installs" class="text-xs font-bold text-dx-ink">تعداد نصب مجاز <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="up-installs" name="install_limit" type="text" inputmode="numeric" dir="ltr" required maxlength="4" value="{{ old('install_limit', '۱') }}" @error('install_limit') aria-invalid="true" @enderror class="{{ $inputClass }} text-left tabular-nums">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="cursor-pointer flex items-center justify-between gap-3 p-3 rounded-xl border border-dx-border bg-dx-surface-alt">
                        <span class="text-xs font-bold text-dx-ink">وضعیت</span>
                        <span class="flex items-center gap-2">
                            <input type="checkbox" name="is_active" value="1" @checked($checked('is_active', true)) class="peer sr-only">
                            <span class="text-xs font-bold text-rose-700 peer-checked:hidden">غیرفعال</span>
                            <span class="text-xs font-bold text-emerald-700 hidden peer-checked:inline">فعال</span>
                            <span class="{{ $switch }} peer-checked:bg-emerald-700"></span>
                        </span>
                    </label>
                    <label class="cursor-pointer flex items-center justify-between gap-3 p-3 rounded-xl border border-dx-border bg-dx-surface-alt">
                        <span class="text-xs font-bold text-dx-ink">نوع نسخه</span>
                        <span class="flex items-center gap-2">
                            <input type="checkbox" name="is_demo" value="1" @checked($checked('is_demo', false)) class="peer sr-only">
                            <span class="text-xs font-bold text-dx-blue peer-checked:hidden">عملیاتی</span>
                            <span class="text-xs font-bold text-amber-800 hidden peer-checked:inline">دمو</span>
                            <span class="{{ $switch }} peer-checked:bg-amber-600"></span>
                        </span>
                    </label>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="up-config" class="text-xs font-bold text-dx-ink">کانفیگ (اختیاری)</label>
                    <textarea id="up-config" name="config" rows="3" maxlength="1000" dir="ltr" placeholder="تنظیمات اختصاصی این نسخه..." @error('config') aria-invalid="true" @enderror class="{{ $inputClass }} text-left font-mono leading-relaxed placeholder:font-body placeholder:text-right">{{ old('config') }}</textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-dx-border">
                    <button type="button" data-close-dialog class="px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-dx-ink text-xs font-bold transition-colors">انصراف</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                        <x-icon name="save" class="text-[17px]" />
                        <span data-submit-label>{{ $editing ? 'ذخیره تغییرات' : 'ذخیره محصول' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    @include('admin.partials.delete-dialog', ['title' => 'حذف محصول کاربر', 'note' => 'نشست‌های این محصول هم حذف می‌شوند و این عملیات قابل بازگشت نیست.'])

@endsection
