@props(['name', 'id', 'label', 'value' => '', 'maxLength' => 5000, 'optional' => false, 'compact' => false, 'height' => null, 'minHeight' => null, 'maxHeight' => null])
@php
    $textColors = ['#0f172a', '#475569', '#dc2626', '#ea580c', '#ca8a04', '#16a34a', '#0d9488', '#2563eb', '#7c3aed', '#db2777'];
    $bgColors = ['#fef08a', '#dcfce7', '#dbeafe', '#fee2e2', '#f3e8ff', '#ffedd5', '#ccfbf1', '#fce7f3', '#f1f5f9', '#e2e8f0'];
    $languages = ['plaintext' => 'متن ساده', 'javascript' => 'JavaScript', 'typescript' => 'TypeScript', 'php' => 'PHP', 'python' => 'Python', 'sql' => 'SQL', 'bash' => 'Bash', 'json' => 'JSON', 'xml' => 'HTML/XML', 'css' => 'CSS', 'delphi' => 'Delphi'];
@endphp
<div data-rich @if ($optional) data-optional @endif data-max-length="{{ $maxLength }}" data-upload-url="{{ route('admin.editor.images') }}" class="flex flex-col gap-1.5">
    <span id="{{ $id }}-label" class="text-xs font-bold text-dx-ink">{{ $label }}</span>
    <div class="dx-editor-shell {{ $compact ? 'dx-editor-shell-compact' : '' }}" data-rich-shell style="--dx-editor-height: {{ $height ?? ($compact ? '96px' : 'auto') }}; --dx-editor-min-height: {{ $minHeight ?? ($compact ? '76px' : '220px') }}; --dx-editor-max-height: {{ $maxHeight ?? '420px' }}">
        <div data-rich-toolbar role="toolbar" aria-label="قالب‌بندی {{ $label }}" class="dx-editor-toolbar">
            <div class="dx-editor-group">
                <button type="button" class="dx-editor-btn" data-rich-command="undo" aria-label="بازگشت" title="بازگشت">
                    <svg viewBox="0 0 24 24"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11"/></svg>
                </button>
                <button type="button" class="dx-editor-btn" data-rich-command="redo" aria-label="تکرار" title="تکرار">
                    <svg viewBox="0 0 24 24"><path d="m15 14 5-5-5-5"/><path d="M20 9H9.5A5.5 5.5 0 0 0 4 14.5A5.5 5.5 0 0 0 9.5 20H13"/></svg>
                </button>
            </div>

            <div class="dx-editor-group">
                <button type="button" class="dx-editor-btn" data-rich-command="bold" aria-label="ضخیم" title="ضخیم">
                    <svg viewBox="0 0 24 24"><path d="M6 12h9a4 4 0 0 1 0 8H7a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h7a4 4 0 0 1 0 8"/></svg>
                </button>
                <button type="button" class="dx-editor-btn" data-rich-command="italic" aria-label="مورب" title="مورب">
                    <svg viewBox="0 0 24 24"><line x1="19" x2="10" y1="4" y2="4"/><line x1="14" x2="5" y1="20" y2="20"/><line x1="15" x2="9" y1="4" y2="20"/></svg>
                </button>
                <button type="button" class="dx-editor-btn" data-rich-command="underline" aria-label="زیرخط" title="زیرخط">
                    <svg viewBox="0 0 24 24"><path d="M6 4v6a6 6 0 0 0 12 0V4"/><line x1="4" x2="20" y1="20" y2="20"/></svg>
                </button>
                <button type="button" class="dx-editor-btn" data-rich-command="strike" aria-label="خط‌خورده" title="خط‌خورده">
                    <svg viewBox="0 0 24 24"><path d="M16 4H9a3 3 0 0 0-2.83 4"/><path d="M14 12a4 4 0 0 1 0 8H6"/><line x1="4" x2="20" y1="12" y2="12"/></svg>
                </button>
            </div>

            <div class="dx-editor-group">
                <div class="dx-editor-dropdown">
                    <button type="button" class="dx-editor-btn" data-rich-popover-toggle="color" aria-haspopup="true" aria-expanded="false" aria-label="رنگ متن" title="رنگ متن">
                        <span class="dx-editor-color-indicator">
                            <svg viewBox="0 0 24 24" class="dx-editor-svg-sm"><path d="M4 19L12 4l8 15"/><path d="M7.5 13h9"/></svg>
                            <span class="dx-editor-color-bar" data-rich-color-bar style="background:#dc2626"></span>
                        </span>
                        <svg class="dx-editor-caret" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="dx-editor-popover dx-editor-popover-palette" data-rich-popover="color" hidden>
                        <div class="dx-editor-popover-title"><span>پالت رنگ متن</span><span class="dx-editor-popover-badge">ثابت</span></div>
                        <div class="dx-editor-swatch-grid">
                            @foreach ($textColors as $hex)
                                <button type="button" class="dx-editor-swatch" data-rich-text-color="{{ $hex }}" style="background:{{ $hex }}" aria-label="رنگ متن {{ $hex }}" title="{{ $hex }}"></button>
                            @endforeach
                        </div>
                        <button type="button" class="dx-editor-popover-reset" data-rich-color-clear>✕ حذف رنگ متن</button>
                    </div>
                </div>

                <div class="dx-editor-dropdown">
                    <button type="button" class="dx-editor-btn" data-rich-popover-toggle="bg" aria-haspopup="true" aria-expanded="false" aria-label="رنگ پس‌زمینه" title="رنگ پس‌زمینه متن و جدول">
                        <span class="dx-editor-color-indicator">
                            <svg viewBox="0 0 24 24" class="dx-editor-svg-sm"><path d="m9 11-6 6v3h9l3-3"/><path d="m22 12-4.6 4.6a2 2 0 0 1-2.8 0l-5.2-5.2a2 2 0 0 1 0-2.8L14 4"/></svg>
                            <span class="dx-editor-color-bar" data-rich-bg-bar style="background:#facc15"></span>
                        </span>
                        <svg class="dx-editor-caret" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="dx-editor-popover dx-editor-popover-palette" data-rich-popover="bg" hidden>
                        <div class="dx-editor-popover-title"><span>پالت پس‌زمینه (متن و جدول)</span><span class="dx-editor-popover-badge">ثابت</span></div>
                        <div class="dx-editor-bg-modes" data-rich-bg-modes hidden>
                            <button type="button" data-rich-bg-mode="text" aria-pressed="true">متن</button>
                            <button type="button" data-rich-bg-mode="cell" aria-pressed="false">سلول جدول</button>
                        </div>
                        <div class="dx-editor-swatch-grid">
                            @foreach ($bgColors as $hex)
                                <button type="button" class="dx-editor-swatch" data-rich-bg-color="{{ $hex }}" style="background:{{ $hex }}" aria-label="رنگ پس‌زمینه {{ $hex }}" title="{{ $hex }}"></button>
                            @endforeach
                        </div>
                        <button type="button" class="dx-editor-popover-reset" data-rich-bg-clear>✕ حذف رنگ پس‌زمینه</button>
                    </div>
                </div>
            </div>

            <div class="dx-editor-group">
                <div class="dx-editor-dropdown">
                    <button type="button" class="dx-editor-btn" data-rich-popover-toggle="align" aria-haspopup="true" aria-expanded="false" aria-label="ترازبندی" title="ترازبندی">
                        <span data-rich-align-icon>
                            <svg viewBox="0 0 24 24"><line x1="21" x2="3" y1="6" y2="6"/><line x1="21" x2="9" y1="12" y2="12"/><line x1="21" x2="7" y1="18" y2="18"/></svg>
                        </span>
                        <svg class="dx-editor-caret" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="dx-editor-popover dx-editor-popover-menu" data-rich-popover="align" hidden>
                        <div class="dx-editor-popover-title"><span>ترازبندی</span></div>
                        <button type="button" class="dx-editor-menu-item" data-rich-command="right">
                            <svg viewBox="0 0 24 24"><line x1="21" x2="3" y1="6" y2="6"/><line x1="21" x2="9" y1="12" y2="12"/><line x1="21" x2="7" y1="18" y2="18"/></svg>
                            <span>راست‌چین</span>
                        </button>
                        <button type="button" class="dx-editor-menu-item" data-rich-command="center">
                            <svg viewBox="0 0 24 24"><line x1="21" x2="3" y1="6" y2="6"/><line x1="17" x2="7" y1="12" y2="12"/><line x1="19" x2="5" y1="18" y2="18"/></svg>
                            <span>وسط‌چین</span>
                        </button>
                        <button type="button" class="dx-editor-menu-item" data-rich-command="left">
                            <svg viewBox="0 0 24 24"><line x1="21" x2="3" y1="6" y2="6"/><line x1="15" x2="3" y1="12" y2="12"/><line x1="17" x2="3" y1="18" y2="18"/></svg>
                            <span>چپ‌چین</span>
                        </button>
                        <button type="button" class="dx-editor-menu-item" data-rich-command="justify">
                            <svg viewBox="0 0 24 24"><line x1="21" x2="3" y1="6" y2="6"/><line x1="21" x2="3" y1="12" y2="12"/><line x1="21" x2="3" y1="18" y2="18"/></svg>
                            <span>تراز دوطرفه</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="dx-editor-group">
                <button type="button" class="dx-editor-btn" data-rich-command="bulletList" aria-label="لیست نقطه‌ای" title="لیست نقطه‌ای">
                    <svg viewBox="0 0 24 24"><line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/></svg>
                </button>
                <button type="button" class="dx-editor-btn" data-rich-command="orderedList" aria-label="لیست شماره‌دار" title="لیست شماره‌دار">
                    <svg viewBox="0 0 24 24"><line x1="10" x2="21" y1="6" y2="6"/><line x1="10" x2="21" y1="12" y2="12"/><line x1="10" x2="21" y1="18" y2="18"/><path d="M4 6h1v4"/><path d="M4 10h2"/><path d="M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/></svg>
                </button>
            </div>

            <div class="dx-editor-group">
                <button type="button" class="dx-editor-btn" data-rich-command="link" aria-label="درج پیوند" title="درج / ویرایش پیوند">
                    <svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                </button>
                <button type="button" class="dx-editor-btn" data-rich-command="image" aria-label="درج تصویر" title="درج تصویر">
                    <svg viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                </button>
                <button type="button" class="dx-editor-btn" data-rich-command="codeBlock" aria-label="درج بلوک کد" title="درج بلوک کد">
                    <svg viewBox="0 0 24 24"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                </button>
                <div class="dx-editor-dropdown">
                    <button type="button" class="dx-editor-btn" data-rich-popover-toggle="table" aria-haspopup="true" aria-expanded="false" aria-label="جدول" title="جدول">
                        <svg viewBox="0 0 24 24"><path d="M12 3v18"/><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/></svg>
                        <svg class="dx-editor-caret" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="dx-editor-popover dx-editor-popover-menu" data-rich-popover="table" hidden>
                        <div class="dx-editor-popover-title"><span>جدول</span></div>
                        <button type="button" class="dx-editor-menu-item" data-rich-command="table"><span>درج جدول ۳×۳</span></button>
                        <button type="button" class="dx-editor-menu-item" data-rich-command="addRow"><span>افزودن ردیف</span></button>
                        <button type="button" class="dx-editor-menu-item" data-rich-command="addColumn"><span>افزودن ستون</span></button>
                        <button type="button" class="dx-editor-menu-item" data-rich-command="deleteRow"><span>حذف ردیف</span></button>
                        <button type="button" class="dx-editor-menu-item" data-rich-command="deleteColumn"><span>حذف ستون</span></button>
                        <button type="button" class="dx-editor-menu-item dx-editor-menu-danger" data-rich-command="deleteTable"><span>حذف جدول</span></button>
                    </div>
                </div>
            </div>

            <div class="dx-editor-group">
                <button type="button" class="dx-editor-btn" data-rich-command="clear" aria-label="حذف قالب‌بندی" title="حذف قالب‌بندی">
                    <svg viewBox="0 0 24 24"><path d="m7 21-4.3-4.3c-1-1-1-2.5 0-3.4l9.6-9.6c1-1 2.5-1 3.4 0l5.6 5.6c1 1 1 2.5 0 3.4L13 21"/><path d="M22 21H7"/><path d="m5 11 9 9"/></svg>
                </button>
                <button type="button" class="dx-editor-btn" data-rich-fullscreen aria-label="تمام‌صفحه" title="تمام‌صفحه">
                    <svg viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></svg>
                </button>
            </div>
        </div>

        <div class="dx-editor-code-bar" data-rich-code-bar hidden>
            <span>زبان بلوک کد:</span>
            <select data-rich-language aria-label="زبان کد">
                @foreach ($languages as $key => $title)
                    <option value="{{ $key }}">{{ $title }}</option>
                @endforeach
            </select>
        </div>

        <div id="{{ $id }}" data-rich-editor aria-labelledby="{{ $id }}-label"></div>


        <div data-rich-resize role="separator" aria-orientation="horizontal" aria-label="تغییر ارتفاع ویرایشگر" tabindex="0" title="برای تغییر ارتفاع بکشید">
            <span aria-hidden="true"></span>
        </div>

        <div class="dx-editor-statusbar">
            <span data-rich-count>۰ / {{ \App\Support\Fa::digits($maxLength) }} کاراکتر</span>
            <span data-rich-status role="status">آماده برای ذخیره</span>
        </div>
    </div>

    <textarea name="{{ $name }}" data-rich-input hidden>{{ \App\Support\RichText::sanitize($value) }}</textarea>
    <input type="file" data-rich-image accept="image/png,image/jpeg,image/webp" hidden>

    <div data-rich-link-panel hidden class="dx-editor-link-backdrop">
        <div class="dx-editor-link-dialog" role="dialog" aria-modal="true" aria-label="درج و ویرایش پیوند">
            <div class="dx-editor-link-header">
                <span>درج / ویرایش پیوند</span>
                <button type="button" data-rich-link-cancel aria-label="بستن" class="dx-editor-link-close">✕</button>
            </div>
            <div class="dx-editor-link-body">
                <div class="dx-editor-field">
                    <label for="{{ $id }}-link-text">متن نمایشی پیوند (نام لینک)</label>
                    <input id="{{ $id }}-link-text" type="text" data-rich-link-text placeholder="مثلاً: اینجا را کلیک کنید">
                </div>
                <div class="dx-editor-field">
                    <label for="{{ $id }}-link-url">آدرس پیوند (URL)</label>
                    <input id="{{ $id }}-link-url" type="text" data-rich-link-url dir="ltr" data-keep-latin class="is-ltr" placeholder="https://example.com/docs">
                </div>
                <div class="dx-editor-field-row">
                    <div class="dx-editor-field">
                        <label for="{{ $id }}-link-target">نحوه باز شدن</label>
                        <select id="{{ $id }}-link-target" data-rich-link-target>
                            <option value="_blank">تب جدید</option>
                            <option value="_self">همین صفحه</option>
                        </select>
                    </div>
                    <div class="dx-editor-field">
                        <label for="{{ $id }}-link-hash">شناسه / بخش (اختیاری)</label>
                        <input id="{{ $id }}-link-hash" type="text" data-rich-link-hash dir="ltr" data-keep-latin class="is-ltr" placeholder="#firewall">
                    </div>
                </div>
                <p data-rich-link-error hidden class="dx-editor-link-error"></p>
            </div>
            <div class="dx-editor-link-footer">
                <button type="button" data-rich-link-remove hidden class="dx-editor-btn-danger">حذف پیوند</button>
                <div class="dx-editor-link-actions">
                    <button type="button" data-rich-link-cancel class="dx-editor-btn-cancel">انصراف</button>
                    <button type="button" data-rich-link-save class="dx-editor-btn-save">ذخیره پیوند</button>
                </div>
            </div>
        </div>
    </div>

    @error($name)<p id="{{ $id }}-error" class="text-[11px] text-red-700">{{ $message }}</p>@enderror
</div>
