import { common, createLowlight } from 'lowlight';
import delphi from 'highlight.js/lib/languages/delphi';
export const lowlight = createLowlight(common);
lowlight.register('delphi', delphi);

export function highlightRichContent() {
    document.querySelectorAll('.dx-rich-content pre code').forEach((code) => {
        if (code.closest('[data-rich]')) return;
        const language = [...code.classList].find((name) => name.startsWith('language-'))?.slice(9) || 'plaintext';
        if (code.parentElement?.tagName === 'PRE') code.parentElement.dataset.language = language;
        if (!lowlight.registered(language)) return;
        const tree = lowlight.highlight(language, code.textContent);
        const render = (node) => {
            if (node.type === 'text') return document.createTextNode(node.value);
            const span = document.createElement('span');
            span.className = (node.properties?.className || []).join(' ');
            node.children?.forEach((child) => span.appendChild(render(child)));
            return span;
        };
        code.replaceChildren(...tree.children.map(render));
    });
}
