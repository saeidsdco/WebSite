{{-- پیام کوتاه شناور (دانلود، کپی، «به‌زودی» و ...)؛ با data-toast="متن" روی هر دکمه/لینک فعال می‌شود --}}
<div id="site-toast" role="status" aria-live="polite" class="hidden fixed bottom-6 left-6 z-50 max-w-[calc(100%-3rem)] bg-dx-navy text-white px-4 py-3 rounded-xl border border-white/15 shadow-2xl flex items-center gap-2.5 text-xs font-semibold">
    <x-icon name="check_circle" class="text-emerald-400 text-[18px]" />
    <span data-toast-text></span>
</div>
