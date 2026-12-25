@extends('layouts.panel')

@section('title', 'مدیریت کاربران — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'مدیریت کاربران')
@section('panel_subtitle', 'تعریف، ویرایش و مدیریت دسترسی کاربران و مشتریان')

@section('content')

    @php
        $fa = fn ($n) => \App\Support\Fa::digits($n);

        // پنجره‌ی افزودن/ویرایش بعد از خطای اعتبارسنجی با همان مقدارها دوباره باز می‌شود
        $reopen = $errors->hasAny(['name', 'company_name', 'mobile', 'email', 'password', 'role']);
        $editingId = old('editing_id');
        $editingUser = $editingId ? $users->firstWhere('id', (int) $editingId) : null;
        $formAction = $editingUser ? route('admin.users.update', $editingUser) : route('admin.users.store');
        $checked = fn (string $name, bool $default) => old('_dialog') ? (bool) old($name) : $default;

        $inputClass = 'w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs text-dx-ink focus:border-emerald-600 focus:ring-emerald-600 aria-invalid:border-red-600 aria-invalid:bg-red-50/70';
        $switch = "relative shrink-0 w-10 h-5 rounded-full bg-slate-300 transition-colors after:content-[''] after:absolute after:top-0.5 after:right-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:-translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500/40";
    @endphp

    @error('delete')
        <x-form-alert type="error">{{ $message }}</x-form-alert>
    @enderror

    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-2.5">
                <h2 class="font-headline text-base font-extrabold text-dx-ink whitespace-nowrap">لیست کاربران و مشتریان</h2>
                <span data-filter-count class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($users->count()) }} مورد</span>
            </div>

            <div class="flex flex-wrap items-center md:justify-end gap-3">
                <div class="relative w-full sm:w-72">
                    <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-filter-search type="search" autocomplete="off" aria-label="جستجوی کاربر" value="{{ request('q') }}" placeholder="جستجوی نام، شرکت، موبایل یا ایمیل..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                </div>

                <button type="button" data-form-dialog-open="user-dialog" data-action="{{ route('admin.users.store') }}" data-method="POST" data-dialog-title="افزودن کاربر جدید" data-dialog-subtitle="مشخصات کاربر، نوع دسترسی و وضعیت حساب را وارد کنید." data-submit-label="ذخیره کاربر" data-field-name="" data-field-company_name="" data-field-mobile="" data-field-email="" data-field-password="" data-field-role="user" data-field-is_active="1" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                    <x-icon name="person_add" class="text-[18px]" />
                    <span>افزودن کاربر</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                        <th class="py-3.5 px-5">نام کاربر و مجموعه</th>
                        <th class="py-3.5 px-4">موبایل و ایمیل</th>
                        <th class="py-3.5 px-4">نوع کاربر</th>
                        <th class="py-3.5 px-4">وضعیت</th>
                        <th class="py-3.5 px-4">محصولات</th>
                        <th class="py-3.5 px-5 text-left">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dx-border text-xs">
                    @foreach ($users as $user)
                        @php($self = $user->is(auth()->user()))
                        <tr data-filter-item data-search="{{ $user->name }} {{ $user->company_name }} {{ $user->mobile }} {{ $fa($user->mobile ?? '') }} {{ $user->email }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-orange-50 border border-orange-200 text-dx-orange text-sm font-extrabold flex items-center justify-center shrink-0" aria-hidden="true">{{ mb_substr($user->name ?: '؟', 0, 1) }}</div>
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-bold text-dx-ink text-sm">{{ $user->name }} @if ($self)<span class="text-[11px] font-semibold text-dx-muted">(شما)</span>@endif</span>
                                        <span class="text-[11px] text-dx-muted">{{ $user->company_name ?: '—' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-semibold text-dx-ink tabular-nums" dir="ltr">{{ $fa($user->mobile ?? '—') }}</span>
                                    <span class="text-[11px] text-dx-muted font-mono" dir="ltr">{{ $user->email ?: '—' }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if ($user->role === 'admin')
                                    <span class="px-2.5 py-1 rounded-full bg-orange-50 border border-orange-200 text-dx-orange font-bold text-[11px]">مدیر</span>
                                @elseif ($user->role === 'support')
                                    <span class="px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-bold text-[11px]">پشتیبان</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-dx-surface-alt border border-dx-border text-dx-muted font-semibold text-[11px]">کاربر</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if ($user->is_active)
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold text-[11px]">فعال</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-700 font-bold text-[11px]">غیرفعال</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <a href="{{ route('admin.users.products', $user) }}" title="مشاهده و مدیریت محصولات این کاربر" class="font-semibold text-dx-navy hover:text-dx-orange underline decoration-dotted underline-offset-4">{{ $fa($user->user_products_count) }} محصول</a>
                            </td>
                            <td class="py-4 px-5 text-left whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.users.products', $user) }}" aria-label="محصولات کاربر" title="محصولات کاربر" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-orange transition-colors">
                                        <x-icon name="inventory_2" class="text-[16px]" />
                                    </a>
                                    <button type="button" aria-label="ویرایش" title="ویرایش" data-form-dialog-open="user-dialog" data-action="{{ route('admin.users.update', $user) }}" data-method="PUT" data-editing-id="{{ $user->id }}" data-dialog-title="ویرایش کاربر" data-dialog-subtitle="{{ $user->name }}" data-submit-label="ذخیره تغییرات" data-field-name="{{ $user->name }}" data-field-company_name="{{ $user->company_name }}" data-field-mobile="{{ $user->mobile }}" data-field-email="{{ $user->email }}" data-field-password="" data-field-role="{{ $user->role }}" data-field-is_active="{{ $user->is_active ? '1' : '0' }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-navy transition-colors">
                                        <x-icon name="edit" class="text-[16px]" />
                                    </button>
                                    <button type="button" aria-label="حذف" title="{{ $self ? 'امکان حذف حساب خودتان وجود ندارد' : 'حذف کاربر' }}" @if ($self) disabled aria-disabled="true" @else data-form-dialog-open="delete-dialog" data-action="{{ route('admin.users.destroy', $user) }}" data-method="DELETE" data-name="{{ $user->name }}" @endif class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-red-200 bg-red-50/60 text-red-600 transition-colors {{ $self ? 'opacity-40 cursor-not-allowed' : 'hover:bg-red-100' }}">
                                        <x-icon name="delete" class="text-[16px]" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <tr data-filter-empty hidden>
                        <td colspan="6" class="p-8 text-center text-xs text-dx-muted">کاربری با این مشخصات یافت نشد.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- پنجره‌ی افزودن / ویرایش کاربر --}}
    <dialog id="user-dialog" aria-labelledby="user-dialog-title" @if ($reopen) data-auto-open @endif class="m-auto w-[calc(100%-2rem)] max-w-xl p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <div class="flex flex-col max-h-[92dvh]">
            <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/60 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-icon name="person_add" class="text-[19px]" />
                    </div>
                    <div class="flex flex-col min-w-0">
                        <h3 id="user-dialog-title" data-dialog-title class="font-headline text-sm font-extrabold text-dx-ink">{{ $editingUser ? 'ویرایش کاربر' : 'افزودن کاربر جدید' }}</h3>
                        <span data-dialog-subtitle class="text-[11px] text-dx-muted truncate">{{ $editingUser ? $editingUser->name : 'مشخصات کاربر، نوع دسترسی و وضعیت حساب را وارد کنید.' }}</span>
                    </div>
                </div>
                <button type="button" data-close-dialog aria-label="بستن پنجره" class="p-1.5 rounded-lg text-dx-muted hover:text-dx-ink hover:bg-slate-200/70">
                    <x-icon name="close" class="text-[20px]" />
                </button>
            </div>

            <form method="POST" action="{{ $formAction }}" autocomplete="off" class="p-6 flex flex-col gap-4 overflow-y-auto">
                @csrf
                <input type="hidden" name="_method" value="{{ $editingUser ? 'PUT' : 'POST' }}" @if (! $editingUser) disabled @endif>
                <input type="hidden" name="_dialog" value="user">
                <input type="hidden" name="editing_id" value="{{ $editingUser?->id }}">

                @if ($reopen)
                    <x-form-alert type="error">
                        @foreach (collect($errors->all())->unique() as $message)
                            <span class="block">{{ $message }}</span>
                        @endforeach
                    </x-form-alert>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="user-name" class="text-xs font-bold text-dx-ink">نام و نام خانوادگی <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="user-name" name="name" type="text" required maxlength="100" value="{{ old('name') }}" placeholder="مثلاً: رضا کریمی" @error('name') aria-invalid="true" @enderror class="{{ $inputClass }}">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="user-company" class="text-xs font-bold text-dx-ink">نام شرکت / مجموعه</label>
                        <input id="user-company" name="company_name" type="text" maxlength="150" value="{{ old('company_name') }}" placeholder="مثلاً: صنایع غذایی پارس" class="{{ $inputClass }}">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="user-mobile" class="text-xs font-bold text-dx-ink">شماره موبایل (نام کاربری) <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="user-mobile" name="mobile" type="text" inputmode="numeric" dir="ltr" required maxlength="14" value="{{ old('mobile') }}" placeholder="09123456789" @error('mobile') aria-invalid="true" @enderror class="{{ $inputClass }} text-left tabular-nums">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="user-email" class="text-xs font-bold text-dx-ink">ایمیل</label>
                        <input id="user-email" name="email" type="email" dir="ltr" maxlength="255" value="{{ old('email') }}" placeholder="name@company.ir" @error('email') aria-invalid="true" @enderror class="{{ $inputClass }} text-left font-mono">
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="user-password" class="text-xs font-bold text-dx-ink">رمز عبور</label>
                    <input id="user-password" name="password" type="text" dir="ltr" autocomplete="new-password" maxlength="100" placeholder="حداقل ۸ کاراکتر (حرف و عدد)" @error('password') aria-invalid="true" @enderror class="{{ $inputClass }} text-left font-mono placeholder:font-body placeholder:text-right">
                    <p class="text-[11px] text-dx-muted leading-relaxed">برای کاربر جدید الزامی است. در ویرایش اگر خالی بماند، رمز فعلی کاربر تغییر نمی‌کند.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1.5 p-3 rounded-xl border border-dx-border bg-dx-surface-alt">
                        <label for="user-role" class="text-xs font-bold text-dx-ink">نوع دسترسی</label>
                        <select id="user-role" name="role" class="{{ $inputClass }}">
                            <option value="user" @selected(old('role', $editingUser?->role ?? 'user') === 'user')>کاربر عادی</option>
                            <option value="support" @selected(old('role', $editingUser?->role ?? 'user') === 'support')>پشتیبان</option>
                            <option value="admin" @selected(old('role', $editingUser?->role ?? 'user') === 'admin')>مدیر</option>
                        </select>
                        <span class="text-[11px] text-dx-muted">پشتیبان به مدیریت دسترسی دارد، به‌جز محصولات، کاربران، تبلیغات، گزارشات، انتشار نسخه‌ها و پیامک گروهی.</span>
                    </div>
                    <label class="cursor-pointer flex items-center justify-between gap-3 p-3 rounded-xl border border-dx-border bg-dx-surface-alt">
                        <span class="flex flex-col">
                            <span class="text-xs font-bold text-dx-ink">وضعیت حساب</span>
                            <span class="text-[11px] text-dx-muted">کاربر غیرفعال نمی‌تواند وارد شود</span>
                        </span>
                        <span class="flex items-center gap-2">
                            <input type="checkbox" name="is_active" value="1" @checked($checked('is_active', true)) class="peer sr-only">
                            <span class="text-xs font-bold text-rose-700 peer-checked:hidden">غیرفعال</span>
                            <span class="text-xs font-bold text-emerald-700 hidden peer-checked:inline">فعال</span>
                            <span class="{{ $switch }} peer-checked:bg-emerald-700"></span>
                        </span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-dx-border">
                    <button type="button" data-close-dialog class="px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-dx-ink text-xs font-bold transition-colors">انصراف</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                        <x-icon name="save" class="text-[17px]" />
                        <span data-submit-label>{{ $editingUser ? 'ذخیره تغییرات' : 'ذخیره کاربر' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    @include('admin.partials.delete-dialog', ['title' => 'حذف کاربر', 'note' => 'همه‌ی محصولات تخصیص‌داده‌شده، نشست‌ها و تیکت‌های این کاربر هم حذف می‌شوند و این عملیات قابل بازگشت نیست.'])

@endsection
