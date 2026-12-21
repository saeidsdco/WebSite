@props(['name', 'id', 'label', 'value' => '', 'maxLength' => 5000])
<div data-rich data-max-length="{{ $maxLength }}" data-upload-url="{{ route('admin.editor.images') }}" class="flex flex-col gap-1.5">
    <span id="{{ $id }}-label" class="text-xs font-bold text-dx-ink">{{ $label }}</span>
    <div class="dx-editor-shell">
        <div data-rich-toolbar role="toolbar" aria-label="قالب‌بندی {{ $label }}" class="dx-editor-toolbar">
            @foreach (['right' => 'راست‌چین', 'left' => 'چپ‌چین', 'center' => 'وسط‌چین', 'justify' => 'تراز دوطرفه', 'bold' => 'پررنگ', 'italic' => 'ایتالیک', 'underline' => 'زیرخط', 'strike' => 'خط‌خورده', 'heading2' => 'عنوان ۲', 'heading3' => 'عنوان ۳', 'bulletList' => 'فهرست', 'orderedList' => 'شماره‌گذاری', 'blockquote' => 'نقل‌قول', 'link' => 'لینک', 'unlink' => 'حذف لینک', 'code' => 'کد کوتاه', 'codeBlock' => 'بلوک کد', 'table' => 'جدول', 'addRow' => '+ ردیف', 'addColumn' => '+ ستون', 'deleteRow' => 'حذف ردیف', 'deleteColumn' => 'حذف ستون', 'deleteTable' => 'حذف جدول', 'image' => 'تصویر', 'clear' => 'حذف قالب', 'undo' => 'بازگشت', 'redo' => 'تکرار'] as $command => $title)
                <button type="button" data-rich-command="{{ $command }}" aria-label="{{ $title }}" title="{{ $title }}">{{ $title }}</button>
            @endforeach
            <label class="dx-editor-color">رنگ <input type="color" data-rich-color value="#b83e00" aria-label="رنگ متن"></label>
            <label class="dx-editor-color">پس‌زمینه متن <input type="color" data-rich-background value="#fef08a" aria-label="پس‌زمینه متن"></label>
            <label class="dx-editor-color">پس‌زمینه سلول <input type="color" data-rich-cell-background value="#dbeafe" aria-label="پس‌زمینه سلول"></label>
            <select data-rich-language aria-label="زبان کد">
                @foreach (['plaintext' => 'متن ساده', 'javascript' => 'JavaScript', 'typescript' => 'TypeScript', 'php' => 'PHP', 'python' => 'Python', 'sql' => 'SQL', 'bash' => 'Bash', 'json' => 'JSON', 'xml' => 'HTML/XML', 'css' => 'CSS', 'delphi' => 'Delphi'] as $key => $title)
                    <option value="{{ $key }}">{{ $title }}</option>
                @endforeach
            </select>
        </div>
        <div id="{{ $id }}" data-rich-editor aria-labelledby="{{ $id }}-label"></div>
    </div>
    <textarea name="{{ $name }}" data-rich-input hidden>{{ \App\Support\RichText::sanitize($value) }}</textarea>
    <input type="file" data-rich-image accept="image/png,image/jpeg,image/webp" hidden>
    <div data-rich-link-panel hidden class="dx-editor-link">
        <label>آدرس لینک <input type="url" data-rich-link-url dir="ltr" placeholder="https://example.com" aria-label="آدرس لینک"></label>
        <button type="button" data-rich-link-save>ثبت لینک</button>
        <button type="button" data-rich-link-cancel>انصراف</button>
    </div>
    <p class="text-[11px] text-dx-muted">برای رنگ متن، بخشی از متن را انتخاب کنید؛ برای رنگ جدول، سلول یا چند سلول را انتخاب کنید. زبان کد بعد از افزودن بلوک کد فعال می‌شود.</p>
    <p data-rich-status role="status" class="text-[11px] text-dx-muted">حداکثر {{ \App\Support\Fa::digits($maxLength) }} کاراکتر؛ تصویر PNG، JPG یا WebP تا ۵ مگابایت.</p>
    @error($name)<p id="{{ $id }}-error" class="text-[11px] text-red-700">{{ $message }}</p>@enderror
</div>
