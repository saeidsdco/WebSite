@extends('layouts.panel')

@section('title', 'انتشار نسخه‌ها — بردیا سیستم | سیگما پلاس')
@section('panel_title', 'انتشار نسخه‌ها')
@section('panel_subtitle', 'فایل‌های نصبی و آپدیت‌های هر محصول')

@section('content')

    @php
        use App\Support\Fa;

        $fa = fn ($n) => Fa::digits($n);
    @endphp

    <section class="bg-dx-surface border border-dx-border rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-dx-border flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-2.5">
                <h2 class="font-headline text-base font-extrabold text-dx-ink">انتخاب محصول جهت انتشار نسخه</h2>
                <span data-filter-count data-unit="محصول" class="px-2.5 py-0.5 rounded-full bg-slate-100 text-dx-muted text-xs font-bold whitespace-nowrap">{{ $fa($products->count()) }} محصول</span>
            </div>
            <div class="relative w-full md:w-72">
                <x-icon name="search" class="text-dx-muted text-[18px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input data-filter-search type="search" autocomplete="off" aria-label="جستجوی محصول" placeholder="جستجوی نام محصول یا کلید..." class="w-full pr-9 pl-3 py-2 rounded-xl bg-dx-surface-alt border border-dx-border text-xs text-dx-ink focus:border-dx-orange focus:ring-dx-orange">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-dx-surface-alt border-b border-dx-border text-[11px] font-bold text-dx-muted">
                        <th class="py-3.5 px-5">کلید</th>
                        <th class="py-3.5 px-4">نام محصول</th>
                        <th class="py-3.5 px-4">آخرین نسخه</th>
                        <th class="py-3.5 px-4">تعداد فایل‌های نصبی</th>
                        <th class="py-3.5 px-5 text-left">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dx-border text-xs">
                    @foreach ($products as $product)
                        @php($latest = $product->latestReleaseVersion())
                        <tr data-filter-item data-search="{{ $product->name }} {{ $product->description }} {{ $product->code }} {{ $fa($product->code) }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-4 px-5 font-mono font-bold text-dx-muted whitespace-nowrap tabular-nums"><span dir="ltr">#{{ $fa($product->code) }}</span></td>
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-3">
                                    <x-product-icon :product="$product" size="w-9 h-9" />
                                    <div class="flex flex-col gap-0.5 max-w-sm">
                                        <span class="font-bold text-dx-ink text-sm">{{ $product->name }}</span>
                                        @if ($product->description)
                                            <span class="text-[11px] text-dx-muted leading-relaxed">{{ $product->description }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if ($latest)
                                    <span class="px-2.5 py-1 rounded-full bg-orange-50 border border-orange-200 text-dx-orange font-bold text-[11px] tabular-nums">نسخه <span dir="ltr">{{ $fa($latest) }}</span></span>
                                @else
                                    <span class="text-dx-muted">منتشر نشده</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 font-semibold text-dx-ink whitespace-nowrap">{{ $fa($product->releaseFiles->count()) }} فایل نصبی</td>
                            <td class="py-4 px-5 text-left whitespace-nowrap">
                                <a href="{{ route('admin.releases.files', $product) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dx-border bg-white hover:bg-slate-100 text-xs font-bold text-dx-navy transition-colors">
                                    <x-icon name="folder_zip" class="text-[16px] text-dx-orange" />
                                    <span>فایل‌های نصبی</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach

                    @if (! $products->count())
                        <tr>
                            <td colspan="5" class="p-8 text-center text-xs text-dx-muted">هنوز محصولی ثبت نشده است. ابتدا از بخش «محصولات» یک محصول اضافه کنید.</td>
                        </tr>
                    @endif

                    <tr data-filter-empty hidden>
                        <td colspan="5" class="p-8 text-center text-xs text-dx-muted">محصولی با این مشخصات یافت نشد.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

@endsection
