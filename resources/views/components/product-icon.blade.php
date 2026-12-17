{{--
    آیکن محصول (فایل PNG بارگذاری‌شده توسط مدیر) — در همه‌ی جاهایی که محصول نشان داده می‌شود از این کامپوننت استفاده کن:
    <x-product-icon :product="$product" size="w-10 h-10" />
    اگر محصولی هنوز آیکن ندارد (محصولات قدیمی)، آیکن پیش‌فرض نشان داده می‌شود.
--}}
@props(['product', 'size' => 'w-10 h-10'])
<span {{ $attributes->class(['inline-flex items-center justify-center shrink-0 rounded-xl border border-dx-border bg-white overflow-hidden', $size]) }}>
    @if ($product->icon_url)
        <img src="{{ $product->icon_url }}" alt="" aria-hidden="true" loading="lazy" class="w-full h-full object-contain p-1">
    @else
        <x-icon name="inventory_2" class="text-dx-muted text-[22px]" />
    @endif
</span>
