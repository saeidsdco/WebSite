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

initTabs();
initMobileMenu();
