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

/** نمایش/مخفی‌سازی رمز عبور: [data-toggle-password="id ورودی"] */
function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const input = document.getElementById(btn.dataset.togglePassword);
        if (!input) return;
        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'مخفی کردن رمز عبور' : 'نمایش رمز عبور');
            btn.querySelector('[data-eye="show"]')?.classList.toggle('hidden', show);
            btn.querySelector('[data-eye="hide"]')?.classList.toggle('hidden', !show);
        });
    });
}

/** باکس‌های کد تایید ۵ رقمی: پرش خودکار، Backspace، چسباندن کامل کد، ارسال خودکار */
function initOtpBoxes() {
    const form = document.querySelector('[data-otp-form]');
    if (!form) return;
    const boxes = [...form.querySelectorAll('[data-otp-box]')];
    const toLatin = (s) => s.replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));

    const fill = (digits, start = 0) => {
        digits.split('').slice(0, boxes.length - start).forEach((d, i) => (boxes[start + i].value = d));
        const next = boxes.find((b) => !b.value);
        (next ?? boxes[boxes.length - 1]).focus();
        if (boxes.every((b) => b.value)) form.requestSubmit();
    };

    boxes.forEach((box, i) => {
        box.addEventListener('input', () => {
            const digits = toLatin(box.value).replace(/\D/g, '');
            box.value = '';
            if (digits) fill(digits, i);
        });
        box.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !box.value && i > 0) boxes[i - 1].focus();
        });
        box.addEventListener('paste', (e) => {
            const digits = toLatin(e.clipboardData?.getData('text') ?? '').replace(/\D/g, '');
            if (!digits) return;
            e.preventDefault();
            fill(digits, 0);
        });
    });
}

/** شمارش معکوس دکمه «ارسال مجدد» (فقط نمایشی؛ محدودیت اصلی سمت سرور) */
function initOtpResend() {
    const form = document.querySelector('[data-otp-resend]');
    if (!form) return;
    let seconds = Number(form.dataset.otpResend) || 0;
    const btn = form.querySelector('button');
    const countdown = form.querySelector('[data-otp-countdown]');
    const timer = form.querySelector('[data-otp-timer]');
    if (seconds <= 0) return;

    const tick = setInterval(() => {
        seconds--;
        if (seconds <= 0) {
            clearInterval(tick);
            btn.disabled = false;
            if (countdown) countdown.hidden = true;
            return;
        }
        if (timer) timer.textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
    }, 1000);
}

/** ورودی‌های [data-fa-digits]: ارقام لاتین/عربی هنگام تایپ به فارسی نمایش داده می‌شوند (سرور خودش یکسان‌سازی می‌کند) */
function initFaDigits() {
    document.querySelectorAll('[data-fa-digits]').forEach((input) => {
        input.addEventListener('input', () => {
            const pos = input.selectionStart;
            input.value = input.value
                .replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d])
                .replace(/[٠-٩]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'['٠١٢٣٤٥٦٧٨٩'.indexOf(d)]);
            input.setSelectionRange(pos, pos);
        });
    });
}

initTabs();
initMobileMenu();
initDialogs();
initFilter();
initToasts();
initTutorials();
initModulePicker();
initPasswordToggles();
initOtpBoxes();
initOtpResend();
initFaDigits();
