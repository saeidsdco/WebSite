@extends('layouts.panel')

@section('title', 'معرفی ابزار — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'معرفی ابزار')
@section('panel_subtitle', 'مدیریت ابزارها، پیش‌نیازها و فایل‌های دانلودی سایت و پنل کاربر')

@section('content')

    @php
        use App\Models\Tool;

        $fa = fn ($n) => \App\Support\Fa::digits($n);
        $tagNames = $tags->pluck('name')->all();
        $tagJson = fn ($names) => json_encode(array_values($names), JSON_UNESCAPED_UNICODE);

        // پنجره‌ی افزودن/ویرایش بعد از خطای اعتبارسنجی با همان مقدارها دوباره باز می‌شود
        $fields = ['tags', 'tags.*', 'title', 'version', 'size', 'btn_label', 'badge', 'icon', 'description', 'source', 'url', 'file'];
        $reopen = $errors->hasAny($fields);
        $editingId = old('editing_id');
        $editingTool = $editingId ? $tools->firstWhere('id', (int) $editingId) : null;
        $formAction = $editingTool ? route('admin.tools.update', $editingTool) : route('admin.tools.store');
        $checked = fn (string $name) => old('_dialog') ? (bool) old($name) : true;
        $source = old('source', 'upload');
        $currentFile = $editingTool?->file_path ? $editingTool->file_name : '';
        $emptyFile = 'فایل نصبی یا ابزار را انتخاب کنید (EXE, MSI, ZIP و...)';

        $inputClass = 'w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs text-dx-ink focus:border-emerald-600 focus:ring-emerald-600 aria-invalid:border-red-600 aria-invalid:bg-red-50/70';
        $pill = 'px-2.5 py-1 rounded-full border text-[11px] transition-colors cursor-pointer';
        $pillOff = 'bg-slate-100 border-dx-border text-dx-muted line-through';
    @endphp

    {{-- نوار «منبع یکپارچه» --}}
    <section class="bg-dx-surface rounded-2xl border border-dx-border px-5 py-4 flex flex-wrap items-center justify-between gap-4 shadow-xs">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                <x-icon name="sync" class="text-[20px]" />
            </div>
            <div class="flex flex-col gap-0.5">
                <span class="text-xs md:text-sm font-extrabold text-dx-ink">منبع یکپارچه داده‌های ابزار</span>
                <span class="text-xs text-dx-muted">هر تغییر در این جدول به‌صورت خودکار در صفحه عمومی «ابزار» و منوی «ابزار مورد نیاز» پنل کاربر اعمال می‌شود.</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('tools') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface-alt hover:bg-slate-100 text-xs font-bold text-dx-ink transition-colors">
                <x-icon name="public" class="text-[16px] text-dx-orange" />
                <span>مشاهده در سایت عمومی</span>
            </a>
            {{-- صفحه‌ی «ابزار مورد نیاز» پنل کاربر هنوز ساخته نشده است --}}
            <button type="button" data-toast="صفحه «ابزار مورد نیاز» پنل کاربر به‌زودی فعال می‌شود." class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface-alt hover:bg-slate-100 text-xs font-bold text-dx-ink transition-colors">
                <x-icon name="handyman" class="text-[16px] text-dx-blue" />
                <span>مشاهده در پنل کاربر</span>
            </button>
        </div>
    </section>

    {{-- فهرست ابزارها --}}
    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-2.5">
                <h2 class="font-headline text-base font-extrabold text-dx-ink whitespace-nowrap">فهرست ابزارها و پیش‌نیازها</h2>
                <span data-filter-count class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($tools->count()) }} مورد</span>
            </div>

            <div class="flex flex-wrap items-center lg:justify-end gap-3">
                <div role="group" aria-label="دسته‌بندی ابزار" class="flex flex-wrap items-center gap-1 p-1 rounded-xl bg-dx-surface-alt border border-dx-border">
                    @foreach (['all' => 'همه'] + $tags->pluck('name', 'id')->all() as $value => $label)
                        <button type="button" data-filter-btn data-filter-value="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="px-3 py-1.5 rounded-lg text-xs whitespace-nowrap transition-colors aria-pressed:bg-dx-surface aria-pressed:text-dx-ink aria-pressed:shadow-xs aria-pressed:font-bold aria-[pressed=false]:text-dx-muted aria-[pressed=false]:hover:text-dx-ink aria-[pressed=false]:font-semibold">{{ $label }}</button>
                    @endforeach
                </div>

                <div class="relative w-full sm:w-48">
                    <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input data-filter-search type="search" autocomplete="off" aria-label="جستجوی ابزار" placeholder="جستجوی ابزار..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                </div>

                <button type="button" data-form-dialog-open="tool-dialog" data-action="{{ route('admin.tools.store') }}" data-method="POST" data-dialog-title="افزودن ابزار جدید" data-dialog-subtitle="اطلاعات ابزار را برای نمایش در سایت عمومی و پنل کاربر ثبت کنید." data-submit-label="ذخیره و انتشار" data-tags="[]" data-field-title="" data-field-version="" data-field-size="" data-field-btn_label="" data-field-badge="" data-field-icon="build" data-field-description="" data-field-source="upload" data-field-url="" data-field-show_public="1" data-field-show_portal="1" data-file-name="" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                    <x-icon name="add_circle" class="text-[18px]" />
                    <span>افزودن ابزار</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                        <th class="py-3.5 px-5">نام ابزار و مشخصات</th>
                        <th class="py-3.5 px-4">دسته‌بندی</th>
                        <th class="py-3.5 px-4">منبع فایل</th>
                        <th class="py-3.5 px-4">محل انتشار</th>
                        <th class="py-3.5 px-5 text-left">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dx-border text-xs">
                    @foreach ($tools as $tool)
                        <tr data-filter-item data-filter-category="{{ $tool->tags->pluck('id')->implode(' ') }}" data-search="{{ $tool->title }} {{ $tool->version }} {{ $tool->badge }} {{ $tool->description }} {{ $tool->tags->pluck('name')->implode(' ') }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-dx-surface-alt border border-dx-border flex items-center justify-center shrink-0">
                                        <x-icon :name="$tool->icon ?: 'build'" class="text-dx-navy text-[19px]" />
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-bold text-dx-ink text-sm">{{ $tool->title }}</span>
                                        <span class="text-[11px] text-dx-muted tabular-nums">{{ collect([$tool->version, $tool->size])->filter()->implode(' · ') ?: '—' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex flex-wrap items-center gap-1.5 max-w-56">
                                    @foreach ($tool->tags as $tag)
                                        <span class="px-2 py-0.5 rounded-lg bg-dx-surface-alt border border-dx-border text-[11px] font-semibold text-dx-muted whitespace-nowrap">{{ $tag->name }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if ($tool->source === 'link')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200 text-dx-blue font-bold text-[11px]">لینک مستقیم</span>
                                @elseif ($tool->source === 'upload')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold text-[11px]">آپلود در سایت</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 font-bold text-[11px]">بدون فایل</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <form method="POST" action="{{ route('admin.tools.toggle', $tool) }}" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" name="field" value="show_public" aria-pressed="{{ $tool->show_public ? 'true' : 'false' }}" title="تغییر وضعیت نمایش در سایت عمومی" class="{{ $pill }} {{ $tool->show_public ? 'bg-orange-50 border-orange-200 text-dx-orange font-bold' : $pillOff }}">سایت عمومی</button>
                                    <button type="submit" name="field" value="show_portal" aria-pressed="{{ $tool->show_portal ? 'true' : 'false' }}" title="تغییر وضعیت نمایش در پنل کاربر" class="{{ $pill }} {{ $tool->show_portal ? 'bg-blue-50 border-blue-200 text-dx-blue font-bold' : $pillOff }}">پنل کاربر</button>
                                </form>
                            </td>
                            <td class="py-4 px-5 text-left whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" aria-label="ویرایش" title="ویرایش" data-form-dialog-open="tool-dialog" data-action="{{ route('admin.tools.update', $tool) }}" data-method="PUT" data-editing-id="{{ $tool->id }}" data-dialog-title="ویرایش ابزار" data-dialog-subtitle="{{ $tool->title }}" data-submit-label="ذخیره تغییرات" data-tags="{{ $tagJson($tool->tags->pluck('name')->all()) }}" data-field-title="{{ $tool->title }}" data-field-version="{{ $tool->version }}" data-field-size="{{ $tool->size }}" data-field-btn_label="{{ $tool->btn_label }}" data-field-badge="{{ $tool->badge }}" data-field-icon="{{ isset(Tool::ICONS[$tool->icon]) ? $tool->icon : 'build' }}" data-field-description="{{ $tool->description }}" data-field-source="{{ $tool->source === 'link' ? 'link' : 'upload' }}" data-field-url="{{ $tool->url }}" data-field-show_public="{{ $tool->show_public ? '1' : '0' }}" data-field-show_portal="{{ $tool->show_portal ? '1' : '0' }}" data-file-name="{{ $tool->file_path ? $tool->file_name : '' }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-navy transition-colors">
                                        <x-icon name="edit" class="text-[16px]" />
                                    </button>
                                    <button type="button" aria-label="حذف" title="حذف" data-form-dialog-open="delete-dialog" data-action="{{ route('admin.tools.destroy', $tool) }}" data-method="DELETE" data-name="{{ $tool->title }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-red-200 bg-red-50/60 hover:bg-red-100 text-red-600 transition-colors">
                                        <x-icon name="delete" class="text-[16px]" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @if (! $tools->count())
                        <tr>
                            <td colspan="5" class="p-8 text-center text-xs text-dx-muted">هیچ ابزاری ثبت نشده است. روی دکمه «افزودن ابزار» کلیک کنید.</td>
                        </tr>
                    @endif

                    <tr data-filter-empty hidden>
                        <td colspan="5" class="p-8 text-center text-xs text-dx-muted">ابزاری با این مشخصات یافت نشد.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- پنجره‌ی افزودن / ویرایش ابزار --}}
    <dialog id="tool-dialog" aria-labelledby="tool-dialog-title" @if ($reopen) data-auto-open @endif class="m-auto w-[calc(100%-2rem)] max-w-2xl p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <div class="flex flex-col max-h-[92dvh]">
            <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/60 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-icon name="build" class="text-[19px]" />
                    </div>
                    <div class="flex flex-col min-w-0">
                        <h3 id="tool-dialog-title" data-dialog-title class="font-headline text-sm font-extrabold text-dx-ink">{{ $editingTool ? 'ویرایش ابزار' : 'افزودن ابزار جدید' }}</h3>
                        <span data-dialog-subtitle class="text-[11px] text-dx-muted truncate">{{ $editingTool ? $editingTool->title : 'اطلاعات ابزار را برای نمایش در سایت عمومی و پنل کاربر ثبت کنید.' }}</span>
                    </div>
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

                <input type="hidden" name="_method" value="{{ $editingTool ? 'PUT' : 'POST' }}" @if (! $editingTool) disabled @endif>
                <input type="hidden" name="_dialog" value="tool">
                <input type="hidden" name="editing_id" value="{{ $editingTool?->id }}">

                @if ($reopen)
                    <x-form-alert type="error">
                        @foreach (collect($errors->all())->unique() as $message)
                            <span class="block">{{ $message }}</span>
                        @endforeach
                    </x-form-alert>
                @endif

                <div class="flex flex-col gap-1.5">
                    <label for="tool-title" class="text-xs font-bold text-dx-ink">نام ابزار <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="tool-title" name="title" type="text" required maxlength="150" value="{{ old('title') }}" placeholder="مثلاً: نرم‌افزار AnyDesk (انی‌دسک)" @error('title') aria-invalid="true" @enderror class="{{ $inputClass }}">
                </div>

                <x-tag-input name="tags" id="tool-tags" label="دسته‌بندی" :suggestions="$tagNames" placeholder="نام دسته‌بندی را بنویسید و Enter بزنید" />

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="tool-version" class="text-xs font-bold text-dx-ink">نسخه</label>
                        <input id="tool-version" name="version" type="text" maxlength="60" value="{{ old('version') }}" placeholder="مثلاً: نسخه ۸.۱.۰" class="{{ $inputClass }}">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="tool-size" class="text-xs font-bold text-dx-ink">حجم و سیستم‌عامل</label>
                        <input id="tool-size" name="size" type="text" maxlength="80" value="{{ old('size') }}" placeholder="مثلاً: حجم: ۴.۸ مگابایت · ویندوز" class="{{ $inputClass }}">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="tool-btn-label" class="text-xs font-bold text-dx-ink">عنوان دکمه دانلود</label>
                        <input id="tool-btn-label" name="btn_label" type="text" maxlength="50" value="{{ old('btn_label') }}" placeholder="مثلاً: دانلود ابزار" class="{{ $inputClass }}">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="tool-badge" class="text-xs font-bold text-dx-ink">برچسب کارت (Badge)</label>
                        <input id="tool-badge" name="badge" type="text" maxlength="50" value="{{ old('badge') }}" placeholder="مثلاً: پشتیبانی آنلاین / الزامی" class="{{ $inputClass }}">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="tool-icon" class="text-xs font-bold text-dx-ink">آیکن ابزار</label>
                        <select id="tool-icon" name="icon" class="{{ $inputClass }} pl-9 bg-[position:left_0.6rem_center]">
                            @foreach (Tool::ICONS as $value => $label)
                                <option value="{{ $value }}" @selected(old('icon', 'build') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- منبع فایل دانلود: آپلود یا لینک (نمایش کادرها فقط با CSS و وضعیت radio) --}}
                <div class="group/src rounded-xl bg-dx-surface-alt border border-dx-border p-4 flex flex-col gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-dx-ink">منبع فایل دانلود</span>
                        <div role="radiogroup" aria-label="منبع فایل دانلود" class="flex items-center gap-2">
                            @foreach (['upload' => 'آپلود فایل در سایت', 'link' => 'لینک مستقیم دانلود'] as $value => $label)
                                <label class="px-3 py-1 rounded-lg border text-[11px] cursor-pointer transition-colors bg-dx-surface border-dx-border text-dx-muted font-semibold hover:text-dx-ink has-[:checked]:bg-dx-navy has-[:checked]:border-dx-navy has-[:checked]:text-white has-[:checked]:font-bold has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-emerald-500/40">
                                    <input type="radio" name="source" value="{{ $value }}" class="sr-only" @checked($source === $value)>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5 group-has-[[value=link]:checked]/src:hidden">
                        <label for="tool-file" class="cursor-pointer rounded-xl border-2 border-dashed border-dx-border hover:border-dx-orange bg-white p-3 flex flex-wrap items-center justify-between gap-3">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <x-icon name="cloud_upload" class="text-dx-orange text-[20px] shrink-0" />
                                <span data-file-pick-label data-empty="{{ $emptyFile }}" class="text-xs font-bold text-dx-ink break-all">{{ $currentFile ? 'فایل فعلی: '.$currentFile : $emptyFile }}</span>
                            </span>
                            <span class="px-3 py-1.5 rounded-lg bg-dx-surface-alt border border-dx-border text-[11px] font-bold text-dx-ink">انتخاب فایل</span>
                        </label>
                        <input id="tool-file" name="file" type="file" data-file-pick data-current="{{ $currentFile }}" accept="{{ collect(Tool::EXTENSIONS)->map(fn ($e) => '.'.$e)->implode(',') }}" class="sr-only">
                        <p class="text-[11px] text-dx-muted leading-relaxed">فایل‌های حجیم‌تر از حد آپلود هاست را با «لینک مستقیم دانلود» ثبت کنید. اگر فایلی انتخاب نشود، منبع فعلی ابزار حفظ می‌شود.</p>
                    </div>

                    <div class="hidden flex-col gap-1.5 group-has-[[value=link]:checked]/src:flex">
                        <label for="tool-url" class="text-xs font-bold text-dx-ink">آدرس مستقیم فایل</label>
                        <div class="relative">
                            <x-icon name="link" class="text-dx-muted text-[17px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input id="tool-url" name="url" type="url" dir="ltr" maxlength="1000" value="{{ old('url') }}" placeholder="https://dl.bardiasys.ir/tools/..." @error('url') aria-invalid="true" @enderror class="{{ $inputClass }} pr-9 font-mono text-left">
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <span class="text-xs font-bold text-dx-ink">محل نمایش ابزار</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="cursor-pointer flex items-center gap-3 p-3 rounded-xl border border-dx-border bg-dx-surface-alt hover:border-dx-orange/50 transition-colors">
                            <input type="checkbox" name="show_public" value="1" @checked($checked('show_public')) class="w-4 h-4 rounded border-dx-border text-emerald-600 focus:ring-emerald-600">
                            <span class="flex flex-col">
                                <span class="text-xs font-bold text-dx-ink">صفحه عمومی سایت (ابزار)</span>
                                <span class="text-[11px] text-dx-muted">نمایش برای همه بازدیدکنندگان سایت</span>
                            </span>
                        </label>
                        <label class="cursor-pointer flex items-center gap-3 p-3 rounded-xl border border-dx-border bg-dx-surface-alt hover:border-dx-blue/50 transition-colors">
                            <input type="checkbox" name="show_portal" value="1" @checked($checked('show_portal')) class="w-4 h-4 rounded border-dx-border text-emerald-600 focus:ring-emerald-600">
                            <span class="flex flex-col">
                                <span class="text-xs font-bold text-dx-ink">پنل کاربری (ابزار مورد نیاز)</span>
                                <span class="text-[11px] text-dx-muted">نمایش برای مشتریان در پورتال</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="tool-desc" class="text-xs font-bold text-dx-ink">توضیحات ابزار</label>
                    <textarea id="tool-desc" name="description" rows="2" maxlength="500" placeholder="توضیح کوتاه درباره کاربرد این ابزار یا پیش‌نیاز..." class="{{ $inputClass }}">{{ old('description') }}</textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-dx-border">
                    <button type="button" data-close-dialog class="px-4 py-2 rounded-xl border border-dx-border bg-white hover:bg-dx-surface-alt text-dx-ink text-xs font-bold transition-colors">انصراف</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                        <x-icon name="publish" class="text-[17px]" />
                        <span data-submit-label>{{ $editingTool ? 'ذخیره تغییرات' : 'ذخیره و انتشار' }}</span>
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
