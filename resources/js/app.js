import './bootstrap';

/** تبدیل ارقام: نمایش فارسی در رابط، لاتین برای پردازش (سرور هم خودش یکسان‌سازی می‌کند) */
const FA_DIGITS = '۰۱۲۳۴۵۶۷۸۹';
const AR_DIGITS = '٠١٢٣٤٥٦٧٨٩';
const toFa = (s) => String(s).replace(/\d/g, (d) => FA_DIGITS[d]).replace(/[٠-٩]/g, (d) => FA_DIGITS[AR_DIGITS.indexOf(d)]);
const toLatin = (s) => String(s).replace(/[۰-۹]/g, (d) => FA_DIGITS.indexOf(d)).replace(/[٠-٩]/g, (d) => AR_DIGITS.indexOf(d));

/**
 * تب‌ها (ماژول‌های صفحه اصلی، روش ورود). وضعیت ظاهری با aria-selected و hidden مدیریت می‌شود.
 * با data-tabs-animate روی ریشه: نشانگر لغزنده [data-tab-indicator]، تغییر نرم ارتفاع [data-tab-panels]
 * و ورود پنل از سمت تب انتخاب‌شده (کلاس dx-panel-in). با prefers-reduced-motion بدون انیمیشن.
 */
function initTabs() {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    document.querySelectorAll('[data-tabs]').forEach((root) => {
        const tablist = root.querySelector('[role="tablist"]');
        const tabs = [...root.querySelectorAll('[role="tab"]')];
        const panels = [...root.querySelectorAll('[role="tabpanel"]')];
        const animated = root.hasAttribute('data-tabs-animate');
        const indicator = root.querySelector('[data-tab-indicator]');
        const box = root.querySelector('[data-tab-panels]');
        const vertical = tablist?.getAttribute('aria-orientation') === 'vertical';
        const panelOf = (tab) => document.getElementById(tab.getAttribute('aria-controls'));
        const activeTab = () => tabs.find((t) => t.getAttribute('aria-selected') === 'true');
        const timers = {};
        const OUT_MS = 140;
        const IN_MS = 300;

        const placeIndicator = (tab, animate) => {
            if (!indicator || !tab) return;
            indicator.style.transition = animate && !reduceMotion.matches ? '' : 'none';
            void indicator.offsetWidth; // اعمال سبک قبلی پیش از تغییر مقادیر
            indicator.style.width = `${tab.offsetWidth}px`;
            indicator.style.height = `${tab.offsetHeight}px`;
            indicator.style.top = `${tab.offsetTop}px`;
            indicator.style.transform = `translateX(${tab.offsetLeft}px)`;
        };

        /** اندازه‌ی طبیعی یک پنل مخفی را بدون دیده‌شدن اندازه می‌گیرد */
        const measure = (panel) => {
            const cs = getComputedStyle(box);
            const was = panel.hidden;
            const prev = panel.style.cssText;
            panel.hidden = false;
            panel.style.cssText = `position:absolute;visibility:hidden;left:${cs.paddingLeft};right:${cs.paddingRight}`;
            const h = panel.offsetHeight;
            panel.style.cssText = prev;
            panel.hidden = was;
            return h;
        };

        /** پایان فوری انیمیشن در حال اجرا (برای کلیک‌های پشت‌سرهم) */
        const settle = () => {
            clearTimeout(timers.out);
            clearTimeout(timers.end);
            const sel = activeTab();
            panels.forEach((p) => {
                p.classList.remove('dx-panel-in', 'dx-panel-out');
                p.hidden = !sel || p.id !== sel.getAttribute('aria-controls');
            });
            if (box) box.style.height = '';
        };

        /**
         * جابه‌جایی «محو شدن ← ظاهر شدن»: پنل قبلی کوتاه محو می‌شود، هم‌زمان ارتفاع کادر نرم تغییر می‌کند،
         * بعد پنل جدید از سمت تب خودش وارد می‌شود. (هیچ لحظه‌ای کادر خالی/پرش‌دار دیده نمی‌شود.)
         */
        const swapPanels = (current, tab) => {
            const old = panelOf(current);
            const target = panelOf(tab);
            // افقی: از سمتی که تب جدید قرار دارد؛ عمودی: از پایین/بالا بر اساس ترتیب تب‌ها
            const from = vertical ? 0 : tab.offsetLeft < current.offsetLeft ? -1 : 1;
            const fromY = vertical ? (tabs.indexOf(tab) > tabs.indexOf(current) ? 1 : -1) : 0;

            if (box) {
                // ارتفاع نهایی = ارتفاع پنل + padding کادر (box-sizing: border-box)؛ بدون آن پایین فرم بریده می‌شد
                const cs = getComputedStyle(box);
                const to = measure(target) + parseFloat(cs.paddingTop) + parseFloat(cs.paddingBottom);
                box.style.height = `${box.offsetHeight}px`;
                void box.offsetHeight;
                box.style.height = `${to}px`;
            }

            [old, target].forEach((p) => {
                p.style.setProperty('--dx-from', from);
                p.style.setProperty('--dx-y', fromY);
            });
            old.classList.add('dx-panel-out');

            timers.out = setTimeout(() => {
                old.hidden = true;
                old.classList.remove('dx-panel-out');
                target.hidden = false;
                target.classList.add('dx-panel-in');
            }, OUT_MS);

            timers.end = setTimeout(() => {
                target.classList.remove('dx-panel-in');
                if (box) box.style.height = '';
            }, OUT_MS + IN_MS + 60);
        };

        const select = (tab) => {
            const current = activeTab();
            if (tab === current) return;
            settle();

            tabs.forEach((t) => {
                const active = t === tab;
                t.setAttribute('aria-selected', String(active));
                t.tabIndex = active ? 0 : -1;
            });

            if (animated && current && !reduceMotion.matches) {
                placeIndicator(tab, true);
                swapPanels(current, tab);
            } else {
                placeIndicator(tab, false);
                panels.forEach((p) => (p.hidden = p.id !== tab.getAttribute('aria-controls')));
            }
        };

        tabs.forEach((tab, i) => {
            tab.addEventListener('click', () => select(tab));
            tab.addEventListener('keydown', (e) => {
                const rtl = getComputedStyle(tablist ?? root).direction === 'rtl';
                const nextKey = vertical ? 'ArrowDown' : rtl ? 'ArrowLeft' : 'ArrowRight';
                const prevKey = vertical ? 'ArrowUp' : rtl ? 'ArrowRight' : 'ArrowLeft';
                const next = e.key === nextKey ? i + 1 : e.key === prevKey ? i - 1 : null;
                if (next === null) return;
                e.preventDefault();
                const target = tabs[(next + tabs.length) % tabs.length];
                target.focus();
                select(target);
            });
        });

        if (indicator) {
            const sync = () => placeIndicator(activeTab(), false);
            sync();
            window.addEventListener('resize', sync);
            document.fonts?.ready.then(sync);
        }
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

/** پیش‌نمایش آیکن در فرم‌های دارای [data-icon-input] */
const ICON_MAX_BYTES = 512 * 1024;
const ICON_MIN = 64;
const ICON_MAX = 1024;

function setIconPreview(form, url, filenameText) {
    const img = form.querySelector('[data-icon-preview-img]');
    const placeholder = form.querySelector('[data-icon-preview-placeholder]');
    const name = form.querySelector('[data-icon-filename]');
    if (img && placeholder) {
        if (url) img.setAttribute('src', url);
        else img.removeAttribute('src');
        img.classList.toggle('hidden', !url);
        placeholder.classList.toggle('hidden', !!url);
    }
    if (name && filenameText !== undefined) name.textContent = filenameText;
}

function showIconError(form, message) {
    const el = form.querySelector('[data-icon-error]');
    if (!el) return;
    el.textContent = message ?? '';
    el.classList.toggle('hidden', !message);
}

/** انتخاب فایل آیکن: بررسی سریع PNG بودن، حجم و ابعاد در مرورگر (سرور هم دوباره بررسی می‌کند) */
function initIconUploader() {
    document.querySelectorAll('[data-icon-input]').forEach((input) => {
        const form = input.closest('form');
        input.addEventListener('change', () => {
            showIconError(form, '');
            const file = input.files?.[0];
            if (!file) return;

            // انتخاب نامعتبر: ورودی پاک و پیش‌نمایش به آیکن فعلی محصول (یا خالی) برمی‌گردد
            const reject = (message) => {
                input.value = '';
                const current = input.dataset.originalUrl || '';
                setIconPreview(form, current, current ? 'آیکن فعلی حفظ می‌شود، مگر فایل جدیدی انتخاب کنید.' : 'فایلی انتخاب نشده است.');
                showIconError(form, message);
            };

            if (file.type !== 'image/png') return reject('آیکن باید فایل PNG باشد.');
            if (file.size > ICON_MAX_BYTES) return reject('حجم آیکن حداکثر ۵۱۲ کیلوبایت باشد.');

            const url = URL.createObjectURL(file);
            const probe = new Image();
            probe.onload = () => {
                if (probe.naturalWidth < ICON_MIN || probe.naturalHeight < ICON_MIN || probe.naturalWidth > ICON_MAX || probe.naturalHeight > ICON_MAX) {
                    URL.revokeObjectURL(url);
                    return reject('ابعاد آیکن باید بین ۶۴×۶۴ تا ۱۰۲۴×۱۰۲۴ پیکسل باشد.');
                }
                setIconPreview(form, url, file.name);
            };
            probe.onerror = () => {
                URL.revokeObjectURL(url);
                reject('فایل انتخاب‌شده تصویر معتبری نیست.');
            };
            probe.src = url;
        });
    });
}

/**
 * فرم داخل پنجره (dialog) با پر شدن از data-*: دکمه [data-form-dialog-open="id-dialog"]
 *   data-action (آدرس فرم)، data-method (POST|PUT)، data-editing-id، data-field-<نام> (مقدار فیلد)،
 *   data-dialog-title / data-dialog-subtitle / data-submit-label، data-name (نام نمایشی در پنجره‌ی حذف).
 * پنجره‌ی دارای data-auto-open بعد از خطای اعتبارسنجی خودکار باز می‌شود.
 */
function initFormDialogs() {
    document.querySelectorAll('[data-form-dialog-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dialog = document.getElementById(btn.dataset.formDialogOpen);
            const form = dialog?.querySelector('form');
            if (!dialog || !form) return;
            const d = btn.dataset;

            if (d.action) form.action = d.action;

            const method = form.querySelector('input[name="_method"]');
            if (method) {
                method.value = d.method || 'POST';
                method.disabled = (d.method || 'POST') === 'POST';
            }
            const editing = form.querySelector('input[name="editing_id"]');
            if (editing) editing.value = d.editingId ?? '';

            Object.entries(d).forEach(([key, value]) => {
                if (!key.startsWith('field')) return;
                const name = key.charAt(5).toLowerCase() + key.slice(6);
                const field = form.elements[name];
                if (!field) return;
                if (field.type === 'checkbox') field.checked = value === '1';
                else field.value = value;
            });

            const setText = (selector, text) => {
                const el = dialog.querySelector(selector);
                if (el && text !== undefined) el.textContent = text;
            };
            setText('[data-dialog-title]', d.dialogTitle);
            setText('[data-dialog-subtitle]', d.dialogSubtitle);
            setText('[data-submit-label]', d.submitLabel);
            setText('[data-delete-name]', d.name ? `«${d.name}»` : undefined);

            // آیکن: فایل انتخاب‌شده‌ی قبلی پاک؛ پیش‌نمایش = آیکن فعلی محصول (در افزودن: خالی)؛ در افزودن/محصول بدون آیکن، انتخاب فایل اجباری است
            const iconInput = form.querySelector('[data-icon-input]');
            if (iconInput) {
                iconInput.value = '';
                iconInput.required = !d.iconUrl;
                iconInput.dataset.originalUrl = d.iconUrl || '';
                showIconError(form, '');
                setIconPreview(form, d.iconUrl || '', d.iconUrl ? 'آیکن فعلی حفظ می‌شود، مگر فایل جدیدی انتخاب کنید.' : 'فایلی انتخاب نشده است.');
            }

            // خطاهای قبلی اعتبارسنجی پاک شوند
            dialog.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
            dialog.querySelectorAll('[id$="-error"]').forEach((el) => el.remove());

            dialog.showModal();
            form.querySelector('input:not([type="hidden"]):not([type="checkbox"])')?.focus();
        });
    });

    document.querySelectorAll('dialog[data-auto-open]').forEach((dialog) => dialog.showModal());
}

/** یکسان‌سازی متن فارسی برای جستجو (ي/ك عربی، نیم‌فاصله، کشیده) */
const normalize = (s) =>
    s.replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[\u200c\u0640]/g, '').replace(/\s+/g, ' ').toLowerCase().trim();

/**
 * جستجو + فیلتر دسته‌بندی (ماژول‌ها، ابزار، آموزش، سوالات متداول).
 * نشانه‌ها: [data-filter-search] ورودی، [data-filter-btn][data-filter-value] دکمه‌ها،
 * [data-filter-item][data-filter-category][data-search] آیتم‌ها، [data-filter-empty] پیام «یافت نشد».
 * data-filter-category می‌تواند چند مقدار با فاصله باشد (آیتم چندتگی).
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
                (category === 'all' || (item.dataset.filterCategory ?? '').split(/\s+/).includes(category)) &&
                (query === '' || texts.get(item).includes(query));
            item.hidden = !match;
            if (match) shown++;
        });
        if (empty) empty.hidden = shown > 0;
        document.querySelectorAll('[data-filter-count]').forEach((el) => (el.textContent = `${toFa(shown)} مورد`));
        restagger(items.filter((item) => !item.hidden));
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
        el.addEventListener('click', (e) => {
            if (el.tagName === 'A') e.preventDefault();
            showToast(el.dataset.toast);
        });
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

    const update = () => {
        const selected = cards.filter((c) => c.getAttribute('aria-pressed') === 'true').length;
        label.textContent = `${toFa(selected)} ماژول انتخاب شده`;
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

    const fill = (digits, start = 0) => {
        digits.split('').slice(0, boxes.length - start).forEach((d, i) => (boxes[start + i].value = toFa(d)));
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
        if (timer) timer.textContent = toFa(`${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`);
    }, 1000);
}

/** ورودی‌های [data-fa-digits]: ارقام لاتین/عربی هنگام تایپ به فارسی نمایش داده می‌شوند (سرور خودش یکسان‌سازی می‌کند) */
function initFaDigits() {
    document.querySelectorAll('[data-fa-digits]').forEach((input) => {
        input.addEventListener('input', () => {
            const pos = input.selectionStart;
            input.value = toFa(input.value);
            input.setSelectionRange(pos, pos);
        });
    });
}

/**
 * آکاردئون انیمیشنی روی <details data-accordion data-accordion-group="..."> با <summary> و [data-accordion-content].
 * وضعیت ظاهری با ویژگی data-open (برای کلاس‌های data-open:) و باز/بسته شدن واقعی با ویژگی open است.
 * در هر گروه فقط یک مورد باز می‌ماند. با prefers-reduced-motion بدون انیمیشن.
 */
function initAccordions() {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const items = [...document.querySelectorAll('details[data-accordion]')];
    const DURATION = 320;
    const EASING = 'cubic-bezier(0.22, 1, 0.36, 1)';

    items.forEach((details) => {
        const summary = details.querySelector('summary');
        const content = details.querySelector('[data-accordion-content]');
        if (!summary || !content) return;
        let animation = null;

        const setOpen = (open) => {
            const startHeight = details.offsetHeight;
            animation?.cancel();
            animation = null;

            if (reduceMotion.matches) {
                details.open = open;
                details.toggleAttribute('data-open', open);
                details.style.height = details.style.overflow = '';
                return;
            }

            details.style.overflow = 'hidden';
            details.toggleAttribute('data-open', open);
            if (open) details.open = true;

            const borders = details.offsetHeight - details.clientHeight;
            const endHeight = open ? (details.style.height = 'auto', details.offsetHeight) : summary.offsetHeight + borders;
            details.style.height = `${startHeight}px`;

            animation = details.animate({ height: [`${startHeight}px`, `${endHeight}px`] }, { duration: DURATION, easing: EASING });
            if (open) content.animate({ opacity: [0, 1] }, { duration: DURATION, easing: 'ease-out' });

            const done = () => {
                if (!open) details.open = false;
                details.style.height = details.style.overflow = '';
                animation = null;
            };
            animation.onfinish = done;
            animation.oncancel = () => {
                details.style.height = details.style.overflow = '';
            };
        };

        details.dxSetOpen = setOpen;
        summary.addEventListener('click', (e) => {
            e.preventDefault();
            const willOpen = !details.hasAttribute('data-open');
            if (willOpen) {
                const group = details.dataset.accordionGroup;
                items.forEach((other) => {
                    if (other !== details && other.dataset.accordionGroup === group && other.hasAttribute('data-open')) other.dxSetOpen(false);
                });
            }
            setOpen(willOpen);
        });
    });
}

/**
 * ظاهر شدن یکی‌یکی (stagger) کارت‌ها: روی [data-reveal]. هر دسته‌ای که هم‌زمان وارد دید می‌شود با تأخیر پشت‌سرهم ظاهر می‌شود.
 * بدون جاوااسکریپت یا با prefers-reduced-motion همه چیز بی‌انیمیشن دیده می‌شود (قاعده‌ی CSS با scripting: enabled).
 */
function initReveal() {
    const items = [...document.querySelectorAll('[data-reveal]')];
    if (!items.length) return;
    if (!('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-revealed'));
        return;
    }
    const observer = new IntersectionObserver(
        (entries) => {
            entries
                .filter((entry) => entry.isIntersecting)
                .forEach((entry, i) => {
                    entry.target.style.setProperty('--i', i);
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                });
        },
        { threshold: 0, rootMargin: '0px 0px -60px 0px' }
    );
    items.forEach((el) => observer.observe(el));
}

/** پس از فیلتر/جستجو، کارت‌های نمایان دوباره پشت‌سرهم ظاهر می‌شوند */
function restagger(shownItems) {
    shownItems.forEach((el, i) => {
        if (!el.hasAttribute('data-reveal')) return;
        el.style.setProperty('--i', i);
        el.classList.add('is-revealed');
    });
}

/**
 * فایل‌های پیوست سوال متداول (مدیریت): کادر [data-faq-files] داخل فرم پنجره.
 * هر ردیف از روی <template> ساخته می‌شود و با نام files[n][id|title|size|url|upload] ارسال می‌شود:
 * id = فایل موجود، upload = فایل تازه‌انتخاب‌شده (با DataTransfer داخل ورودی همان ردیف)، url = لینک مستقیم.
 * دکمه‌ی بازکننده‌ی پنجره فهرست فعلی را در data-files (JSON) می‌دهد؛ سرور همه‌چیز را دوباره بررسی می‌کند.
 */
function initFaqFiles() {
    const box = document.querySelector('[data-faq-files]');
    const dialog = box?.closest('dialog');
    const template = box?.querySelector('template');
    if (!box || !dialog || !template) return;

    const list = box.querySelector('[data-faq-files-list]');
    const count = box.querySelector('[data-faq-files-count]');
    const picker = box.querySelector('[data-faq-file-picker]');
    const errorEl = box.querySelector('[data-faq-files-error]');
    const linkTitle = box.querySelector('[data-faq-link-title]');
    const linkSize = box.querySelector('[data-faq-link-size]');
    const linkUrl = box.querySelector('[data-faq-link-url]');
    const max = Number(box.dataset.max) || 10;
    const extensions = (box.dataset.extensions || '').split(',').filter(Boolean);
    let seq = 0;

    const fa = (value) => String(value).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
    const sizeLabel = (bytes) => {
        const kb = Math.max(1, Math.round(bytes / 1024));
        return kb >= 1024 ? `${fa((kb / 1024).toFixed(1))} مگابایت` : `${fa(kb)} کیلوبایت`;
    };
    const showError = (message) => {
        errorEl.textContent = message ?? '';
        errorEl.classList.toggle('hidden', !message);
    };
    const refresh = () => {
        count.textContent = `${fa(list.children.length)} فایل`;
    };

    function addRow({ id = '', title = '', name = '', size = '', url = '', file = null }) {
        if (list.children.length >= max) {
            showError(`برای هر سوال حداکثر ${fa(max)} فایل پیوست می‌شود.`);
            return false;
        }
        const row = template.content.firstElementChild.cloneNode(true);
        const n = seq++;
        const field = (key, value) => {
            const el = row.querySelector(`[data-f="${key}"]`);
            el.name = `files[${n}][${key}]`;
            if (value !== undefined) el.value = value ?? '';
            return el;
        };
        field('id', id);
        field('title', title);
        field('size', size);
        field('url', id ? '' : url); // لینک فایل موجود قابل تغییر نیست
        const upload = row.querySelector('[data-f="upload"]');
        if (file) {
            const transfer = new DataTransfer();
            transfer.items.add(file);
            upload.name = `files[${n}][upload]`;
            upload.files = transfer.files;
        } else {
            upload.remove();
        }
        row.querySelector('[data-f-name]').textContent = name;
        row.querySelector('[data-f-kind]').textContent = file ? 'فایل جدید' : url ? 'لینک' : 'بارگذاری‌شده';
        row.querySelector('[data-faq-file-remove]').addEventListener('click', () => {
            row.remove();
            refresh();
            showError('');
        });
        list.appendChild(row);
        refresh();
        return true;
    }

    function reset(files) {
        list.replaceChildren();
        picker.value = '';
        linkTitle.value = linkSize.value = linkUrl.value = '';
        refresh();
        (Array.isArray(files) ? files : []).forEach((item) => addRow(item));
    }

    const parse = (json) => {
        try {
            return JSON.parse(json || '[]');
        } catch {
            return [];
        }
    };

    picker.addEventListener('change', () => {
        showError('');
        for (const file of picker.files ?? []) {
            const extension = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
            if (!extensions.includes(extension)) {
                showError(`نوع فایل «${file.name}» مجاز نیست. پسوندهای مجاز: ${extensions.join('، ')}`);
                continue;
            }
            if (!addRow({ title: file.name.replace(/\.[^.]+$/, ''), name: file.name, size: sizeLabel(file.size), file })) break;
        }
        picker.value = '';
    });

    const addLink = () => {
        showError('');
        const value = linkUrl.value.trim();
        if (!value) return linkUrl.focus();
        let parsed;
        try {
            parsed = new URL(value);
        } catch {
            parsed = null;
        }
        if (!parsed || !['http:', 'https:'].includes(parsed.protocol)) {
            return showError('لینک فایل باید با http:// یا https:// شروع شود.');
        }
        const name = decodeURIComponent(parsed.pathname.split('/').pop() || '') || 'file';
        if (addRow({ title: linkTitle.value.trim() || name, name, size: linkSize.value.trim(), url: parsed.href })) {
            linkTitle.value = linkSize.value = linkUrl.value = '';
        }
    };
    box.querySelector('[data-faq-link-add]').addEventListener('click', addLink);
    // Enter در فیلدهای لینک، لینک را اضافه می‌کند (نه ارسال کل فرم)
    [linkTitle, linkSize, linkUrl].forEach((input) =>
        input.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            addLink();
        })
    );

    document.querySelectorAll(`[data-form-dialog-open="${dialog.id}"]`).forEach((btn) =>
        btn.addEventListener('click', () => {
            showError('');
            reset(parse(btn.dataset.files));
        })
    );

    // بعد از خطای اعتبارسنجی: ردیف‌های قبلی (بدون فایل‌های تازه) از data-initial برمی‌گردند
    reset(parse(box.dataset.initial));
}

/**
 * ویرایشگر متن قالب‌دار ساده (مدیریت ← متن پاسخ سوال متداول): کادر [data-rich] شامل
 *   [data-rich-editor] (contenteditable)، [data-rich-input] (textarea مخفی که با فرم ارسال می‌شود)،
 *   دکمه‌های [data-rich-cmd="bold|removeFormat"] و [data-rich-color="#rrggbb"].
 * خروجی فقط <strong>، <span style="color:#rrggbb"> و <br> است (سرور هم با RichText::sanitize همین را تضمین می‌کند).
 * در پنجره‌ی فرم، دکمه‌ی بازکننده مقدار را در data-field-<نام> می‌دهد.
 */
const escapeHtml = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

function richColor(value) {
    const v = (value || '').trim().toLowerCase();
    if (/^#[0-9a-f]{6}$/.test(v)) return v;
    if (/^#[0-9a-f]{3}$/.test(v)) return '#' + [...v.slice(1)].map((c) => c + c).join('');
    const rgb = v.match(/^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$/);
    if (rgb && rgb.slice(1).every((n) => Number(n) <= 255)) return '#' + rgb.slice(1).map((n) => Number(n).toString(16).padStart(2, '0')).join('');
    return '';
}

/** محتوای ویرایشگر → HTML یکدست (فقط strong / span رنگی / br) */
function serializeRich(root) {
    let out = '';
    const lineBreak = () => {
        if (out && !out.endsWith('<br>')) out += '<br>';
    };
    const walk = (node) => {
        if (node.nodeType === Node.TEXT_NODE) {
            out += escapeHtml(node.nodeValue.replace(/\u00a0/g, ' ').replace(/\n/g, ' '));
            return;
        }
        if (node.nodeType !== Node.ELEMENT_NODE) return;
        const tag = node.tagName.toLowerCase();
        if (tag === 'br') {
            out += '<br>';
            return;
        }
        if (tag === 'script' || tag === 'style') return;
        const block = ['div', 'p', 'li', 'ul', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre'].includes(tag);
        if (block) lineBreak();

        const weight = node.style?.fontWeight;
        const bold = tag === 'b' || tag === 'strong' || weight === 'bold' || Number(weight) >= 600;
        const color = richColor(tag === 'font' ? node.getAttribute('color') : node.style?.color);
        if (bold) out += '<strong>';
        if (color) out += `<span style="color:${color}">`;
        node.childNodes.forEach(walk);
        if (color) out += '</span>';
        if (bold) out += '</strong>';

        if (block) lineBreak();
    };
    root.childNodes.forEach(walk);

    out = out.replace(/^(?:\s|<br>)+|(?:\s|<br>)+$/g, '');
    return out.replace(/<[^>]*>/g, '').trim() ? out : '';
}

function initRichEditors() {
    document.querySelectorAll('[data-rich]').forEach((box) => {
        const editor = box.querySelector('[data-rich-editor]');
        const input = box.querySelector('[data-rich-input]');
        const form = box.closest('form');
        const dialog = box.closest('dialog');
        if (!editor || !input) return;

        const boldBtn = box.querySelector('[data-rich-cmd="bold"]');
        const sync = () => {
            input.value = serializeRich(editor);
            if (input.value) editor.removeAttribute('aria-invalid');
        };
        const refresh = () => {
            if (!boldBtn) return;
            const active = editor.contains(document.getSelection()?.anchorNode) && document.queryCommandState('bold');
            boldBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
        };
        // مقدار (HTML امن‌شده‌ی سرور) در ویرایشگر؛ برای اطمینان همان‌جا دوباره یکدست می‌شود
        const load = (html) => {
            const holder = document.createElement('template');
            holder.innerHTML = html || '';
            editor.innerHTML = serializeRich(holder.content);
            sync();
            refresh();
        };
        const run = (command, value = null) => {
            editor.focus();
            document.execCommand('styleWithCSS', false, false);
            document.execCommand(command, false, value);
            sync();
            refresh();
        };

        box.querySelectorAll('[data-rich-cmd], [data-rich-color]').forEach((btn) => {
            // انتخاب متن با کلیک روی دکمه از بین نرود
            btn.addEventListener('mousedown', (e) => e.preventDefault());
            btn.addEventListener('click', () => (btn.dataset.richColor ? run('foreColor', btn.dataset.richColor) : run(btn.dataset.richCmd)));
        });

        editor.addEventListener('input', () => {
            // مرورگر بعد از پاک‌کردن همه‌ی متن یک <br> تنها می‌گذارد؛ برای نمایش متن راهنما خالی می‌شود
            if (!editor.textContent.trim() && !editor.querySelector('br + br')) editor.innerHTML = '';
            sync();
        });
        editor.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.isComposing) {
                e.preventDefault();
                document.execCommand('insertLineBreak');
            }
        });
        // چسباندن فقط به‌صورت متن ساده (قالب‌های بیرونی وارد نشوند)
        editor.addEventListener('paste', (e) => {
            e.preventDefault();
            document.execCommand('insertText', false, e.clipboardData?.getData('text/plain') ?? '');
        });
        editor.addEventListener('drop', (e) => e.preventDefault());
        document.addEventListener('selectionchange', refresh);

        form?.addEventListener('submit', (e) => {
            sync();
            if (input.value) return;
            e.preventDefault();
            editor.setAttribute('aria-invalid', 'true');
            editor.focus();
            showToast('متن پاسخ را وارد کنید.');
        });

        if (dialog) {
            const key = 'field' + input.name.charAt(0).toUpperCase() + input.name.slice(1);
            document.querySelectorAll(`[data-form-dialog-open="${dialog.id}"]`).forEach((btn) =>
                btn.addEventListener('click', () => load(btn.dataset[key] ?? ''))
            );
        }

        // بعد از خطای اعتبارسنجی: مقدار قبلی از textarea برمی‌گردد
        load(input.value);
    });
}

/**
 * ورودی تگ چندتایی (کامپوننت <x-tag-input>): کادر [data-tag-input] با data-name، data-max، data-max-length.
 * Enter یا ویرگول تگ را اضافه می‌کند، Backspace در ورودی خالی آخرین تگ را برمی‌دارد، دکمه‌های [data-tag-suggest] تگ موجود را اضافه می‌کنند.
 * هر تگ یک input مخفی با نام <name>[] است. در پنجره‌ی فرم، دکمه‌ی بازکننده فهرست را در data-<name> (JSON) می‌دهد.
 */
function initTagInputs() {
    document.querySelectorAll('[data-tag-input]').forEach((root) => {
        const box = root.querySelector('[data-tag-box]');
        const template = box.querySelector('template');
        const text = box.querySelector('[data-tag-text]');
        const suggestions = [...root.querySelectorAll('[data-tag-suggest]')];
        const name = root.dataset.name || 'tags';
        const max = Number(root.dataset.max) || 10;
        const maxLength = Number(root.dataset.maxLength) || 50;
        const key = (value) => normalize(value);
        const parse = (json) => {
            try {
                const list = JSON.parse(json || '[]');
                return Array.isArray(list) ? list : [];
            } catch {
                return [];
            }
        };

        const chips = () => [...box.querySelectorAll('[data-tag]')];
        const values = () => chips().map((chip) => chip.querySelector('input').value);
        const refresh = () => {
            const used = new Set(values().map(key));
            suggestions.forEach((btn) => (btn.hidden = used.has(key(btn.dataset.tagSuggest))));
        };

        const add = (raw) => {
            const value = String(raw ?? '').replace(/\s+/g, ' ').trim().slice(0, maxLength);
            if (!value || chips().length >= max || values().some((v) => key(v) === key(value))) return;
            const chip = template.content.firstElementChild.cloneNode(true);
            chip.querySelector('[data-tag-label]').textContent = value;
            const input = chip.querySelector('input');
            input.name = `${name}[]`;
            input.value = value;
            chip.querySelector('[data-tag-remove]').setAttribute('aria-label', `حذف گروه ${value}`);
            box.insertBefore(chip, text);
            refresh();
        };
        const commit = () => {
            text.value.split(/[,،]/).forEach(add);
            text.value = '';
        };
        const reset = (list) => {
            chips().forEach((chip) => chip.remove());
            text.value = '';
            list.forEach(add);
            refresh();
        };

        text.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ',' || event.key === '،') {
                // Enter در ورودی خالی، فرم را مثل همیشه ارسال می‌کند
                if (event.key === 'Enter' && !text.value.trim()) return;
                event.preventDefault();
                commit();
            } else if (event.key === 'Backspace' && !text.value) {
                chips().pop()?.remove();
                refresh();
            }
        });
        // ویرگول تایپ‌شده یا متن چسبانده‌شده‌ی دارای ویرگول
        text.addEventListener('input', () => /[,،]/.test(text.value) && commit());
        text.addEventListener('blur', commit);
        text.closest('form')?.addEventListener('submit', commit);

        box.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-tag-remove]');
            if (remove) {
                remove.closest('[data-tag]').remove();
                refresh();
            }
            text.focus();
        });
        suggestions.forEach((btn) => btn.addEventListener('click', () => add(btn.dataset.tagSuggest)));

        const dialog = root.closest('dialog');
        if (dialog) {
            document.querySelectorAll(`[data-form-dialog-open="${dialog.id}"]`).forEach((btn) =>
                btn.addEventListener('click', () => {
                    box.removeAttribute('aria-invalid');
                    reset(parse(btn.dataset[name]));
                })
            );
        }

        reset(parse(root.dataset.initial));
    });
}

/** منوی کناری پنل در موبایل: باز/بسته با دکمه، پس‌زمینه، Esc و کلیک روی لینک */
function initPanelShell() {
    const sidebar = document.getElementById('portal-sidebar');
    const backdrop = document.querySelector('[data-panel-backdrop]');
    const openBtn = document.querySelector('[data-panel-open]');
    if (!sidebar || !openBtn) return;

    // کلاس‌هایی که منو را در موبایل به‌صورت کشوی ثابت نشان می‌دهند
    const OPEN = ['flex', 'fixed', 'top-0', 'right-0', 'bottom-0', 'z-40', 'shadow-2xl'];

    const setOpen = (open) => {
        sidebar.classList.toggle('hidden', !open);
        OPEN.forEach((c) => sidebar.classList.toggle(c, open));
        backdrop?.classList.toggle('hidden', !open);
        openBtn.setAttribute('aria-expanded', String(open));
        document.documentElement.classList.toggle('overflow-hidden', open);
    };

    openBtn.addEventListener('click', () => setOpen(true));
    backdrop?.addEventListener('click', () => setOpen(false));
    sidebar.querySelectorAll('[data-panel-close]').forEach((btn) => btn.addEventListener('click', () => setOpen(false)));
    sidebar.querySelectorAll('a[href]:not([data-toast])').forEach((a) => a.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && openBtn.getAttribute('aria-expanded') === 'true') setOpen(false);
    });
    // با بزرگ شدن صفحه تا اندازه‌ی دسکتاپ، حالت کشو را ببند
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => e.matches && setOpen(false));
}

/** داشبورد: با انتخاب نرم‌افزار، شاخص‌ها از data-* کارت انتخاب‌شده به‌روز می‌شوند */
function initProductSwitcher() {
    const cards = [...document.querySelectorAll('[data-product-card]')];
    if (!cards.length) return;

    const fields = {
        days: 'days', expiry: 'expiry', current: 'current', 'last-login': 'lastLogin',
        latest: 'latest', 'release-date': 'releaseDate', tickets: 'tickets', 'tickets-detail': 'ticketsDetail',
    };

    cards.forEach((card) => {
        card.addEventListener('click', () => {
            cards.forEach((c) => c.setAttribute('aria-pressed', String(c === card)));
            Object.entries(fields).forEach(([kpi, key]) => {
                const el = document.querySelector(`[data-kpi="${kpi}"]`);
                if (el) el.textContent = card.dataset[key] ?? '';
            });
        });
    });
}

initTabs();
initMobileMenu();
initAccordions();
initReveal();
initPanelShell();
initProductSwitcher();
initDialogs();
initFormDialogs();
initIconUploader();
initFaqFiles();
initRichEditors();
initTagInputs();
initFilter();
initToasts();
initTutorials();
initModulePicker();
initPasswordToggles();
initOtpBoxes();
initOtpResend();
initFaDigits();
