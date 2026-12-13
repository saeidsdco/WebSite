import './bootstrap';

/**
 * تب‌های «بخش‌های یکپارچه سیگما پلاس».
 * وضعیت ظاهری با aria-selected (کلاس‌های aria-selected: در Tailwind) و hidden مدیریت می‌شود.
 */
function initTabs() {
    document.querySelectorAll('[data-tabs]').forEach((root) => {
        const tabs = [...root.querySelectorAll('[role="tab"]')];
        const panels = [...root.querySelectorAll('[role="tabpanel"]')];

        const select = (tab) => {
            tabs.forEach((t) => {
                const active = t === tab;
                t.setAttribute('aria-selected', String(active));
                t.tabIndex = active ? 0 : -1;
            });
            panels.forEach((p) => {
                p.hidden = p.id !== tab.getAttribute('aria-controls');
            });
        };

        tabs.forEach((tab, i) => {
            tab.addEventListener('click', () => select(tab));
            tab.addEventListener('keydown', (e) => {
                // در حالت راست‌به‌چپ، فلش پایین/بالا بین تب‌ها حرکت می‌کند
                const next = e.key === 'ArrowDown' ? i + 1 : e.key === 'ArrowUp' ? i - 1 : null;
                if (next === null) return;
                e.preventDefault();
                const target = tabs[(next + tabs.length) % tabs.length];
                target.focus();
                select(target);
            });
        });
    });
}

/** منوی موبایل در هدر */
function initMobileMenu() {
    const btn = document.getElementById('mobile-menu-toggle');
    const drawer = document.getElementById('mobile-nav-drawer');
    if (!btn || !drawer) return;

    const iconOpen = btn.querySelector('[data-menu-icon="open"]');
    const iconClose = btn.querySelector('[data-menu-icon="close"]');

    const setOpen = (open) => {
        btn.setAttribute('aria-expanded', String(open));
        btn.setAttribute('aria-label', open ? 'بستن منو' : 'باز کردن منو');
        drawer.classList.toggle('hidden', !open);
        drawer.classList.toggle('flex', open);
        iconOpen?.classList.toggle('hidden', open);
        iconClose?.classList.toggle('hidden', !open);
    };

    btn.addEventListener('click', () => setOpen(btn.getAttribute('aria-expanded') !== 'true'));
    drawer.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') setOpen(false);
    });
}

/** پنجره‌ها (dialog): باز کردن با دکمه، بستن با دکمه/لینک داخلی/کلیک روی پس‌زمینه (Esc را خود مرورگر انجام می‌دهد) */
function initDialogs() {
    document.querySelectorAll('[data-open-dialog]').forEach((btn) => {
        btn.addEventListener('click', () => document.getElementById(btn.dataset.openDialog)?.showModal());
    });

    document.querySelectorAll('dialog').forEach((dialog) => {
        dialog.addEventListener('click', (e) => {
            if (e.target === dialog) dialog.close();
        });
        dialog.querySelectorAll('[data-close-dialog], a[href^="#"]').forEach((el) => {
            el.addEventListener('click', () => dialog.close());
        });
    });
}

/** یکسان‌سازی متن فارسی برای جستجو (ي/ك عربی، نیم‌فاصله، کشیده) */
const normalize = (s) =>
    s.replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[\u200c\u0640]/g, '').replace(/\s+/g, ' ').toLowerCase().trim();

/** جستجو و فیلتر دسته‌بندی در صفحه ماژول‌ها */
function initModuleFilter() {
    const root = document.querySelector('[data-module-filter]');
    if (!root) return;

    const input = root.querySelector('[data-module-search]');
    const buttons = [...root.querySelectorAll('[data-category-btn]')];
    const cards = [...document.querySelectorAll('[data-module-card]')];
    const empty = document.querySelector('[data-module-empty]');
    const texts = new Map(cards.map((card) => [card, normalize(card.dataset.search)]));
    let category = 'all';

    const apply = () => {
        const query = normalize(input.value);
        let shown = 0;
        cards.forEach((card) => {
            const match =
                (category === 'all' || card.dataset.category === category) &&
                (query === '' || texts.get(card).includes(query));
            card.hidden = !match;
            if (match) shown++;
        });
        if (empty) empty.hidden = shown > 0;
    };

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            category = btn.dataset.category;
            buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
            apply();
        });
    });
    input.addEventListener('input', apply);
}

initTabs();
initMobileMenu();
initDialogs();
initModuleFilter();
