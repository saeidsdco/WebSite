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
                else field.value = isPersianDigitField(field) ? toFa(value) : value;
            });

            // پس از تنظیم مقدار رادیوها، نمایش/غیرفعال‌بودن ورودی‌های وابسته را همگام کن.
            form.querySelectorAll('input[name="file_source"]:checked').forEach((radio) => {
                radio.dispatchEvent(new Event('change', { bubbles: true }));
            });

            form.querySelectorAll('[data-time-picker]').forEach((picker) => {
                const value = form.elements[picker.dataset.timeField || 'duration']?.value || '';
                const [hour = '', minute = ''] = value.split(':');
                picker.querySelector('[data-time-hour]').value = hour;
                picker.querySelector('[data-time-minute]').value = minute;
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



/** انتخاب منبع فایل در فرم «سایر نرم‌افزارها»: فایل و لینک هرگز هم‌زمان ارسال نمی‌شوند. */
function initOtherSoftwareSourceToggle() {
    const root = document.querySelector('[data-other-software-source]');
    const form = root?.closest('form');
    if (!root || !form) return;

    const uploadInput = form.querySelector('input[name="file"]');
    const urlInput = form.querySelector('input[name="file_url"]');
    const uploadPanel = root.querySelector('[data-source-panel="upload"]');
    const linkPanel = root.querySelector('[data-source-panel="link"]');
    const fileLabel = form.querySelector('[data-file-pick-label]');
    if (!uploadInput || !urlInput || !uploadPanel || !linkPanel) return;

    const sync = (clearInactive = false) => {
        const mode = root.querySelector('input[name="file_source"]:checked')?.value || 'upload';
        const uploadMode = mode === 'upload';

        uploadPanel.hidden = !uploadMode;
        linkPanel.hidden = uploadMode;
        uploadPanel.style.display = uploadMode ? 'flex' : 'none';
        linkPanel.style.display = uploadMode ? 'none' : 'flex';
        uploadInput.disabled = !uploadMode;
        urlInput.disabled = uploadMode;

        if (clearInactive && uploadMode) {
            urlInput.value = '';
        } else if (clearInactive) {
            uploadInput.value = '';
            if (fileLabel) {
                const current = uploadInput.dataset.current || '';
                fileLabel.textContent = current ? `فایل فعلی: ${current}` : (fileLabel.dataset.empty || 'برای انتخاب فایل EXE کلیک کنید');
            }
        }
    };

    root.querySelectorAll('input[name="file_source"]').forEach((radio) => {
        radio.addEventListener('change', () => sync(true));
    });

    sync(false);
}

/**
 * پیشرفت واقعی آپلود فایل‌های حجیم با XMLHttpRequest.upload؛
 * فقط فرم‌های صریحاً علامت‌گذاری‌شده و فقط وقتی فایل واقعی انتخاب شده باشد.
 * فرم‌های عکس/آرم عمداً در این سازوکار قرار نمی‌گیرند.
 */
function initUploadProgress() {
    document.querySelectorAll('form[data-track-upload]').forEach((form) => {
        if (form.dataset.uploadProgressReady === '1') return;
        form.dataset.uploadProgressReady = '1';

        const panel = form.querySelector('[data-upload-progress]');
        const bar = panel?.querySelector('[role="progressbar"]');
        const fill = panel?.querySelector('[data-upload-progress-bar]');
        const percent = panel?.querySelector('[data-upload-progress-percent]');
        const label = panel?.querySelector('[data-upload-progress-label]');
        const status = panel?.querySelector('[data-upload-progress-status]');
        if (!panel || !bar || !fill || !percent || !label || !status) return;

        form.addEventListener('submit', (event) => {
            if (form.dataset.uploading === '1') {
                event.preventDefault();
                return;
            }

            const payload = new FormData(form);
            const hasFile = [...payload.values()].some((value) =>
                value instanceof File && value.name !== '' && value.size > 0
            );

            // لینک مستقیم، ذخیره‌ی متنی یا ویرایش بدون انتخاب فایل، مثل قبل submit می‌شود.
            if (!hasFile) return;

            event.preventDefault();
            form.dataset.uploading = '1';
            panel.hidden = false;
            status.classList.remove('text-red-600');
            label.textContent = 'در حال بارگذاری فایل...';
            status.textContent = 'لطفاً تا پایان بارگذاری، پنجره را نبندید.';
            fill.style.width = '0%';
            percent.textContent = toFa('0%');
            bar.setAttribute('aria-valuenow', '0');

            const submitButtons = [...form.querySelectorAll('button[type="submit"], input[type="submit"]')];
            const previousStates = submitButtons.map((button) => button.disabled);
            submitButtons.forEach((button) => { button.disabled = true; });

            const finishWithError = (message) => {
                form.dataset.uploading = '0';
                submitButtons.forEach((button, index) => { button.disabled = previousStates[index]; });
                label.textContent = 'بارگذاری انجام نشد';
                status.textContent = message;
                status.classList.add('text-red-600');
            };

            const xhr = new XMLHttpRequest();
            xhr.open((form.method || 'POST').toUpperCase(), form.action, true);
            xhr.setRequestHeader('Accept', 'text/html');

            xhr.upload.addEventListener('progress', (progressEvent) => {
                if (!progressEvent.lengthComputable || progressEvent.total <= 0) return;
                const value = Math.min(100, Math.round((progressEvent.loaded / progressEvent.total) * 100));
                fill.style.width = `${value}%`;
                percent.textContent = toFa(`${value}%`);
                bar.setAttribute('aria-valuenow', String(value));
                if (value >= 100) {
                    label.textContent = 'ارسال فایل کامل شد';
                    status.textContent = 'در حال پردازش و ذخیره‌سازی در سرور...';
                }
            });

            xhr.addEventListener('load', () => {
                if (xhr.status >= 200 && xhr.status < 400) {
                    fill.style.width = '100%';
                    percent.textContent = toFa('100%');
                    bar.setAttribute('aria-valuenow', '100');
                    label.textContent = 'بارگذاری کامل شد';
                    status.textContent = 'در حال بازگشت به صفحه...';
                    window.location.assign(xhr.responseURL || window.location.href);
                    return;
                }

                const message = xhr.status === 413
                    ? 'سرور به دلیل محدودیت حجم، فایل را نپذیرفت. محدودیت آپلود هاست را بررسی کنید.'
                    : xhr.status === 419
                        ? 'نشست شما منقضی شده است. صفحه را تازه‌سازی و دوباره تلاش کنید.'
                        : `سرور نتوانست فایل را ذخیره کند (خطای ${xhr.status}).`;
                finishWithError(message);
            });
            xhr.addEventListener('error', () => finishWithError('ارتباط با سرور قطع شد. اتصال اینترنت را بررسی و دوباره تلاش کنید.'));
            xhr.addEventListener('abort', () => finishWithError('بارگذاری فایل متوقف شد. برای تلاش دوباره، دکمه ذخیره را بزنید.'));
            xhr.send(payload);
        });
    });
}

/**
 * کمک‌های کوچک فرم: [data-auto-submit] با تغییر مقدار فرمش را می‌فرستد (مثل تغییر وضعیت تیکت)؛
 * select[data-nav-select] با انتخاب هر گزینه به آدرسِ مقدار آن می‌رود (مثل جابه‌جایی بین کاربران)؛
 * دکمه‌ی [data-template="متن"][data-template-target="id"] متن آماده را در کادر متن می‌گذارد.
 */
function initFormHelpers() {
    document.querySelectorAll('[data-auto-submit]').forEach((el) => el.addEventListener('change', () => el.form?.requestSubmit()));
    document.querySelectorAll('select[data-nav-select]').forEach((el) => el.addEventListener('change', () => el.value && window.location.assign(el.value)));
    document.querySelectorAll('input[type="file"][data-file-label]').forEach((input) => {
        input.addEventListener('change', () => {
            const target = document.querySelector(`[data-file-name="${input.dataset.fileLabel}"]`);
            if (target && input.files?.[0]) target.textContent = input.files[0].name;
        });
    });
    document.querySelectorAll('[data-template]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.templateTarget);
            if (!target) return;
            target.value = isPersianDigitField(target) ? toFa(btn.dataset.template) : btn.dataset.template;
            target.focus();
        });
    });
}

/** یکسان‌سازی متن فارسی برای جستجو (ي/ك عربی، نیم‌فاصله، کشیده) */
const normalize = (s) =>
    toLatin(s).replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[\u200c\u0640]/g, '').replace(/\s+/g, ' ').toLowerCase().trim();

/**
 * جستجو + فیلتر دسته‌بندی (ماژول‌ها، ابزار، آموزش، سوالات متداول، جدول‌های مدیریت).
 * نشانه‌ها: [data-filter-search] ورودی، [data-filter-btn][data-filter-value] دکمه‌ها یا select[data-filter-select]،
 * [data-filter-item][data-filter-category][data-search] آیتم‌ها، [data-filter-empty] پیام «یافت نشد»،
 * [data-filter-count][data-unit] شمارنده (واحد پیش‌فرض «مورد»).
 * data-filter-category می‌تواند چند مقدار با فاصله باشد (آیتم چندتگی).
 * صفحه‌ای که چند لیست جدا دارد هر لیست را داخل یک [data-filter-scope] می‌گذارد.
 */
function initFilter() {
    const scopes = [...document.querySelectorAll('[data-filter-scope]')];
    (scopes.length ? scopes : [document]).forEach(setupFilter);
}

function setupFilter(root) {
    const items = [...root.querySelectorAll('[data-filter-item]')];
    if (!items.length) return;

    const input = root.querySelector('[data-filter-search]');
    const buttons = [...root.querySelectorAll('[data-filter-btn]')];
    const select = root.querySelector('select[data-filter-select]');
    const groupSelect = root.querySelector('select[data-filter-group]');
    const empty = root.querySelector('[data-filter-empty]');
    const texts = new Map(items.map((item) => [item, normalize(item.dataset.search ?? item.textContent)]));
    let category = 'all';
    let group = 'all';

    const apply = () => {
        const query = normalize(input?.value ?? '');
        let shown = 0;
        items.forEach((item) => {
            const itemGroup = item.dataset.filterGroup ?? 'all';
            const match =
                (category === 'all' || (item.dataset.filterCategory ?? '').split(/\s+/).includes(category)) &&
                (group === 'all' || itemGroup === 'all' || itemGroup === group) &&
                (query === '' || texts.get(item).includes(query));
            item.hidden = !match;
            if (match) shown++;
        });
        if (empty) empty.hidden = shown > 0;
        root.querySelectorAll('[data-filter-count]').forEach((el) => (el.textContent = `${toFa(shown)} ${el.dataset.unit || 'مورد'}`));
        restagger(items.filter((item) => !item.hidden));
    };

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            category = btn.dataset.filterValue;
            buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
            apply();
        });
    });
    select?.addEventListener('change', () => {
        category = select.value;
        apply();
    });
    groupSelect?.addEventListener('change', () => {
        group = groupSelect.value;
        apply();
    });
    input?.addEventListener('input', apply);
    // جستجوی از پیش پرشده (مثل ?q= در لیست کاربران)
    if (input?.value) apply();
}

/**
 * پیش‌نمایش زنده‌ی نوار تبلیغات (مدیریت ← تبلیغات و تخفیفات): فرم [data-promo-form][data-ribbons] و
 * بخش‌های [data-promo-preview="banner|before|badge|after|phones|status|off"] با هر تغییر فرم به‌روز می‌شوند.
 */
function initPromoPreview() {
    const form = document.querySelector('[data-promo-form]');
    if (!form) return;

    const ribbons = JSON.parse(form.dataset.ribbons || '{}');
    const part = (name) => document.querySelector(`[data-promo-preview="${name}"]`);
    const sync = () => {
        ['before', 'badge', 'after', 'phones'].forEach((name) => {
            const el = part(name);
            if (!el) return;
            const value = form.elements[`${name}_text`].value.trim();
            el.hidden = value === '';
            (el.querySelector('[data-promo-text]') ?? el).textContent = value;
        });

        const [top, bottom] = ribbons[form.elements.ribbon_color.value] ?? [];
        if (top) document.querySelector('[data-promo-stop="top"]')?.setAttribute('stop-color', top);
        if (bottom) document.querySelector('[data-promo-stop="bottom"]')?.setAttribute('stop-color', bottom);

        const on = form.elements.enabled.checked;
        part('banner').hidden = !on;
        part('off').hidden = on;
        const status = part('status');
        status.textContent = on ? status.dataset.on : status.dataset.off;
        ['bg-emerald-50', 'border-emerald-200', 'text-emerald-700'].forEach((c) => status.classList.toggle(c, on));
        ['bg-slate-100', 'border-dx-border', 'text-dx-muted'].forEach((c) => status.classList.toggle(c, !on));
    };

    form.addEventListener('input', sync);
    form.elements.enabled.addEventListener('change', sync);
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

/** انتخاب مدت زمان به شکل ۲۴ساعته با ارقام فارسی و مقدار نهایی استاندارد HH:mm. */
function initTimePickers() {
    document.querySelectorAll('[data-time-picker]').forEach((picker) => {
        const form = picker.closest('form');
        const fieldName = picker.dataset.timeField || 'duration';
        const hidden = form?.elements[fieldName];
        const hour = picker.querySelector('[data-time-hour]');
        const minute = picker.querySelector('[data-time-minute]');
        if (!hidden || !hour || !minute) return;

        const syncFromValue = () => {
            const [h = '', m = ''] = (hidden.value || '').split(':');
            hour.value = h;
            minute.value = m;
        };

        const syncToValue = () => {
            if (!hour.value && !minute.value) {
                hidden.value = '';
                return;
            }
            if (!hour.value) hour.value = '00';
            if (!minute.value) minute.value = '00';
            hidden.value = `${hour.value}:${minute.value}`;
        };

        hour.addEventListener('change', syncToValue);
        minute.addEventListener('change', syncToValue);
        form.addEventListener('submit', syncToValue);
        syncFromValue();
    });
}

/** صفحه آموزش: نمایش درون‌صفحه‌ای ویدیو/مقاله؛ هنگام بستن، رسانه متوقف می‌شود. */
function initTutorials() {
    const viewers = [...document.querySelectorAll('[data-tutorial-viewer]')];

    const stopViewer = (viewer) => {
        viewer?.querySelectorAll('[data-tutorial-iframe]').forEach((frame) => {
            // حذف src در برخی پلیرهای خارجی کافی نیست؛ خود browsing context را با تعویض iframe نابود می‌کنیم.
            frame.removeAttribute('src');
            const inactiveFrame = frame.cloneNode(false);
            frame.replaceWith(inactiveFrame);
        });

        viewer?.querySelectorAll('video').forEach((video) => {
            video.pause();
            video.removeAttribute('src');
            video.querySelectorAll('source').forEach((source) => source.removeAttribute('src'));
            video.load();
            video.currentTime = 0;
        });
    };

    const startViewer = (viewer) => {
        viewer?.querySelectorAll('[data-tutorial-iframe][data-src]').forEach((frame) => {
            const source = frame.dataset.src;
            if (source && frame.getAttribute('src') !== source) frame.setAttribute('src', source);
        });
    };

    document.querySelectorAll('[data-open-tutorial]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.openTutorial);
            viewers.forEach((viewer) => {
                if (viewer !== target) stopViewer(viewer);
                viewer.hidden = viewer !== target;
            });
            startViewer(target);
            target?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    });

    document.querySelectorAll('[data-close-tutorial]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const viewer = btn.closest('[data-tutorial-viewer]');
            stopViewer(viewer);
            if (viewer) viewer.hidden = true;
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

/**
 * همه‌ی ورودی‌های متنی معمولی ارقام را هنگام نمایش/تایپ فارسی می‌کنند.
 * فیلدهای فنی (رمز، ایمیل، URL، کلاس is-ltr و data-keep-latin) دست‌نخورده می‌مانند.
 * ورودی‌های عددی مشخص‌شده با inputmode یا data-fa-digits پیش از ارسال فرم به لاتین برمی‌گردند
 * تا اعتبارسنجی و ذخیره‌سازی فعلی برنامه بدون تغییر کار کند.
 */
function isPersianDigitField(field) {
    if (!(field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement)) return false;
    if (field.hasAttribute('hidden') || field.hasAttribute('data-keep-latin') || field.closest('[data-keep-latin]')) return false;
    if (field.classList.contains('is-ltr')) return false;
    if (field instanceof HTMLTextAreaElement) return true;
    if (!['text', 'search', 'tel'].includes(field.type)) return false;
    if (/password|email|url/i.test(field.getAttribute('autocomplete') || '')) return false;
    return true;
}

function localizeFieldDigits(field) {
    if (!isPersianDigitField(field) || !field.value) return;
    const value = toFa(field.value);
    if (value === field.value) return;

    const start = field.selectionStart;
    const end = field.selectionEnd;
    field.value = value;
    if (start !== null && end !== null) field.setSelectionRange(start, end);
}

function localizeSelectDigits(select) {
    if (!(select instanceof HTMLSelectElement) || select.hasAttribute('data-keep-latin') || select.classList.contains('is-ltr')) return;
    select.querySelectorAll('option').forEach((option) => {
        option.textContent = toFa(option.textContent);
    });
}

/** ارقام معمولی در کل فرم‌ها فارسی‌اند؛ فقط فیلدهای عددی قبل از submit برای سرور لاتین می‌شوند. */
function initFaDigits() {
    document.querySelectorAll('input, textarea').forEach(localizeFieldDigits);
    document.querySelectorAll('select').forEach(localizeSelectDigits);

    // capture باعث می‌شود فیلترهای زنده نیز مقدار فارسی‌شده را در همان رویداد ببینند.
    document.addEventListener('input', (event) => localizeFieldDigits(event.target), true);
    document.addEventListener('focusin', (event) => {
        localizeFieldDigits(event.target);
        localizeSelectDigits(event.target);
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const latinFields = [];
        [...form.elements].forEach((field) => {
            if (!isPersianDigitField(field)) return;
            const inputMode = field.getAttribute('inputmode');
            const needsLatin = field.hasAttribute('data-fa-digits')
                || field.type === 'tel'
                || ['numeric', 'decimal', 'tel'].includes(inputMode);
            if (needsLatin) {
                field.value = toLatin(field.value);
                latinFields.push(field);
            }
        });

        // اگر یک listener دیگر ارسال فرم را لغو کرد، ظاهر فارسی فیلدها حفظ شود.
        setTimeout(() => latinFields.forEach(localizeFieldDigits), 0);
    }, true);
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
 * انتخاب فایل ساده در فرم‌های پنجره‌ای: input[data-file-pick] + [data-file-pick-label] (نام فایل انتخاب‌شده).
 * دکمه‌ی بازکننده‌ی پنجره نام فایل فعلی را در data-file-name می‌دهد (خالی = هنوز فایلی نیست).
 */
function initFilePickers() {
    document.querySelectorAll('input[data-file-pick]').forEach((input) => {
        const label = input.closest('form')?.querySelector('[data-file-pick-label]');
        if (!label) return;
        const empty = label.dataset.empty || label.textContent;
        const show = (current) => {
            label.textContent = input.files[0]?.name || (current ? `فایل فعلی: ${current}` : empty);
        };
        input.addEventListener('change', () => show(input.dataset.current));

        const dialog = input.closest('dialog');
        if (!dialog) return;
        document.querySelectorAll(`[data-form-dialog-open="${dialog.id}"]`).forEach((btn) =>
            btn.addEventListener('click', () => {
                input.value = '';
                input.dataset.current = btn.dataset.fileName || '';
                show(input.dataset.current);
            })
        );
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

/** داشبورد: با انتخاب نرم‌افزار، شاخص‌ها، وضعیت فعال/غیرفعال، دانلود فایل نصبی و ماژول‌ها به‌روز می‌شوند */
function initProductSwitcher() {
    const cards = [...document.querySelectorAll('[data-product-card]')];
    if (!cards.length) return;

    const fields = {
        'support-badge': 'supportBadge', days: 'days', 'days-unit': 'daysUnit', expiry: 'expiry',
        current: 'current', 'last-login': 'lastLogin', latest: 'latest', 'release-date': 'releaseDate',
        tickets: 'tickets', 'tickets-detail': 'ticketsDetail', 'company-limit': 'companyLimit',
    };
    const toneClasses = {
        emerald: 'bg-emerald-50 border-emerald-200 text-emerald-700',
        orange: 'bg-orange-50 border-orange-200 text-dx-orange',
        red: 'bg-red-50 border-red-200 text-red-700',
        muted: 'bg-slate-100 border-slate-200 text-dx-muted',
    };
    const allToneTokens = Object.values(toneClasses).join(' ').split(' ');

    cards.forEach((card) => {
        card.addEventListener('click', () => {
            cards.forEach((c) => c.setAttribute('aria-pressed', String(c === card)));
            Object.entries(fields).forEach(([kpi, key]) => {
                const el = document.querySelector(`[data-kpi="${kpi}"]`);
                if (el) el.textContent = card.dataset[key] ?? '';
            });

            const badge = document.querySelector('[data-kpi="support-badge"]');
            if (badge) {
                badge.classList.remove(...allToneTokens);
                badge.classList.add(...(toneClasses[card.dataset.supportTone] ?? toneClasses.muted).split(' '));
            }

            const isActive = card.dataset.active === '1';
            const inactiveBanner = document.querySelector('[data-inactive-banner]');
            const inactiveName = document.querySelector('[data-inactive-name]');
            if (inactiveBanner) inactiveBanner.classList.toggle('hidden', isActive);
            if (inactiveName) inactiveName.textContent = card.dataset.name ?? '';
            document.querySelectorAll('[data-dashboard-body]').forEach((el) => el.classList.toggle('opacity-65', !isActive));

            const installerLink = document.querySelector('[data-installer-link]');
            const url = card.dataset.installerUrl || '';
            if (installerLink) {
                installerLink.href = url || '#';
                installerLink.classList.toggle('hidden', !url);
            }

            const isSigma = card.dataset.sigma === '1';
            const modulesSection = document.querySelector('[data-modules-section]');
            const modulesHeading = document.querySelector('[data-modules-heading]');
            if (modulesSection) modulesSection.classList.toggle('hidden', !isSigma);
            if (modulesHeading) modulesHeading.textContent = isSigma ? 'ماژول‌های فعال نرم‌افزار شما' : 'دریافت و مدیریت نرم‌افزار';

            if (isSigma) {
                let modules = [];
                try { modules = JSON.parse(card.dataset.modules || '[]'); } catch {}
                modules.forEach((m) => {
                    const box = document.querySelector(`[data-module-card="${m.key}"]`);
                    if (!box) return;
                    const on = Boolean(m.on);
                    box.className = `p-3.5 rounded-xl border flex items-center justify-between gap-2 ${on ? 'bg-dx-surface-alt border-dx-border' : 'bg-dx-surface-alt/50 border-dx-border/70 opacity-75'}`;
                    const icon = box.querySelector('[data-module-icon]');
                    if (icon) { icon.classList.toggle('text-dx-orange', on); icon.classList.toggle('text-dx-muted', !on); }
                    const name = box.querySelector('[data-module-name]');
                    if (name) name.className = `text-xs ${on ? 'font-bold text-dx-ink' : 'font-semibold text-dx-muted'}`;
                    const state = box.querySelector('[data-module-state]');
                    if (state) state.className = `inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] ${on ? 'bg-emerald-50 border-emerald-200 font-bold text-emerald-700' : 'bg-slate-100 border-slate-200 font-semibold text-dx-muted'}`;
                    const dot = box.querySelector('[data-module-dot]');
                    if (dot) dot.className = `w-1.5 h-1.5 rounded-full ${on ? 'bg-emerald-500' : 'bg-slate-400'}`;
                    const label = box.querySelector('[data-module-label]');
                    if (label) label.textContent = on ? 'روشن' : 'خاموش';
                });
                const comCard = document.querySelector('[data-company-limit-card]');
                if (comCard) comCard.classList.toggle('hidden', !(card.dataset.companyLimit || ''));
            }
        });
    });
}


/** تقویم شمسی بازشو برای ورودی [data-jalali-input] داخل [data-jalali-picker]. */
function initJalaliDatePickers() {
    const months = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    const breaks = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];
    const pad = (n) => String(n).padStart(2, '0');
    const isLeap = (jy) => {
        let leapJ = -14, jp = breaks[0], jump = 0;
        for (let i = 1; i < breaks.length; i++) {
            const jm = breaks[i];
            jump = jm - jp;
            if (jy < jm) break;
            leapJ += Math.floor(jump / 33) * 8 + Math.floor((jump % 33) / 4);
            jp = jm;
        }
        let n = jy - jp;
        leapJ += Math.floor(n / 33) * 8 + Math.floor(((n % 33) + 3) / 4);
        if ((jump % 33) === 4 && (jump - n) === 4) leapJ++;
        const gy = jy + 621;
        const leapG = Math.floor(gy / 4) - Math.floor((Math.floor(gy / 100) + 1) * 3 / 4) - 150;
        const march = 20 + leapJ - leapG;
        if (jump - n < 6) n = n - jump + Math.floor((jump + 4) / 33) * 33;
        let leap = (((n + 1) % 33) - 1) % 4;
        if (leap === -1) leap = 4;
        return leap === 0;
    };
    const monthDays = (jy, jm) => jm <= 6 ? 31 : jm <= 11 ? 30 : isLeap(jy) ? 30 : 29;
    const toGregorian = (jy, jm, jd) => {
        jy += 1595;
        let days = -355668 + 365 * jy + Math.floor(jy / 33) * 8 + Math.floor(((jy % 33) + 3) / 4) + jd + (jm < 7 ? (jm - 1) * 31 : (jm - 7) * 30 + 186);
        let gy = 400 * Math.floor(days / 146097);
        days %= 146097;
        if (days > 36524) {
            gy += 100 * Math.floor(--days / 36524);
            days %= 36524;
            if (days >= 365) days++;
        }
        gy += 4 * Math.floor(days / 1461);
        days %= 1461;
        if (days > 365) {
            gy += Math.floor((days - 1) / 365);
            days = (days - 1) % 365;
        }
        let gd = days + 1;
        const lengths = [0, 31, ((gy % 4 === 0 && gy % 100 !== 0) || gy % 400 === 0) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        let gm = 1;
        while (gm < 13 && gd > lengths[gm]) gd -= lengths[gm++];
        return new Date(gy, gm - 1, gd);
    };
    const todayParts = new Intl.DateTimeFormat('en-US-u-ca-persian', { year: 'numeric', month: 'numeric', day: 'numeric' }).formatToParts(new Date());
    const todayPart = (type) => Number(todayParts.find((part) => part.type === type)?.value);
    const today = { y: todayPart('year'), m: todayPart('month'), d: todayPart('day') };

    document.querySelectorAll('[data-jalali-picker]').forEach((root) => {
        const input = root.querySelector('[data-jalali-input]');
        const panel = root.querySelector('[data-jalali-panel]');
        const toggle = root.querySelector('[data-jalali-toggle]');
        const monthSelect = root.querySelector('[data-jalali-month]');
        const yearSelect = root.querySelector('[data-jalali-year]');
        const daysGrid = root.querySelector('[data-jalali-days]');
        let viewY = today.y, viewM = today.m, selY = today.y, selM = today.m, selD = today.d;

        monthSelect.innerHTML = months.map((name, i) => `<option value="${i + 1}">${name}</option>`).join('');
        yearSelect.innerHTML = Array.from({ length: 301 }, (_, i) => 1300 + i)
            .map((year) => `<option value="${year}">${toFa(year)}</option>`).join('');

        const dialog = root.closest('dialog');
        const originalPanelParent = panel.parentElement;
        const close = () => {
            panel.classList.add('hidden');
            panel.classList.remove('flex');
            toggle.setAttribute('aria-expanded', 'false');
            window.removeEventListener('resize', positionPanel);
            window.removeEventListener('scroll', positionPanel, true);
            dialog?.removeEventListener('scroll', positionPanel);
            if (dialog && panel.parentElement === dialog) originalPanelParent.append(panel);
            panel.style.left = '';
            panel.style.top = '';
            panel.style.right = '';
            panel.style.width = '';
            panel.style.maxHeight = '';
            panel.style.overflowY = '';
        };
        const positionPanel = () => {
            if (!dialog || panel.classList.contains('hidden')) return;

            const dialogRect = dialog.getBoundingClientRect();
            const anchorRect = input.getBoundingClientRect();
            const originX = dialogRect.left + dialog.clientLeft;
            const originY = dialogRect.top + dialog.clientTop;
            const availableWidth = Math.max(180, Math.min(288, dialog.clientWidth - 16));
            panel.style.width = `${availableWidth}px`;
            panel.style.maxHeight = `${Math.max(160, Math.min(window.innerHeight * 0.7, dialog.clientHeight - 16))}px`;
            panel.style.overflowY = 'auto';

            const panelHeight = panel.offsetHeight;
            const minLeft = 8;
            const maxLeft = Math.max(minLeft, dialog.clientWidth - availableWidth - 8);
            const leftFromAnchor = anchorRect.right - originX - availableWidth;
            const left = Math.max(minLeft, Math.min(leftFromAnchor, maxLeft));

            const below = anchorRect.bottom - originY + 6;
            const above = anchorRect.top - originY - panelHeight - 6;
            const maxTop = Math.max(8, dialog.clientHeight - panelHeight - 8);
            const top = below + panelHeight <= dialog.clientHeight - 8
                ? Math.max(8, Math.min(below, maxTop))
                : Math.max(8, Math.min(above, maxTop));

            panel.style.left = `${left}px`;
            panel.style.top = `${top}px`;
            panel.style.right = 'auto';
        };
        const choose = (y, m, d) => {
            selY = y; selM = m; selD = d;
            input.value = toFa(`${y}/${pad(m)}/${pad(d)}`);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            close();
        };
        const render = () => {
            monthSelect.value = String(viewM);
            yearSelect.value = String(viewY);
            const offset = (toGregorian(viewY, viewM, 1).getDay() + 1) % 7;
            let html = '<span></span>'.repeat(offset);
            for (let d = 1; d <= monthDays(viewY, viewM); d++) {
                const selected = viewY === selY && viewM === selM && d === selD;
                const isToday = viewY === today.y && viewM === today.m && d === today.d;
                const color = selected ? 'bg-emerald-600 text-white shadow-sm' : isToday ? 'border border-emerald-500 text-emerald-700 hover:bg-emerald-50' : 'text-dx-ink hover:bg-dx-surface-alt';
                html += `<button type="button" data-jalali-day="${d}" aria-label="${toFa(`${viewY}/${pad(viewM)}/${pad(d)}`)}" aria-pressed="${selected}" class="h-8 w-8 mx-auto rounded-lg flex items-center justify-center font-bold tabular-nums transition-colors ${color}">${toFa(d)}</button>`;
            }
            daysGrid.innerHTML = html;
        };
        const open = () => {
            const match = toLatin(input.value.trim()).match(/^(\d{4})[\/-](\d{1,2})[\/-](\d{1,2})$/);
            if (match) {
                selY = Number(match[1]); selM = Number(match[2]); selD = Number(match[3]);
                if (selY >= 1300 && selY <= 1600 && selM >= 1 && selM <= 12 && selD >= 1 && selD <= monthDays(selY, selM)) {
                    viewY = selY; viewM = selM;
                }
            }
            render();
            if (dialog && panel.parentElement !== dialog) dialog.append(panel);
            panel.classList.remove('hidden');
            panel.classList.add('flex');
            toggle.setAttribute('aria-expanded', 'true');
            positionPanel();
            if (dialog) {
                window.addEventListener('resize', positionPanel);
                window.addEventListener('scroll', positionPanel, true);
                dialog.addEventListener('scroll', positionPanel);
            }
        };

        input.addEventListener('focus', open);
        input.addEventListener('click', open);
        toggle.addEventListener('click', () => panel.classList.contains('hidden') ? open() : close());
        monthSelect.addEventListener('change', () => { viewM = Number(monthSelect.value); render(); });
        yearSelect.addEventListener('change', () => { viewY = Number(yearSelect.value); render(); });
        root.querySelector('[data-jalali-prev]').addEventListener('click', () => {
            if (viewY === 1300 && viewM === 1) return;
            if (--viewM < 1) { viewM = 12; viewY--; }
            render();
        });
        root.querySelector('[data-jalali-next]').addEventListener('click', () => {
            if (viewY === 1600 && viewM === 12) return;
            if (++viewM > 12) { viewM = 1; viewY++; }
            render();
        });
        root.querySelector('[data-jalali-today]').addEventListener('click', () => choose(today.y, today.m, today.d));
        root.querySelector('[data-jalali-close]').addEventListener('click', close);
        daysGrid.addEventListener('click', (event) => {
            const button = event.target.closest('[data-jalali-day]');
            if (button) choose(viewY, viewM, Number(button.dataset.jalaliDay));
        });
        document.addEventListener('click', (event) => {
            if (!root.contains(event.target) && !panel.contains(event.target)) close();
        });
        dialog?.addEventListener('close', close);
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
initTimePickers();
initIconUploader();
initFaqFiles();
initFilePickers();
initOtherSoftwareSourceToggle();
initUploadProgress();
initFormHelpers();
initJalaliDatePickers();
if (document.querySelector('[data-rich]')) import('./rich-editor').then(({ initRichEditors }) => initRichEditors());
initTagInputs();
initFilter();
initPromoPreview();
initToasts();
initTutorials();
initModulePicker();
initPasswordToggles();
initOtpBoxes();
initOtpResend();
initFaDigits();

if (document.querySelector('.dx-rich-content pre code')) import('./rich-highlight').then(({ highlightRichContent }) => highlightRichContent());
