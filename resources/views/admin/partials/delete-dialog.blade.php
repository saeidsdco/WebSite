{{-- پنجره‌ی تایید حذف مشترک صفحه‌های مدیریت: دکمه‌ی بازکننده data-form-dialog-open="delete-dialog" data-action data-name می‌دهد --}}
<dialog id="delete-dialog" aria-labelledby="delete-dialog-title" class="m-auto w-[calc(100%-2rem)] max-w-md p-0 bg-dx-surface text-dx-ink rounded-2xl border border-dx-border shadow-2xl overflow-hidden backdrop:bg-dx-obsidian/60 backdrop:backdrop-blur-sm">
    <form method="POST" action="#" class="flex flex-col">
        @csrf
        @method('DELETE')
        <div class="p-8 flex flex-col items-center text-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-red-50 border border-red-200 text-red-600 flex items-center justify-center">
                <x-icon name="delete_forever" class="text-[30px]" />
            </div>
            <h3 id="delete-dialog-title" class="font-headline text-lg font-extrabold text-dx-ink">{{ $title ?? 'تایید حذف' }}</h3>
            <p class="text-sm text-dx-muted leading-8">آیا از حذف <span data-delete-name class="font-bold text-dx-ink"></span> مطمئن هستید؟ {{ $note ?? 'این عملیات قابل بازگشت نیست.' }}</p>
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
