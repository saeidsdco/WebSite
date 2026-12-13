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

/**
 * جستجو + فیلتر دسته‌بندی (ماژول‌ها، ابزار، آموزش، سوالات متداول).
 * نشانه‌ها: [data-filter-search] ورودی، [data-filter-btn][data-filter-value] دکمه‌ها،
 * [data-filter-item][data-filter-category][data-search] آیتم‌ها، [data-filter-empty] پیام «یافت نشد».
 */
function initFilter() {
    const items = [...document.querySelectorAll('[data-filter-item]')];
    if (!items.length) return;

    const input = document.querySelector('[data-filter-search]');
    const buttons = [...document.querySelectorAll('[data-filter-btn]')];
    const empty = document.querySelector('[data-filter-empty]');
    const texts = new Map(items.map((item) => [item, normalize(item.dataset.search ?? item.textContent)]));
    let category = 'all';

    const apply = () => {
        const query = normalize(input?.value ?? '');
        let shown = 0;
        items.forEach((item) => {
            const match =
                (category === 'all' || item.dataset.filterCategory === category) &&
                (query === '' || texts.get(item).includes(query));
            item.hidden = !match;
            if (match) shown++;
        });
        if (empty) empty.hidden = shown > 0;
    };

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            category = btn.dataset.filterValue;
            buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
            apply();
        });
    });
    input?.addEventListener('input', apply);
}

/** پیام کوتاه شناور */
let toastTimer;
function showToast(message, duration = 3000) {
    const toast = document.getElementById('site-toast');
    const text = toast?.querySelector('[data-toast-text]');
    if (!toast || !text) return;
    text.textContent = message;
    toast.classList.remove('hidden');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.add('hidden'), duration);
}

/** data-toast="پیام" یک پیام نشان می‌دهد؛ data-copy="متن" متن را کپی می‌کند */
function initToasts() {
    document.querySelectorAll('[data-toast]').forEach((el) => {
        el.addEventListener('click', () => showToast(el.dataset.toast));
    });

    document.querySelectorAll('[data-copy]').forEach((el) => {
        el.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(el.dataset.copy);
                showToast('در حافظه کپی شد', 2800);
            } catch {
                showToast('کپی انجام نشد؛ لطفاً متن را دستی کپی کنید.', 3500);
            }
        });
    });
}

/** صفحه آموزش: نمایش درون‌صفحه‌ای ویدیو/مقاله */
function initTutorials() {
    const viewers = [...document.querySelectorAll('[data-tutorial-viewer]')];
    document.querySelectorAll('[data-open-tutorial]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.openTutorial);
            viewers.forEach((v) => (v.hidden = v !== target));
            target?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    });
    document.querySelectorAll('[data-close-tutorial]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('[data-tutorial-viewer]').hidden = true;
        });
    });
}

/** صفحه خرید: انتخاب ماژول‌ها و شمارنده */
function initModulePicker() {
    const cards = [...document.querySelectorAll('[data-module-pick]')];
    const label = document.querySelector('[data-selected-count]');
    if (!cards.length || !label) return;

    const faDigits = (n) => String(n).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
    const update = () => {
        const selected = cards.filter((c) => c.getAttribute('aria-pressed') === 'true').length;
        label.textContent = `${faDigits(selected)} ماژول انتخاب شده`;
    };

    cards.forEach((card) => {
        card.addEventListener('click', () => {
            card.setAttribute('aria-pressed', String(card.getAttribute('aria-pressed') !== 'true'));
            update();
        });
    });
    update();
}

initTabs();
initMobileMenu();
initDialogs();
initFilter();
initToasts();
initTutorials();
initModulePicker();
