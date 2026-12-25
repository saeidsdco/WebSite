import { EditorState, Plugin } from '@tiptap/pm/state';
import { Fragment, Slice } from '@tiptap/pm/model';
import { Editor, Extension, mergeAttributes } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { TextStyle } from '@tiptap/extension-text-style';
import Color from '@tiptap/extension-color';
import TextAlign from '@tiptap/extension-text-align';
import Highlight from '@tiptap/extension-highlight';
import Image from '@tiptap/extension-image';
import { Table, TableRow, TableCell, TableHeader } from '@tiptap/extension-table';
import CodeBlockLowlight from '@tiptap/extension-code-block-lowlight';
import { lowlight } from './rich-highlight';
import DOMPurify from 'dompurify';

const coloredCell = (extension) => extension.extend({
    addAttributes() {
        return { ...this.parent?.(), backgroundColor: {
            default: null,
            parseHTML: (element) => element.style.backgroundColor || null,
            renderHTML: (attributes) => attributes.backgroundColor ? { style: `background-color: ${attributes.backgroundColor}` } : {},
        } };
    },
});
const ALIGN_SVGS = {
    right: '<svg viewBox="0 0 24 24"><line x1="21" x2="3" y1="6" y2="6"/><line x1="21" x2="9" y1="12" y2="12"/><line x1="21" x2="7" y1="18" y2="18"/></svg>',
    center: '<svg viewBox="0 0 24 24"><line x1="21" x2="3" y1="6" y2="6"/><line x1="17" x2="7" y1="12" y2="12"/><line x1="19" x2="5" y1="18" y2="18"/></svg>',
    left: '<svg viewBox="0 0 24 24"><line x1="21" x2="3" y1="6" y2="6"/><line x1="15" x2="3" y1="12" y2="12"/><line x1="17" x2="3" y1="18" y2="18"/></svg>',
    justify: '<svg viewBox="0 0 24 24"><line x1="21" x2="3" y1="6" y2="6"/><line x1="21" x2="3" y1="12" y2="12"/><line x1="21" x2="3" y1="18" y2="18"/></svg>',
};
export const safeLink = (url) => !/[\x00-\x20\\]/.test(url) && (/^https?:\/\/[^/]+/i.test(url) || /^mailto:[^@]+@[^@]+$/i.test(url) || /^\/(?!\/)/.test(url) || /^#[a-zA-Z0-9_\-\u0600-\u06FF]+$/.test(url));
const clean = (html) => DOMPurify.sanitize(html, { USE_PROFILES: { html: true } });

const FA_DIGITS = '۰۱۲۳۴۵۶۷۸۹';
const AR_DIGITS = '٠١٢٣٤٥٦٧٨٩';
const toFaDigits = (value) => String(value)
    .replace(/[0-9]/g, (digit) => FA_DIGITS[Number(digit)])
    .replace(/[٠-٩]/g, (digit) => FA_DIGITS[AR_DIGITS.indexOf(digit)]);

/** تبدیل متن‌های موجود در محتوای غنی؛ متن داخل کد و خود آدرس‌ها تغییر نمی‌کنند. */
const localizeRichHtmlDigits = (html) => {
    const template = document.createElement('template');
    template.innerHTML = clean(html);
    const walker = document.createTreeWalker(template.content, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach((node) => {
        if (!node.parentElement?.closest('pre, code')) node.nodeValue = toFaDigits(node.nodeValue);
    });
    return template.innerHTML;
};

/** تبدیل رقم در متن عادیِ Slice، بدون دستکاری بلوک کد یا متن inline-code و با حفظ قالب‌بندی. */
const localizeFragmentDigits = (fragment, insideCode = false) => {
    const nodes = [];
    fragment.forEach((node) => {
        const isCode = insideCode || node.type.name === 'codeBlock';
        if (node.isText) {
            if (isCode || node.marks.some((mark) => mark.type.name === 'code')) {
                nodes.push(node);
            } else {
                const text = toFaDigits(node.text);
                nodes.push(text === node.text ? node : node.type.schema.text(text, node.marks));
            }
        } else if (node.isLeaf || isCode) {
            nodes.push(node);
        } else {
            nodes.push(node.copy(localizeFragmentDigits(node.content, isCode)));
        }
    });
    return Fragment.fromArray(nodes);
};

/** ارقام فارسی هنگام تایپ و paste در ویرایشگر؛ محتوای برنامه‌نویسی و کدها لاتین می‌مانند. */
const PersianDigits = Extension.create({
    name: 'persianDigits',
    addProseMirrorPlugins() {
        return [new Plugin({
            props: {
                handleTextInput(view, from, to, text) {
                    const $from = view.state.doc.resolve(from);
                    if ($from.parent.type.name === 'codeBlock' || $from.marks().some((mark) => mark.type.name === 'code')) return false;
                    const localized = toFaDigits(text);
                    if (localized === text) return false;
                    view.dispatch(view.state.tr.insertText(localized, from, to));
                    return true;
                },
                handlePaste(view, event, slice) {
                    const $from = view.state.selection.$from;
                    if ($from.parent.type.name === 'codeBlock' || $from.marks().some((mark) => mark.type.name === 'code')) return false;
                    const content = localizeFragmentDigits(slice.content);
                    if (content.eq(slice.content)) return false;
                    event.preventDefault();
                    view.dispatch(view.state.tr.replaceSelection(new Slice(content, slice.openStart, slice.openEnd)).scrollIntoView());
                    return true;
                },
            },
        })];
    },
});

export function initRichEditors() {
    document.querySelectorAll('[data-rich]').forEach((box) => {
        const shell = box.querySelector('[data-rich-shell]');
        const input = box.querySelector('[data-rich-input]');
        const host = box.querySelector('[data-rich-editor]');
        const countEl = box.querySelector('[data-rich-count]');
        const statusEl = box.querySelector('[data-rich-status]');
        const codeBar = box.querySelector('[data-rich-code-bar]');
        const langSelect = box.querySelector('[data-rich-language]');
        const bgModes = box.querySelector('[data-rich-bg-modes]');
        const form = box.closest('form');
        const dialog = box.closest('dialog');
        const max = Number(box.dataset.maxLength || 5000);
        let uploading = false, revision = 0, bgMode = 'text', selection = null;

        const setStatus = (text, error = false) => { statusEl.textContent = text; statusEl.style.color = error ? '#b91c1c' : ''; };
        const closePopovers = () => {
            box.querySelectorAll('[data-rich-popover]').forEach((p) => { p.hidden = true; });
            box.querySelectorAll('[data-rich-popover-toggle]').forEach((b) => b.setAttribute('aria-expanded', 'false'));
        };
        const setBgMode = (mode) => {
            bgMode = mode;
            bgModes.querySelectorAll('[data-rich-bg-mode]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.richBgMode === mode)));
        };
        const sync = () => {
            input.value = editor.isEmpty ? '' : editor.getHTML();
            const count = editor.getText().length;
            countEl.textContent = `${count.toLocaleString('fa-IR')} / ${max.toLocaleString('fa-IR')} کاراکتر`;
            countEl.style.color = count > max ? '#b91c1c' : '';
            if (!uploading && count <= max && statusEl.style.color) setStatus('آماده برای ذخیره');
        };
        const refresh = () => {
            const inTable = editor.isActive('table');
            const inCode = editor.isActive('codeBlock');
            box.querySelectorAll('[data-rich-command]').forEach((btn) => {
                const key = btn.dataset.richCommand;
                const active = ['right', 'left', 'center', 'justify'].includes(key) ? editor.isActive({ textAlign: key }) : editor.isActive(key);
                btn.setAttribute('aria-pressed', String(active));
                if (key === 'undo') btn.disabled = !editor.can().undo();
                if (key === 'redo') btn.disabled = !editor.can().redo();
                if (['addRow', 'addColumn', 'deleteRow', 'deleteColumn', 'deleteTable'].includes(key)) btn.disabled = !inTable;
            });
            const currentAlign = ['center', 'left', 'justify', 'right'].find((a) => editor.isActive({ textAlign: a })) || 'right';
            box.querySelector('[data-rich-align-icon]').innerHTML = ALIGN_SVGS[currentAlign];
            codeBar.hidden = !inCode;
            langSelect.value = editor.getAttributes('codeBlock').language || 'plaintext';
            bgModes.hidden = !inTable;
            if (!inTable) setBgMode('text');
        };

        const editor = new Editor({
            element: host,
            extensions: [
                PersianDigits,
                StarterKit.configure({ codeBlock: false, heading: { levels: [2, 3] }, link: { openOnClick: false, autolink: false, isAllowedUri: safeLink, HTMLAttributes: { rel: 'noopener noreferrer' } } }),
                TextAlign.configure({ types: ['heading', 'paragraph'] }), TextStyle, Color, Highlight.configure({ multicolor: true }), Image.configure({ allowBase64: false }),
                Table.configure({ resizable: false }), TableRow, coloredCell(TableCell), coloredCell(TableHeader),
                CodeBlockLowlight.extend({
                    renderHTML({ node, HTMLAttributes }) {
                        const lang = node.attrs.language || 'plaintext';
                        return ['pre', mergeAttributes(this.options.HTMLAttributes, HTMLAttributes, { 'data-language': lang }), ['code', { class: `${this.options.languageClassPrefix}${lang}` }, 0]];
                    },
                }).configure({ lowlight, defaultLanguage: 'plaintext' }),
            ],
            content: localizeRichHtmlDigits(input.value),
            editorProps: { attributes: { class: 'dx-rich-content dx-rich-editor', dir: 'rtl', role: 'textbox', 'aria-multiline': 'true', 'aria-labelledby': host.getAttribute('aria-labelledby') } },
            onUpdate: () => { sync(); refresh(); },
            onSelectionUpdate: refresh,
        });
        box.richEditor = editor;
        // Explicit resize handle: reliable across browsers and touch devices.
        const resizeHandle = box.querySelector('[data-rich-resize]');
        let resizeStart = null;
        const editorHeightBounds = () => {
            const styles = getComputedStyle(shell);
            const min = Number.parseFloat(styles.getPropertyValue('--dx-editor-min-height')) || 76;
            const max = Number.parseFloat(styles.getPropertyValue('--dx-editor-max-height')) || 420;
            return { min, max: Math.max(min, max) };
        };
        resizeHandle.addEventListener('pointerdown', (event) => {
            if (event.button !== 0 && event.pointerType === 'mouse') return;
            event.preventDefault();
            const { min, max } = editorHeightBounds();
            resizeStart = {
                y: event.clientY,
                height: host.getBoundingClientRect().height,
                min,
                max,
            };
            resizeHandle.setPointerCapture(event.pointerId);
            shell.classList.add('is-resizing');
        });
        resizeHandle.addEventListener('pointermove', (event) => {
            if (!resizeStart) return;
            const nextHeight = Math.min(resizeStart.max, Math.max(resizeStart.min, resizeStart.height + event.clientY - resizeStart.y));
            host.style.height = `${nextHeight}px`;
            shell.style.setProperty('--dx-editor-height', `${nextHeight}px`);
        });
        const finishResize = () => {
            if (!resizeStart) return;
            resizeStart = null;
            shell.classList.remove('is-resizing');
        };
        resizeHandle.addEventListener('pointerup', finishResize);
        resizeHandle.addEventListener('pointercancel', finishResize);
        resizeHandle.addEventListener('keydown', (event) => {
            if (!['ArrowUp', 'ArrowDown'].includes(event.key)) return;
            event.preventDefault();
            const { min, max } = editorHeightBounds();
            const current = host.getBoundingClientRect().height;
            const step = event.shiftKey ? 40 : 10;
            const next = Math.min(max, Math.max(min, current + (event.key === 'ArrowUp' ? -step : step)));
            host.style.height = `${next}px`;
            shell.style.setProperty('--dx-editor-height', `${next}px`);
        });
        sync(); refresh();

        // Popovers (Text Color, Background, Align, Table)
        box.querySelectorAll('[data-rich-popover-toggle]').forEach((btn) => {
            btn.addEventListener('mousedown', (e) => e.preventDefault());
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const name = btn.dataset.richPopoverToggle;
                const pop = box.querySelector(`[data-rich-popover="${name}"]`);
                const wasOpen = !pop.hidden;
                closePopovers();
                if (!wasOpen) {
                    if (name === 'bg' && editor.isActive('table')) {
                        const sel = editor.state.selection;
                        setBgMode(sel.empty || sel.$anchorCell ? 'cell' : 'text');
                    }
                    pop.hidden = false;
                    btn.setAttribute('aria-expanded', 'true');
                }
            });
        });
        box.querySelectorAll('[data-rich-popover]').forEach((p) => p.addEventListener('mousedown', (e) => e.preventDefault()));
        document.addEventListener('click', (e) => { if (!box.contains(e.target)) closePopovers(); });

        // Fixed color palettes
        box.querySelectorAll('[data-rich-text-color]').forEach((sw) => sw.addEventListener('click', () => {
            const hex = sw.dataset.richTextColor;
            editor.chain().focus().setColor(hex).run();
            box.querySelector('[data-rich-color-bar]').style.background = hex;
            closePopovers();
        }));
        box.querySelector('[data-rich-color-clear]').addEventListener('click', () => { editor.chain().focus().unsetColor().run(); closePopovers(); });
        bgModes.querySelectorAll('[data-rich-bg-mode]').forEach((b) => b.addEventListener('click', () => setBgMode(b.dataset.richBgMode)));
        box.querySelectorAll('[data-rich-bg-color]').forEach((sw) => sw.addEventListener('click', () => {
            const hex = sw.dataset.richBgColor;
            if (bgMode === 'cell' && editor.isActive('table')) editor.chain().focus().setCellAttribute('backgroundColor', hex).run();
            else editor.chain().focus().setHighlight({ color: hex }).run();
            box.querySelector('[data-rich-bg-bar]').style.background = hex;
            closePopovers();
        }));
        box.querySelector('[data-rich-bg-clear]').addEventListener('click', () => {
            if (bgMode === 'cell' && editor.isActive('table')) editor.chain().focus().setCellAttribute('backgroundColor', null).run();
            else editor.chain().focus().unsetHighlight().run();
            closePopovers();
        });

        // Link modal
        const panel = box.querySelector('[data-rich-link-panel]');
        const textInput = box.querySelector('[data-rich-link-text]');
        const urlInput = box.querySelector('[data-rich-link-url]');
        const targetSelect = box.querySelector('[data-rich-link-target]');
        const hashInput = box.querySelector('[data-rich-link-hash]');
        const linkError = box.querySelector('[data-rich-link-error]');
        const removeLinkBtn = box.querySelector('[data-rich-link-remove]');
        const openLinkDialog = () => {
            closePopovers();
            const isLink = editor.isActive('link');
            if (isLink) editor.chain().focus().extendMarkRange('link').run();
            selection = { from: editor.state.selection.from, to: editor.state.selection.to, isLink };
            const attrs = editor.getAttributes('link');
            const rawHref = attrs.href || '';
            const hashIdx = rawHref.indexOf('#');
            urlInput.value = hashIdx >= 0 ? rawHref.slice(0, hashIdx) : rawHref;
            hashInput.value = hashIdx >= 0 ? rawHref.slice(hashIdx) : '';
            textInput.value = editor.state.doc.textBetween(selection.from, selection.to, ' ');
            targetSelect.value = attrs.target === '_self' ? '_self' : '_blank';
            removeLinkBtn.hidden = !isLink;
            linkError.hidden = true;
            panel.hidden = false;
            (textInput.value ? urlInput : textInput).focus();
        };
        const closeLinkDialog = () => { panel.hidden = true; editor.commands.focus(); };
        box.querySelector('[data-rich-link-save]').addEventListener('click', () => {
            const base = urlInput.value.trim();
            const rawHash = hashInput.value.trim();
            const hash = rawHash ? (rawHash.startsWith('#') ? rawHash : `#${rawHash}`) : '';
            const href = base ? (hash && !base.includes('#') ? `${base}${hash}` : base) : hash;
            if (!href || !safeLink(href)) {
                linkError.textContent = 'آدرس معتبر با https://، http://، mailto:، مسیر داخلی یا #شناسه وارد کنید.';
                linkError.hidden = false;
                return;
            }
            const label = textInput.value.trim() || href;
            const target = targetSelect.value === '_self' ? '_self' : '_blank';
            const rel = target === '_blank' ? 'noopener noreferrer' : null;
            editor.chain().focus().setTextSelection({ from: selection.from, to: selection.to })
                .insertContent({ type: 'text', text: label, marks: [{ type: 'link', attrs: { href, target, rel } }] }).run();
            panel.hidden = true;
        });
        removeLinkBtn.addEventListener('click', () => {
            editor.chain().focus().setTextSelection({ from: selection.from, to: selection.to }).extendMarkRange('link').unsetLink().run();
            panel.hidden = true;
        });
        box.querySelectorAll('[data-rich-link-cancel]').forEach((b) => b.addEventListener('click', closeLinkDialog));
        [textInput, urlInput, hashInput].forEach((el) => el.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); box.querySelector('[data-rich-link-save]').click(); }
            if (e.key === 'Escape') { e.preventDefault(); closeLinkDialog(); }
        }));

        // Toolbar commands
        box.querySelectorAll('[data-rich-command]').forEach((btn) => {
            btn.addEventListener('mousedown', (e) => e.preventDefault());
            btn.addEventListener('click', () => {
                const cmd = btn.dataset.richCommand;
                const chain = editor.chain().focus();
                const actions = {
                    right: () => chain.setTextAlign('right').run(), left: () => chain.setTextAlign('left').run(), center: () => chain.setTextAlign('center').run(), justify: () => chain.setTextAlign('justify').run(),
                    bold: () => chain.toggleBold().run(), italic: () => chain.toggleItalic().run(), underline: () => chain.toggleUnderline().run(), strike: () => chain.toggleStrike().run(),
                    bulletList: () => chain.toggleBulletList().run(), orderedList: () => chain.toggleOrderedList().run(),
                    codeBlock: () => chain.toggleCodeBlock({ language: 'plaintext' }).run(),
                    table: () => chain.insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run(),
                    addRow: () => chain.addRowAfter().run(), addColumn: () => chain.addColumnAfter().run(), deleteRow: () => chain.deleteRow().run(), deleteColumn: () => chain.deleteColumn().run(), deleteTable: () => chain.deleteTable().run(),
                    clear: () => chain.unsetAllMarks().clearNodes().run(), undo: () => chain.undo().run(), redo: () => chain.redo().run(),
                    link: openLinkDialog,
                    image: () => box.querySelector('[data-rich-image]').click(),
                };
                actions[cmd]?.();
                if (cmd !== 'link') closePopovers();
                refresh();
            });
        });

        langSelect.addEventListener('change', (e) => editor.chain().focus().updateAttributes('codeBlock', { language: e.target.value }).run());
        const fsBtn = box.querySelector('[data-rich-fullscreen]');
        fsBtn.addEventListener('click', () => {
            const on = shell.classList.toggle('is-fullscreen');
            fsBtn.setAttribute('aria-pressed', String(on));
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { closePopovers(); if (shell.classList.contains('is-fullscreen')) { shell.classList.remove('is-fullscreen'); fsBtn.setAttribute('aria-pressed', 'false'); } }
        });

        // Image upload
        box.querySelector('[data-rich-image]').addEventListener('change', async (e) => {
            const file = e.target.files[0];
            if (!file) return;
            if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) { setStatus('تصویر باید PNG، JPG یا WebP و حداکثر ۵ مگابایت باشد.', true); e.target.value = ''; return; }
            const started = revision; uploading = true; setStatus('در حال بارگذاری تصویر…');
            box.querySelector('[data-rich-command="image"]').disabled = true;
            const data = new FormData(); data.append('image', file);
            try {
                const res = await fetch(box.dataset.uploadUrl, { method: 'POST', body: data, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value } });
                const result = await res.json();
                if (!res.ok) throw new Error(result.errors?.image?.[0] || result.message || 'بارگذاری تصویر انجام نشد.');
                if (started === revision) editor.chain().focus().setImage({ src: result.url, alt: file.name }).run();
                setStatus('تصویر اضافه شد');
            } catch (err) { setStatus(err.message || 'بارگذاری تصویر انجام نشد.', true); }
            finally { uploading = false; e.target.value = ''; box.querySelector('[data-rich-command="image"]').disabled = false; }
        });

        form?.addEventListener('submit', (e) => {
            sync();
            const missing = editor.isEmpty && !('optional' in box.dataset);
            if (uploading || missing || editor.getText().length > max) {
                e.preventDefault();
                setStatus(uploading ? 'صبر کنید بارگذاری تصویر تمام شود.' : missing ? 'متن را وارد کنید.' : 'متن از حد مجاز طولانی‌تر است.', true);
                editor.commands.focus();
            }
        });
        if (dialog) {
            const key = 'field' + input.name.charAt(0).toUpperCase() + input.name.slice(1);
            document.querySelectorAll(`[data-form-dialog-open="${dialog.id}"]`).forEach((btn) => btn.addEventListener('click', () => {
                revision++; closePopovers(); panel.hidden = true; shell.classList.remove('is-fullscreen');
                editor.commands.setContent(localizeRichHtmlDigits(btn.dataset[key] || ''), { emitUpdate: true });
                editor.view.updateState(EditorState.create({ doc: editor.state.doc, schema: editor.schema, plugins: editor.state.plugins }));
                setStatus('آماده برای ذخیره'); refresh();
            }));
        }
    });
}
