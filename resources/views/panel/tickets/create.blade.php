@extends('layouts.panel')

@section('title', 'ثبت تیکت جدید — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'ثبت تیکت جدید')
@section('panel_subtitle', 'ارسال درخواست پشتیبانی فنی برای کارشناسان بردیا سیستم')

@section('panel_actions')
    <a href="{{ route('panel.tickets.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-dx-surface hover:border-dx-ink text-xs font-bold text-dx-ink transition-colors">
        <x-icon name="arrow_forward" class="text-[17px]" />
        <span>بازگشت به تیکت‌های پشتیبانی</span>
    </a>
@endsection

@section('content')

    @php
        use App\Models\Ticket;
        $selectedProduct = old('product_id', $products->first()?->id);
    @endphp

    <form method="POST" action="{{ route('panel.tickets.store') }}" enctype="multipart/form-data" class="w-full bg-dx-surface border border-dx-border rounded-2xl p-6 shadow-xs flex flex-col gap-5" data-track-upload>
        @csrf
<div data-upload-progress class="hidden rounded-xl border border-dx-border bg-dx-surface-alt p-3 flex flex-col gap-2" aria-live="polite">
                    <div class="flex items-center justify-between gap-3 text-[11px] font-semibold text-dx-muted">
                        <span data-upload-progress-label>در حال بارگذاری فایل...</span>
                        <span data-upload-progress-percent class="tabular-nums">۰٪</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="پیشرفت بارگذاری فایل" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                        <div data-upload-progress-bar class="h-full w-0 rounded-full bg-emerald-600 transition-[width] duration-150"></div>
                    </div>
                    <p data-upload-progress-status class="text-[10px] text-dx-muted">لطفاً تا پایان بارگذاری، پنجره را نبندید.</p>
                </div>


        <h2 class="font-headline text-base font-extrabold text-dx-ink pb-3 border-b border-dx-border">ارسال درخواست پشتیبانی جدید</h2>

        {{-- اگر کاربر فقط یک محصول دارد، انتخاب محصول مخفی است و خودکار همان محصول ثبت می‌شود --}}
        @if ($products->count() > 1)
            <div class="flex flex-col gap-2">
                <span class="text-xs font-bold text-dx-ink">نرم‌افزار مربوطه</span>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($products as $product)
                        <label class="cursor-pointer">
                            <input type="radio" name="product_id" value="{{ $product->id }}" @checked((string) $selectedProduct === (string) $product->id) required class="peer sr-only">
                            <span class="flex items-center gap-3 p-3.5 rounded-xl border border-dx-border bg-dx-surface-alt peer-checked:border-dx-orange peer-checked:bg-orange-50/70 transition-colors">
                                <x-product-icon :product="$product" size="w-9 h-9" />
                                <span class="flex flex-col min-w-0">
                                    <span class="text-xs font-extrabold text-dx-ink truncate">{{ $product->name }}</span>
                                    @if ($product->description)
                                        <span class="text-[11px] text-dx-muted truncate">{{ $product->description }}</span>
                                    @endif
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('product_id')
                    <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2 flex flex-col gap-1.5">
                <label for="ticket-subject" class="text-xs font-bold text-dx-ink">عنوان تیکت</label>
                <input id="ticket-subject" type="text" name="subject" value="{{ old('subject') }}" required maxlength="200" placeholder="به‌طور خلاصه موضوع درخواست یا خطا را بنویسید" @error('subject') aria-invalid="true" @enderror class="w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange aria-invalid:border-red-600 aria-invalid:bg-red-50/70">
                @error('subject')
                    <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="ticket-priority" class="text-xs font-bold text-dx-ink">اولویت</label>
                <select id="ticket-priority" name="priority" class="w-full rounded-xl border border-dx-border bg-white py-2.5 pr-3 pl-9 bg-[position:left_0.6rem_center] text-xs font-semibold text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
                    @foreach (Ticket::PRIORITIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('priority', 'normal') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('priority')
                    <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="ticket-body" class="text-xs font-bold text-dx-ink">شرح کامل درخواست</label>
            <textarea id="ticket-body" name="body" rows="6" required maxlength="5000" placeholder="توضیحات دقیق، مراحل بروز خطا یا متن پیام نمایش‌داده‌شده در نرم‌افزار را وارد کنید..." @error('body') aria-invalid="true" @enderror class="w-full rounded-xl border border-dx-border bg-white px-3.5 py-2.5 text-xs leading-7 text-dx-ink focus:border-dx-orange focus:ring-dx-orange aria-invalid:border-red-600 aria-invalid:bg-red-50/70">{{ old('body') }}</textarea>
            @error('body')
                <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col gap-1.5">
            <span class="text-xs font-bold text-dx-ink">فایل پیوست (اختیاری)</span>
            <label class="cursor-pointer rounded-xl border border-dashed border-dx-border hover:border-dx-orange bg-dx-surface-alt p-5 flex flex-col items-center text-center gap-1.5 transition-colors">
                <x-icon name="upload_file" class="text-[28px] text-dx-orange" />
                <span data-file-name="new-ticket-file" class="text-xs font-bold text-dx-ink">برای انتخاب فایل کلیک کنید</span>
                <span class="text-[11px] text-dx-muted">همه پسوندها تا سقف ۱۰ مگابایت مجاز است</span>
                <input type="file" name="attachment" data-file-label="new-ticket-file" class="sr-only">
            </label>
            @error('attachment')
                <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="pt-3 border-t border-dx-border flex items-center justify-end gap-3">
            <a href="{{ route('panel.tickets.index') }}" class="px-4 py-2.5 rounded-xl border border-dx-border hover:border-dx-ink text-xs font-bold text-dx-ink transition-colors">انصراف</a>
            <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-dx-orange hover:bg-dx-orange-hover text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                <x-icon name="send" class="text-[17px]" />
                <span>ثبت و ارسال تیکت</span>
            </button>
        </div>
    </form>

@endsection
