@extends('layouts.panel')

@section('title', 'مدیریت آموزش‌ها — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'مدیریت آموزش‌ها')
@section('panel_subtitle', 'انتشار ویدیوها و مقالات آموزشی سایت و پنل کاربر')

@section('content')

    @php
        use App\Models\Tutorial;
        use App\Support\Fa;
        use App\Support\RichText;

        $fa = fn ($n) => Fa::digits($n);
        $tagJson = fn ($names) => json_encode(array_values($names), JSON_UNESCAPED_UNICODE);

        // پنجره‌ی افزودن/ویرایش بعد از خطای اعتبارسنجی با همان مقدارها دوباره باز می‌شود
        $reopen = $errors->hasAny(['product_id', 'tags', 'published_at', 'title', 'kind', 'duration', 'source', 'url', 'file', 'content']);
        $editingId = old('editing_id');
        $editing = $editingId ? $tutorials->firstWhere('id', (int) $editingId) : null;
        $formAction = $editing ? route('admin.tutorials.update', $editing) : route('admin.tutorials.store');
        $checked = fn (string $name) => old('_dialog') ? (bool) old($name) : true;
        $kind = old('kind', 'video');
        $source = old('source', 'aparat');
        $currentFile = $editing?->file_path ? $editing->file_name : '';
        $emptyFile = 'فایل فشرده را انتخاب کنید (فقط ZIP)';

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

                <button type="button" data-form-dialog-open="tutorial-dialog" data-action="{{ route('admin.tutorials.store') }}" data-method="POST" data-dialog-title="افزودن آموزش جدید" data-dialog-subtitle="ویدیو یا مقاله آموزشی را برای سایت عمومی و پنل کاربر ثبت کنید." data-submit-label="انتشار آموزش" data-field-product_id="" data-field-title="" data-field-kind="video" data-field-published_at="{{ today()->toDateString() }}" data-tags="[]" data-field-duration="" data-field-source="aparat" data-field-url="" data-field-content="" data-field-show_public="1" data-field-show_portal="1" data-file-name="" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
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
                        <th class="py-3.5 px-4">نوع و منبع</th>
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
                                    <div class="w-9 h-9 rounded-xl border flex items-center justify-center shrink-0 {{ $tutorial->kind === 'video' ? 'bg-orange-50 border-orange-200 text-dx-orange' : 'bg-blue-50 border-blue-200 text-dx-blue' }}">
                                        <x-icon :name="$tutorial->kind === 'video' ? 'videocam' : 'article'" class="text-[19px]" />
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
                                @if ($tutorial->kind === 'article')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200 text-dx-blue font-bold text-[11px]">مقاله متنی</span>
                                @elseif ($tutorial->source === 'aparat')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-orange-50 border border-orange-200 text-dx-orange font-bold text-[11px]">ویدیو · آپارات</span>
                                @elseif ($tutorial->source === 'upload')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold text-[11px]">ویدیو · فایل ZIP</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 font-bold text-[11px]">ویدیو · بدون فایل</span>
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
                                    <button type="button" aria-label="ویرایش" title="ویرایش" data-form-dialog-open="tutorial-dialog" data-action="{{ route('admin.tutorials.update', $tutorial) }}" data-method="PUT" data-editing-id="{{ $tutorial->id }}" data-dialog-title="ویرایش آموزش" data-dialog-subtitle="{{ $tutorial->title }}" data-submit-label="ذخیره تغییرات" data-field-product_id="{{ $tutorial->product_id }}" data-field-title="{{ $tutorial->title }}" data-field-published_at="{{ $tutorial->published_at?->format('Y-m-d') }}" data-tags="{{ $tagJson($tutorial->tags->pluck('name')->all()) }}" data-field-kind="{{ $tutorial->kind === 'article' ? 'article' : 'video' }}" data-field-duration="{{ $tutorial->duration }}" data-field-source="{{ $tutorial->source === 'upload' ? 'upload' : 'aparat' }}" data-field-url="{{ $tutorial->url }}" data-field-content="{{ RichText::sanitize((string) $tutorial->content) }}" data-field-show_public="{{ $tutorial->show_public ? '1' : '0' }}" data-field-show_portal="{{ $tutorial->show_portal ? '1' : '0' }}" data-file-name="{{ $tutorial->file_path ? $tutorial->file_name : '' }}" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-dx-navy transition-colors">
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
    <dialog id="tutorial-dialog" aria-labelledby="tutorial-dialog-title" @if ($reopen) data-auto-open @endif class="m-auto w-[calc(100%-2rem)] max-w-3xl p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
        <div class="flex flex-col max-h-[92dvh]">
            <div class="px-6 py-4 border-b border-dx-border bg-dx-surface-alt/60 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center shrink-0">
                        <x-icon name="video_library" class="text-[19px]" />
                    </div>
                    <div class="flex flex-col min-w-0">
                        <h3 id="tutorial-dialog-title" data-dialog-title class="font-headline text-sm font-extrabold text-dx-ink">{{ $editing ? 'ویرایش آموزش' : 'افزودن آموزش جدید' }}</h3>
                        <span data-dialog-subtitle class="text-[11px] text-dx-muted truncate">{{ $editing ? $editing->title : 'ویدیو یا مقاله آموزشی را برای سایت عمومی و پنل کاربر ثبت کنید.' }}</span>
                    </div>
                </div>
                <button type="button" data-close-dialog aria-label="بستن پنجره" class="p-1.5 rounded-lg text-dx-muted hover:text-dx-ink hover:bg-slate-200/70">
                    <x-icon name="close" class="text-[20px]" />
                </button>
            </div>

            <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="group/kind p-6 flex flex-col gap-4 overflow-y-auto">
                @csrf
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
                        <label for="tutorial-published-at" class="text-xs font-bold text-dx-ink">تاریخ انتشار</label>
                        <input id="tutorial-published-at" name="published_at" type="date" required value="{{ old('published_at', $editing?->published_at?->format('Y-m-d') ?? today()->toDateString()) }}" class="{{ $inputClass }}">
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

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach (['video' => ['ویدیوی آموزشی', 'لینک آپارات یا فایل فشرده', 'videocam'], 'article' => ['مقاله متنی', 'راهنمای گام‌به‌گام متنی', 'article']] as $value => [$label, $hint, $icon])
                        <label class="cursor-pointer rounded-xl border border-dx-border bg-dx-surface-alt p-3 flex items-center gap-3 transition-colors hover:border-dx-blue has-[:checked]:border-dx-orange has-[:checked]:bg-orange-50/50 has-[:checked]:ring-1 has-[:checked]:ring-dx-orange has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-emerald-500/40">
                            <input type="radio" name="kind" value="{{ $value }}" class="sr-only" @checked($kind === $value)>
                            <x-icon :name="$icon" class="text-[22px] text-dx-navy shrink-0" />
                            <span class="flex flex-col">
                                <span class="text-xs font-bold text-dx-ink">{{ $label }}</span>
                                <span class="text-[11px] text-dx-muted">{{ $hint }}</span>
                            </span>
                        </label>
                    @endforeach
                    <div class="flex flex-col gap-1.5">
                        <label for="tutorial-duration" class="text-xs font-bold text-dx-ink">مدت ویدیو / زمان مطالعه</label>
                        <input id="tutorial-duration" name="duration" type="text" maxlength="30" value="{{ old('duration') }}" placeholder="مثلاً: ۱۴:۲۰ یا ۶ دقیقه" class="{{ $inputClass }}">
                    </div>
                </div>

                {{-- منبع ویدیو: آپارات یا فایل ZIP (نمایش کادرها فقط با CSS و وضعیت radio؛ برای مقاله پنهان است) --}}
                <div class="group/src rounded-xl bg-dx-surface-alt border border-dx-border p-4 flex flex-col gap-3 group-has-[[value=article]:checked]/kind:hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-dx-ink">منبع ویدیو</span>
                        <div role="radiogroup" aria-label="منبع ویدیو" class="flex items-center gap-2">
                            @foreach (['aparat' => 'لینک آپارات', 'upload' => 'آپلود فایل در سایت'] as $value => $label)
                                <label class="px-3 py-1 rounded-lg border text-[11px] cursor-pointer transition-colors bg-dx-surface border-dx-border text-dx-muted font-semibold hover:text-dx-ink has-[:checked]:bg-dx-navy has-[:checked]:border-dx-navy has-[:checked]:text-white has-[:checked]:font-bold has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-emerald-500/40">
                                    <input type="radio" name="source" value="{{ $value }}" class="sr-only" @checked($source === $value)>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5 group-has-[[value=upload]:checked]/src:hidden">
                        <label for="tutorial-url" class="text-xs font-bold text-dx-ink">آدرس ویدیو در آپارات</label>
                        <div class="relative">
                            <x-icon name="link" class="text-dx-muted text-[17px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input id="tutorial-url" name="url" type="url" dir="ltr" maxlength="1000" value="{{ old('url') }}" placeholder="https://www.aparat.com/v/..." @error('url') aria-invalid="true" @enderror class="{{ $inputClass }} pr-9 font-mono text-left">
                        </div>
                    </div>

                    <div class="hidden flex-col gap-1.5 group-has-[[value=upload]:checked]/src:flex">
                        <label for="tutorial-file" class="cursor-pointer rounded-xl border-2 border-dashed border-dx-border hover:border-dx-orange bg-white p-3 flex flex-wrap items-center justify-between gap-3">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <x-icon name="cloud_upload" class="text-dx-orange text-[20px] shrink-0" />
                                <span data-file-pick-label data-empty="{{ $emptyFile }}" class="text-xs font-bold text-dx-ink break-all">{{ $currentFile ? 'فایل فعلی: '.$currentFile : $emptyFile }}</span>
                            </span>
                            <span class="px-3 py-1.5 rounded-lg bg-dx-surface-alt border border-dx-border text-[11px] font-bold text-dx-ink">انتخاب فایل ZIP</span>
                        </label>
                        <input id="tutorial-file" name="file" type="file" data-file-pick data-current="{{ $currentFile }}" accept=".zip" class="sr-only">
                        <p class="text-[11px] text-dx-muted leading-relaxed">فایل‌های حجیم‌تر از حد آپلود هاست را با «لینک آپارات» ثبت کنید. اگر فایلی انتخاب نشود، منبع فعلی آموزش حفظ می‌شود.</p>
                    </div>
                </div>

                <x-rich-editor name="content" id="tutorial-content" label="توضیحات خلاصه آموزش / متن کامل مقاله" :value="old('content')" :max-length="20000" optional />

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
