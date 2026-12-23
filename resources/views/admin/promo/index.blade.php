@extends('layouts.panel')

@section('title', 'تبلیغات و تخفیفات — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'تبلیغات و تخفیفات')
@section('panel_subtitle', 'نوار بالای منوی اصلی و مشتریان صفحه اصلی سایت')

@section('content')

    @php
        use App\Models\Client;
        use App\Models\PromoSetting;
        use App\Support\Fa;

        $fa = fn ($n) => Fa::digits($n);

        // دو فرم در این صفحه هست؛ خطاها به فرمی نشان داده می‌شوند که فرستاده شده (_dialog)
        $clientErrors = old('_dialog') === 'client' && $errors->any();
        $promoErrors = ! $clientErrors && $errors->any();
        $promoOld = old('_dialog') === 'promo';
        $value = fn (string $key) => $promoOld ? old($key) : $promo->{$key};
        $enabled = $promoOld ? (bool) old('enabled') : $promo->enabled;

        $editingId = $clientErrors ? old('editing_id') : null;
        $editing = $editingId ? $clients->firstWhere('id', (int) $editingId) : null;
        $clientAction = $editing ? route('admin.clients.update', $editing) : route('admin.clients.store');
        $clientOld = fn (string $key, $default = '') => $clientErrors ? old($key, $default) : $default;
        $activeCount = $clients->where('is_active', true)->count();
        $emptyLogo = 'انتخاب فایل لوگو (PNG، JPG یا WEBP)';
        $currentLogo = $editing?->logo_path ? 'لوگوی ثبت‌شده' : '';

        $inputClass = 'w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs text-dx-ink focus:border-emerald-600 focus:ring-emerald-600 aria-invalid:border-red-600 aria-invalid:bg-red-50/70';
        $switch = "relative shrink-0 w-10 h-5 rounded-full bg-slate-300 transition-colors after:content-[''] after:absolute after:top-0.5 after:right-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:bg-emerald-600 peer-checked:after:-translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500/40";
    @endphp

    {{-- پیش‌نمایش زنده --}}
    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <x-icon name="visibility" class="text-dx-orange text-[20px]" />
                <h2 class="font-headline text-base font-extrabold text-dx-ink">پیش‌نمایش زنده کادر بالای منوی اصلی</h2>
            </div>
            <span data-promo-preview="status" data-on="فعال و قابل مشاهده" data-off="مخفی در سایت" class="px-2.5 py-1 rounded-full border text-[11px] font-bold {{ $enabled ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-slate-100 border-dx-border text-dx-muted' }}">{{ $enabled ? 'فعال و قابل مشاهده' : 'مخفی در سایت' }}</span>
        </div>
        <div class="p-5 bg-dx-surface-alt">
            <div class="rounded-xl border border-dx-border overflow-hidden bg-dx-surface">
                <div class="overflow-x-auto">
                    <div class="min-w-[560px]">
                        @include('partials.promo-banner', ['promo' => new PromoSetting(['enabled' => $enabled, 'before_text' => $value('before_text'), 'badge_text' => $value('badge_text'), 'after_text' => $value('after_text'), 'ribbon_color' => $value('ribbon_color'), 'phones_text' => $value('phones_text')]), 'preview' => true])
                        <div class="h-12 px-6 flex items-center bg-dx-navy text-white/80 text-xs font-semibold">منوی اصلی سایت (بردیا سیستم)</div>
                    </div>
                </div>
            </div>
            <p data-promo-preview="off" @if ($enabled) hidden @endif class="mt-3 text-xs text-dx-muted leading-relaxed">نوار تبلیغات و تخفیفات مخفی است و در صفحات عمومی سایت نمایش داده نمی‌شود.</p>
        </div>
    </section>

    {{-- تنظیمات نوار --}}
    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-col gap-1">
                <h2 class="font-headline text-base font-extrabold text-dx-ink">تنظیمات کادر تبلیغات و تخفیفات</h2>
                <span class="text-xs text-dx-muted">متن، درصد تخفیف و بخش‌های قابل نمایش نوار بالای منوی اصلی را مشخص کنید.</span>
            </div>
            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                <input type="checkbox" name="enabled" value="1" form="promo-form" @checked($enabled) class="peer sr-only">
                <span class="{{ $switch }}"></span>
                <span class="text-xs font-bold text-dx-ink">نمایش کادر در بالای سایت</span>
            </label>
        </div>

        <form id="promo-form" method="POST" action="{{ route('admin.promo.update') }}" data-promo-form data-ribbons='@json(PromoSetting::RIBBONS)' class="p-5 flex flex-col gap-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="_dialog" value="promo">

            @if ($promoErrors)
                <x-form-alert type="error">
                    @foreach (collect($errors->all())->unique() as $message)
                        <span class="block">{{ $message }}</span>
                    @endforeach
                </x-form-alert>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="flex flex-col gap-1.5">
                    <label for="promo-before" class="text-xs font-bold text-dx-ink">متن پیام / قبل از روبان</label>
                    <input id="promo-before" name="before_text" type="text" maxlength="120" value="{{ $value('before_text') }}" placeholder="مثلاً: تا پایان پاییز امسال از تخفیف" @if ($promoErrors && $errors->has('before_text')) aria-invalid="true" @endif class="{{ $inputClass }}">
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="promo-badge" class="text-xs font-bold text-dx-ink">درصد / روبان (اختیاری)</label>
                    <input id="promo-badge" name="badge_text" type="text" maxlength="12" value="{{ $value('badge_text') }}" placeholder="مثلاً: ۲۰٪" class="{{ $inputClass }}">
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="promo-after" class="text-xs font-bold text-dx-ink">متن بعد از روبان (اختیاری)</label>
                    <input id="promo-after" name="after_text" type="text" maxlength="120" value="{{ $value('after_text') }}" placeholder="مثلاً: کلیه محصولات بهره‌مند شوید" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="flex flex-col gap-1.5">
                    <label for="promo-color" class="text-xs font-bold text-dx-ink">رنگ روبان تخفیف</label>
                    <select id="promo-color" name="ribbon_color" class="{{ $inputClass }} pl-9 bg-[position:left_0.6rem_center]">
                        @foreach (PromoSetting::COLORS as $key => $label)
                            <option value="{{ $key }}" @selected($value('ribbon_color') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-1.5 md:col-span-2">
                    <label for="promo-phones" class="text-xs font-bold text-dx-ink">شماره‌های تماس در سمت چپ نوار (اختیاری)</label>
                    <input id="promo-phones" name="phones_text" type="text" dir="ltr" maxlength="80" value="{{ $value('phones_text') }}" placeholder="۰۶۱-۳۲۹۰۷۵۱۴ | ۰۹۱۶۶۱۶۶۲۲۸" class="{{ $inputClass }} text-left">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 pt-3 border-t border-dx-border">
                <button type="submit" form="promo-reset-form" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-dx-ink text-xs font-bold transition-colors">
                    <x-icon name="restart_alt" class="text-[17px]" />
                    <span>بازگردانی پیش‌فرض</span>
                </button>
                <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                    <x-icon name="save" class="text-[17px]" />
                    <span>ذخیره و اعمال در سایت</span>
                </button>
            </div>
        </form>
        <form id="promo-reset-form" method="POST" action="{{ route('admin.promo.reset') }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </section>

    {{-- مشتریان و شرکت‌های همکار --}}
    <section id="clients-manager" class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-col gap-1">
                <div class="flex items-center gap-2.5">
                    <x-icon name="apartment" class="text-dx-orange text-[20px]" />
                    <h2 class="font-headline text-base font-extrabold text-dx-ink">مشتریان و شرکت‌های همکار (بخش اعتماد کسب‌وکارها)</h2>
                </div>
                <span class="text-xs text-dx-muted leading-relaxed">آرم (لوگو) و نام شرکت‌ها را اضافه، ویرایش یا حذف کنید تا در نوار مشتریان صفحه اصلی نمایش داده شوند.</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($activeCount) }} شرکت فعال</span>
                <button type="button" data-form-dialog-open="client-dialog" data-action="{{ route('admin.clients.store') }}" data-method="POST" data-dialog-title="افزودن شرکت / مشتری جدید" data-submit-label="افزودن شرکت" data-field-name="" data-field-icon="apartment" data-field-is_active="1" data-field-remove_logo="0" data-file-name="" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors whitespace-nowrap">
                    <x-icon name="add_business" class="text-[18px]" />
                    <span>افزودن شرکت جدید</span>
                </button>
            </div>
        </div>

        <div class="p-5">
            @if ($clients->count())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($clients as $client)
                        <div class="rounded-xl border border-dx-border bg-dx-surface-alt p-3 flex items-center gap-3 {{ $client->is_active ? '' : 'opacity-70' }}">
                            <span class="w-14 h-14 rounded-xl bg-white border border-dx-border text-dx-orange flex items-center justify-center shrink-0 overflow-hidden p-1">
                                @if ($client->logo_url)
                                    <img src="{{ $client->logo_url }}" alt="" class="w-full h-full object-contain" loading="lazy">
                                @else
                                    <x-icon :name="$client->icon ?: 'apartment'" class="text-[26px]" />
                                @endif
                            </span>
                            <div class="flex flex-col gap-1 min-w-0 flex-1">
                                <span class="text-sm font-bold text-dx-ink leading-relaxed break-words">{{ $client->name }}</span>
                                @if ($client->is_active)
                                    <span class="self-start px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold text-[10px]">نمایش در صفحه اصلی</span>
                                @else
                                    <span class="self-start px-2 py-0.5 rounded-full bg-slate-100 border border-dx-border text-dx-muted font-bold text-[10px]">پنهان</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" aria-label="ویرایش {{ $client->name }}" title="ویرایش" data-form-dialog-open="client-dialog" data-action="{{ route('admin.clients.update', $client) }}" data-method="PUT" data-editing-id="{{ $client->id }}" data-dialog-title="ویرایش شرکت / مشتری" data-submit-label="ذخیره تغییرات" data-field-name="{{ $client->name }}" data-field-icon="{{ $client->icon }}" data-field-is_active="{{ $client->is_active ? '1' : '0' }}" data-field-remove_logo="0" data-file-name="{{ $client->logo_path ? 'لوگوی ثبت‌شده' : '' }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-navy transition-colors">
                                    <x-icon name="edit" class="text-[16px]" />
                                </button>
                                <button type="button" aria-label="حذف {{ $client->name }}" title="حذف" data-form-dialog-open="delete-dialog" data-action="{{ route('admin.clients.destroy', $client) }}" data-method="DELETE" data-name="{{ $client->name }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-red-200 bg-red-50/60 hover:bg-red-100 text-red-600 transition-colors">
                                    <x-icon name="delete" class="text-[16px]" />
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="p-6 text-center text-xs text-dx-muted">هنوز شرکتی ثبت نشده است؛ تا وقتی شرکتی اضافه نشود، نوار مشتریان در صفحه اصلی دیده نمی‌شود.</p>
            @endif
        </div>
    </section>

    {{-- پنجره‌ی افزودن / ویرایش شرکت --}}
    <dialog id="client-dialog" aria-labelledby="client-dialog-title" @if ($clientErrors) data-auto-open @endif class="m-auto w-[calc(100%-2rem)] max-w-lg p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <div class="flex flex-col max-h-[92dvh]">
            <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/60 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-icon name="apartment" class="text-[19px]" />
                    </div>
                    <h3 id="client-dialog-title" data-dialog-title class="font-headline text-sm font-extrabold text-dx-ink">{{ $editing ? 'ویرایش شرکت / مشتری' : 'افزودن شرکت / مشتری جدید' }}</h3>
                </div>
                <button type="button" data-close-dialog aria-label="بستن پنجره" class="p-1.5 rounded-lg text-dx-muted hover:text-dx-ink hover:bg-slate-200/70">
                    <x-icon name="close" class="text-[20px]" />
                </button>
            </div>

            <form method="POST" action="{{ $clientAction }}" enctype="multipart/form-data" class="p-6 flex flex-col gap-4 overflow-y-auto">
                @csrf
                <input type="hidden" name="_method" value="{{ $editing ? 'PUT' : 'POST' }}" @if (! $editing) disabled @endif>
                <input type="hidden" name="_dialog" value="client">
                <input type="hidden" name="editing_id" value="{{ $editing?->id }}">

                @if ($clientErrors)
                    <x-form-alert type="error">
                        @foreach (collect($errors->all())->unique() as $message)
                            <span class="block">{{ $message }}</span>
                        @endforeach
                    </x-form-alert>
                @endif

                <div class="flex flex-col gap-1.5">
                    <label for="client-name" class="text-xs font-bold text-dx-ink">نام شرکت / مجموعه <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="client-name" name="name" type="text" required maxlength="120" value="{{ $clientOld('name') }}" placeholder="مثلاً: گروه صنعتی فولاد خوزستان" @if ($clientErrors && $errors->has('name')) aria-invalid="true" @endif class="{{ $inputClass }}">
                </div>

                <div class="flex flex-col gap-1.5">
                    <span class="text-xs font-bold text-dx-ink">آرم / لوگوی شرکت (اختیاری)</span>
                    <label for="client-logo" class="cursor-pointer rounded-xl border-2 border-dashed border-dx-border hover:border-dx-orange bg-white p-3 flex flex-wrap items-center justify-between gap-3">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <x-icon name="upload_file" class="text-dx-orange text-[20px] shrink-0" />
                            <span data-file-pick-label data-empty="{{ $emptyLogo }}" class="text-xs font-bold text-dx-ink break-all">{{ $currentLogo ? 'فایل فعلی: '.$currentLogo : $emptyLogo }}</span>
                        </span>
                        <span class="px-3 py-1.5 rounded-lg bg-dx-surface-alt border border-dx-border text-[11px] font-bold text-dx-ink">انتخاب فایل</span>
                    </label>
                    <input id="client-logo" name="logo" type="file" data-file-pick data-current="{{ $currentLogo }}" accept="image/png,image/jpeg,image/webp" class="sr-only">
                    <p class="text-[11px] text-dx-muted leading-relaxed">لوگوی آپلودشده به صورت خودکار در ابعاد استاندارد کادر مشتریان نمایش داده می‌شود (حداکثر ۱ مگابایت).</p>
                    <label class="inline-flex items-center gap-2 cursor-pointer text-[11px] text-dx-muted">
                        <input type="checkbox" name="remove_logo" value="1" class="w-4 h-4 rounded border-dx-border text-red-600 focus:ring-red-600">
                        <span>حذف لوگوی فعلی و نمایش آیکون جایگزین</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                    <div class="flex flex-col gap-1.5">
                        <label for="client-icon" class="text-xs font-bold text-dx-ink">آیکون جایگزین (در صورت نبود لوگو)</label>
                        <select id="client-icon" name="icon" class="{{ $inputClass }} pl-9 bg-[position:left_0.6rem_center]">
                            @foreach (Client::ICONS as $key => $label)
                                <option value="{{ $key }}" @selected($clientOld('icon', 'apartment') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="cursor-pointer flex items-center gap-3 p-3 rounded-xl border border-dx-border bg-dx-surface-alt">
                        <input type="checkbox" name="is_active" value="1" @checked($clientErrors ? (bool) old('is_active') : true) class="w-4 h-4 rounded border-dx-border text-emerald-600 focus:ring-emerald-600">
                        <span class="text-xs font-bold text-dx-ink">نمایش در صفحه اصلی</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-dx-border">
                    <button type="button" data-close-dialog class="px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-dx-ink text-xs font-bold transition-colors">انصراف</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                        <x-icon name="save" class="text-[17px]" />
                        <span data-submit-label>{{ $editing ? 'ذخیره تغییرات' : 'افزودن شرکت' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    @include('admin.partials.delete-dialog', ['title' => 'حذف شرکت از لیست', 'note' => 'این شرکت از نوار مشتریان صفحه اصلی هم برداشته می‌شود.'])

@endsection
