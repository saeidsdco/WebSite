import { EditorState } from '@tiptap/pm/state';
import { Editor } from '@tiptap/core';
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
export const safeLink = (url) => !/[\x00-\x20\\]/.test(url) && (/^https?:\/\/[^/]+/i.test(url) || /^mailto:[^@]+@[^@]+$/i.test(url) || /^\/(?!\/)/.test(url));
const clean = (html) => DOMPurify.sanitize(html, { USE_PROFILES: { html: true } });

export function initRichEditors() {
    document.querySelectorAll('[data-rich]').forEach((box) => {
        const input = box.querySelector('[data-rich-input]');
        const host = box.querySelector('[data-rich-editor]');
        const status = box.querySelector('[data-rich-status]');
        const form = box.closest('form');
        const dialog = box.closest('dialog');
        let uploading = false;
        let revision = 0;
        const max = Number(box.dataset.maxLength || 5000);
        const message = (text, error = false) => { status.textContent = text; status.style.color = error ? '#b91c1c' : ''; };
        const sync = () => {
            input.value = editor.isEmpty ? '' : editor.getHTML();
            const count = editor.getText().length;
            message(`${count.toLocaleString('fa-IR')} / ${max.toLocaleString('fa-IR')} کاراکتر`, count > max);
        };
        const refresh = () => {
            box.querySelectorAll('[data-rich-command]').forEach((btn) => {
                const key = btn.dataset.richCommand;
                const active = ['right', 'left', 'center', 'justify'].includes(key) ? editor.isActive({ textAlign: key }) : key.startsWith('heading') ? editor.isActive('heading', { level: Number(key.slice(-1)) }) : editor.isActive(key);
                btn.setAttribute('aria-pressed', String(active));
                if (key === 'undo') btn.disabled = !editor.can().undo();
                if (key === 'redo') btn.disabled = !editor.can().redo();
                if (['addRow', 'addColumn', 'deleteRow', 'deleteColumn', 'deleteTable'].includes(key)) btn.disabled = !editor.isActive('table');
                if (key === 'unlink') btn.disabled = !editor.isActive('link');
            });
            box.querySelector('[data-rich-cell-background]').disabled = !editor.isActive('table');
            box.querySelector('[data-rich-language]').disabled = !editor.isActive('codeBlock');
            box.querySelector('[data-rich-language]').value = editor.getAttributes('codeBlock').language || 'plaintext';
        };
        const editor = new Editor({
            element: host,
            extensions: [
                StarterKit.configure({ codeBlock: false, heading: { levels: [2, 3] }, link: { openOnClick: false, autolink: false, isAllowedUri: safeLink, HTMLAttributes: { target: '_blank', rel: 'noopener noreferrer' } } }),
                TextAlign.configure({ types: ['heading', 'paragraph'] }), TextStyle, Color, Highlight.configure({ multicolor: true }), Image.configure({ allowBase64: false }),
                Table.configure({ resizable: false }), TableRow, coloredCell(TableCell), coloredCell(TableHeader),
                CodeBlockLowlight.configure({ lowlight, defaultLanguage: 'plaintext' }),
            ],
            content: clean(input.value),
            editorProps: { attributes: { class: 'dx-rich-content dx-rich-editor', dir: 'rtl', role: 'textbox', 'aria-multiline': 'true', 'aria-labelledby': host.getAttribute('aria-labelledby') } },
            onUpdate: () => { sync(); refresh(); },
            onSelectionUpdate: refresh,
        });
        // Testable public instance; also lets future sections integrate the shared editor.
        box.richEditor = editor;
        sync(); refresh();
        const panel = box.querySelector('[data-rich-link-panel]');
        const urlInput = box.querySelector('[data-rich-link-url]');
        let selection;
        box.querySelectorAll('[data-rich-command]').forEach((button) => {
            button.addEventListener('mousedown', (event) => event.preventDefault());
            button.addEventListener('click', () => {
                const command = button.dataset.richCommand;
                const chain = editor.chain().focus();
                const actions = {
                    right: () => chain.setTextAlign('right').run(), left: () => chain.setTextAlign('left').run(), center: () => chain.setTextAlign('center').run(), justify: () => chain.setTextAlign('justify').run(),
                    bold: () => chain.toggleBold().run(), italic: () => chain.toggleItalic().run(), underline: () => chain.toggleUnderline().run(), strike: () => chain.toggleStrike().run(),
                    heading2: () => chain.toggleHeading({ level: 2 }).run(), heading3: () => chain.toggleHeading({ level: 3 }).run(),
                    bulletList: () => chain.toggleBulletList().run(), orderedList: () => chain.toggleOrderedList().run(), blockquote: () => chain.toggleBlockquote().run(),
                    code: () => chain.toggleCode().run(), codeBlock: () => chain.toggleCodeBlock({ language: 'plaintext' }).run(),
                    table: () => chain.insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run(),
                    addRow: () => chain.addRowAfter().run(), addColumn: () => chain.addColumnAfter().run(), deleteRow: () => chain.deleteRow().run(), deleteColumn: () => chain.deleteColumn().run(), deleteTable: () => chain.deleteTable().run(),
                    unlink: () => chain.extendMarkRange('link').unsetLink().run(), clear: () => chain.unsetAllMarks().clearNodes().run(), undo: () => chain.undo().run(), redo: () => chain.redo().run(),
                    link: () => { selection = { from: editor.state.selection.from, to: editor.state.selection.to }; urlInput.value = editor.getAttributes('link').href || ''; panel.hidden = false; urlInput.focus(); },
                    image: () => box.querySelector('[data-rich-image]').click(),
                };
                actions[command]?.(); refresh();
            });
        });
        box.querySelector('[data-rich-link-save]').addEventListener('click', () => {
            const url = urlInput.value.trim();
            if (!safeLink(url)) { message('آدرس معتبر با https://، http://، mailto: یا مسیر داخلی وارد کنید.', true); return; }
            const chain = editor.chain().focus().setTextSelection(selection).extendMarkRange('link');
            if (selection.from === selection.to && !editor.isActive('link')) chain.insertContent({ type: 'text', text: url, marks: [{ type: 'link', attrs: { href: url } }] }).run();
            else chain.setLink({ href: url }).run();
            panel.hidden = true;
        });
        box.querySelector('[data-rich-link-cancel]').addEventListener('click', () => { panel.hidden = true; editor.commands.focus(); });
        urlInput.addEventListener('keydown', (event) => { if (event.key === 'Enter') { event.preventDefault(); box.querySelector('[data-rich-link-save]').click(); } });
        box.querySelector('[data-rich-color]').addEventListener('input', (event) => editor.chain().focus().setColor(event.target.value).run());
        box.querySelector('[data-rich-background]').addEventListener('input', (event) => editor.chain().focus().setHighlight({ color: event.target.value }).run());
        box.querySelector('[data-rich-cell-background]').addEventListener('input', (event) => editor.chain().focus().setCellAttribute('backgroundColor', event.target.value).run());
        box.querySelector('[data-rich-language]').addEventListener('change', (event) => editor.chain().focus().updateAttributes('codeBlock', { language: event.target.value }).run());
        box.querySelector('[data-rich-image]').addEventListener('change', async (event) => {
            const file = event.target.files[0];
            if (!file) return;
            if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) { message('تصویر باید PNG، JPG یا WebP و حداکثر ۵ مگابایت باشد.', true); event.target.value = ''; return; }
            const startedRevision = revision;
            uploading = true; message('در حال بارگذاری تصویر…');
            box.querySelector('[data-rich-command="image"]').disabled = true;
            const data = new FormData(); data.append('image', file);
            try {
                const response = await fetch(box.dataset.uploadUrl, { method: 'POST', body: data, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value } });
                const result = await response.json();
                if (!response.ok) throw new Error(result.errors?.image?.[0] || result.message || 'بارگذاری تصویر انجام نشد.');
                if (startedRevision === revision) editor.chain().focus().setImage({ src: result.url, alt: file.name }).run();
            } catch (error) { message(error.message || 'بارگذاری تصویر انجام نشد؛ دوباره تلاش کنید.', true); }
            finally { uploading = false; event.target.value = ''; box.querySelector('[data-rich-command="image"]').disabled = false; }
        });
        form?.addEventListener('submit', (event) => {
            sync();
            if (uploading || editor.isEmpty || editor.getText().length > max) {
                event.preventDefault(); message(uploading ? 'صبر کنید بارگذاری تصویر تمام شود.' : editor.isEmpty ? 'متن پاسخ را وارد کنید.' : 'متن از حد مجاز طولانی‌تر است.', true); editor.commands.focus();
            }
        });
        if (dialog) {
            const key = 'field' + input.name.charAt(0).toUpperCase() + input.name.slice(1);
            document.querySelectorAll(`[data-form-dialog-open="${dialog.id}"]`).forEach((button) => button.addEventListener('click', () => {
                revision++; panel.hidden = true; editor.commands.setContent(clean(button.dataset[key] || ''), { emitUpdate: true });
                editor.view.updateState(EditorState.create({ doc: editor.state.doc, schema: editor.schema, plugins: editor.state.plugins }));
                refresh();
            }));
        }
    });
}

