# CLAUDE.md — سایت بردیا سیستم / سیگما پلاس

راهنمای کار روی این پروژه برای Claude (چت، Claude Code و ...). زبان گفتگو با صاحب پروژه: **فارسی**.

## پروژه
وب‌سایت شرکت نرم‌افزاری **بردیا سیستم** و محصول **سیگما پلاس** (نرم‌افزار حسابداری/مالی/اداری، دسکتاپ — دلفی):
صفحات عمومی (معرفی، ماژول‌ها، آموزش، FAQ، تماس) + پنل کاربری (لایسنس، تیکت، آموزش، ابزار) + پنل مدیریت.
UI طراحی‌شده با Google Stitch است (پوشه `design/`)؛ بک‌اند را اینجا با لاراول می‌سازیم.

## Stack
- **Laravel 13**, PHP ≥ 8.3 (روی سیستم و هاست هر دو ۸.۳ یا بالاتر؛ هاست تا ۸.۵ دارد).
- **Tailwind CSS v4** + Vite (`@tailwindcss/vite`)، تم در `resources/css/app.css` داخل `@theme`.
- دیتابیس: **MySQL** (محلی: Laragon، دیتابیس `sigmaplus`). صف/کش/سشن فعلاً `database`.
- هاست **اشتراکی لینوکسی (cPanel)**: بدون Node و بدون دسترسی دائمی به SSH فرض کن.
  `npm run build` روی سیستم صاحب پروژه انجام می‌شود و پوشه `public/build` همراه پروژه آپلود می‌شود. Document root باید `public/` باشد.
- پروژه خارج از `www` لاراگون است: `D:\Mywork\Inwork_Program\WebSite` (با `php artisan serve` اجرا می‌شود).

## قواعد کار (مهم)
1. **قدم‌به‌قدم**: هر مرحله (یک صفحه یا یک قابلیت) جدا ساخته و بررسی می‌شود. به درخواست صاحب پروژه، تغییرات **مستقیم روی شاخه `main`** commit و push می‌شوند (شاخه جدا لازم نیست)؛ commitهای کوچک و با پیام روشن.
2. هرگز `.env`، رمز، توکن یا کلید را commit نکن. توکن‌ها را در فایل/حافظه ذخیره نکن.
3. قبل از تغییر، ساختار فعلی را بخوان؛ تصمیم‌های طراحی را از خود طراحی Stitch بگیر نه حدس.
4. توضیح‌ها و پیام‌ها برای کاربر فارسی؛ کد، نام فایل‌ها و کامیت‌ها انگلیسی.
5. چیزی که از طراحی نیامده (متن نمونه، مشتریان فرضی و ...) را بی‌سروصدا منتشر نکن؛ علامت بزن و بپرس.

## طراحی (design/)
- `design/stitch_bardiasys_website_redesign(1).zip` — خروجی Stitch. با `unzip` در `/tmp` باز کن، داخل ریپو باز نکن.
- پوشه‌ها `_1 … _N` هستند؛ **صفحه را با `<title>` شناسایی کن**. فایل `ai.md` داخل zip نقشه‌ی صفحه‌ها را دارد.
- هر صفحه سه نسخه دارد: روشن، تیره (دارک)، موبایل. صفحه اصلی: `concept_devexpress/code.html` (روشن)، `devexpress/code.html` (تیره).
- فایل `api.md` داخل zip: پیشنهاد معماری بک‌اند (جدول‌ها/APIها). جدول‌ها قابل استفاده‌اند؛ ASP.NET/JWT آن **اجرا نمی‌شود** (لاراول + سشن).
- توکن‌های طراحی: `dx-obsidian, dx-navy, dx-slate, dx-orange, dx-orange-hover, dx-orange-bright, dx-blue, dx-surface, dx-surface-alt, dx-ink, dx-muted, dx-border` (در `app.css`).
- RTL کامل (`dir="rtl" lang="fa"`)، فونت **وزیرمتن** و `IBM Plex Mono` (برای ایمیل/کد) به‌صورت فایل woff2 داخل `resources/fonts` و با `@font-face` در `app.css` — بدون CDN و بدون بسته npm.
- فرم‌ها: وضعیت‌های خطا/هشدار/موفق/اطلاع را از صفحه «وضعیت‌های هشدار و اعتبارسنجی باکس‌های ورود اطلاعات» بگیر.

## تبدیل HTML استیچ → Blade
- یک صفحه‌ی Blade ریسپانسیو به‌جای سه فایل (روشن/تیره/موبایل). نسخه موبایل Stitch برای مقایسه‌ی بصری است.
- **بدون CDN**: نه Tailwind CDN، نه Google Fonts، نه تصویر `lh3.googleusercontent.com`. تصویرها در `public/images` (webp).
- **آیکون‌ها**: کامپوننت `<x-icon name="call" class="text-[18px]" />` (SVG از `resources/svg/icons`, نام‌ها همان نام‌های Material Symbols).
  آیکون جدید: فایل `resources/svg/icons/<name>.svg` (viewBox `0 -960 960 960`، یک `<path d>`) از بسته‌ی `@material-symbols/svg-400` (outlined).
  نام‌های جایگزین (در بسته‌ی جدید تغییر کرده‌اند): `auto_awesome←wand_stars`, `local_offer←sell`, `smartphone←mobile`, `new_releases←release_alert`, `report_problem←warning`, `business←domain`, `expand_more←keyboard_arrow_down`, `expand_less←keyboard_arrow_up`.
- **Tailwind v3 → v4** (Stitch با v3 CDN خروجی داده): `bg-gradient-to-*`→`bg-linear-to-*`، `shadow-sm`→`shadow-xs`، `shadow`→`shadow-sm`، `backdrop-blur`→`backdrop-blur-sm`، `min-h-[1024px]`/`data-stitch-vh` حذف (→ `min-h-screen`).
- حالت‌های تعاملی با `aria-*` و ویژگی `hidden` + JS کوچک در `resources/js/app.js` (نه کلاس‌ها).
- پنجره‌های جزئیات با `<dialog>` استاندارد و `data-open-dialog` / `data-close-dialog` (JS در `app.js`)؛ فیلتر/جستجو با `data-*`. متن جستجو با `normalize()` (ی/ک عربی، نیم‌فاصله) یکسان می‌شود.
- منوی هدر از `config/site.php → nav` می‌آید؛ `route` را هر وقت صفحه ساخته شد پر کن (صفحه فعال خودکار `aria-current` و رنگ می‌گیرد). دکمه «نسخه آزمایشی رایگان» هدر، دکمه‌ی نسخه آزمایشی صفحه اصلی و «دریافت نسخه دمو» در پنجره‌ی ماژول‌ها به `/panel` می‌روند؛ مهمان با middleware `auth` به ورود هدایت می‌شود و بعد از ورود به همان‌جا برمی‌گردد (`intended`). دکمه «ورود به پنل» برای کاربر واردشده سبز (emerald، همان سبز منوی مدیریت پنل) است.
- فرم‌ها: `@tailwindcss/forms` فعال است (مثل Stitch).
- **پیامک OTP**: `App\Services\ParsGreenSms::sendOtp()` با متد **SendOtp** پارس‌گرین (`POST /Apiv2/Message/SendOtp`، بدنه `Mobile`, `SmsCode`, `AddName=true`)؛ فقط `PARSGREEN_API_KEY` در `.env` لازم است. متن پیامک را پارس‌گرین می‌سازد (نام تجاری باید در پنل ثبت و تایید شده باشد).
- **ارقام فارسی**: در رابط ارقام فارسی نمایش داده می‌شوند (`data-fa-digits` روی ورودی‌ها، `Fa::digits()` سمت سرور) و سرور قبل از اعتبارسنجی به لاتین یکسان می‌کند. **`font-mono` (IBM Plex Mono) ارقام فارسی ندارد** → فقط برای متن لاتین (ایمیل، نام فایل)؛ برای ارقام فارسی از فونت پیش‌فرض (وزیرمتن) استفاده کن.
- **تب‌های انیمیشنی**: `data-tabs data-tabs-animate` + `[data-tab-indicator]` (نشانگر لغزنده) + `[data-tab-panels]` (ارتفاع نرم)؛ پنل جدید از سمت تب انتخاب‌شده با `.dx-panel-in` وارد می‌شود و با `prefers-reduced-motion` خاموش است. تب‌های عمودی `aria-orientation="vertical"` بگیرند (پنل از بالا/پایین بر اساس ترتیب تب وارد می‌شود). **ارتفاع هدف = ارتفاع پنل + padding کادر `[data-tab-panels]`** (border-box؛ فراموش‌کردنش پایین فرم/دکمه را موقع انیمیشن می‌برد). کنترل‌های کلیک‌شدنی (`button`, `summary`, …) با قاعده‌ی سراسری CSS نشانگر دست دارند.
- **جابه‌جایی تب‌ها** «محو شدن ← ظاهر شدن» است (`dx-panel-out` سپس `dx-panel-in`، ارتفاع کادر هم‌زمان نرم عوض می‌شود)؛ هیچ لحظه‌ای هر دو پنل مخفی نیستند (جلوی «بلینک» را می‌گیرد). کادر پنل‌ها باید `relative` باشد.
- **آکاردئون**: `<details data-accordion data-accordion-group="faq">` + `<summary>` + `[data-accordion-content]`؛ باز/بسته با WAAPI، وضعیت ظاهری با `data-open` (کلاس‌های `data-open:` و `group-data-open:`). از `name` روی `<details>` استفاده نکن (بسته‌شدن آنی می‌شود).
- **ظاهر شدن یکی‌یکی**: `data-reveal` روی کارت‌ها (ابزار، آموزش)؛ `initReveal()` با IntersectionObserver و `--i` برای تأخیر؛ بعد از فیلتر دوباره پشت‌سرهم اجرا می‌شود. بدون JS یا با reduced-motion کارت‌ها عادی دیده می‌شوند. IntersectionObserver با `rootMargin` منفی (نه threshold بالا؛ بلوک‌های بلند هرگز به آن نمی‌رسند).
- **پنل (کاربر + مدیر یکی است)**: هر صفحه‌ی پنل فقط `@extends('layouts.panel')` می‌کند و `@section('panel_title')`، (اختیاری) `panel_subtitle` و `panel_actions` و `content` را پر می‌کند؛ منوی کناری، نوار بالا و فوتر **فقط** در layout هستند و نباید در صفحه‌ها تکرار شوند. منوها در `config/panel.php` (`menu` برای همه، `admin_menu` فقط برای Gate `admin`)؛ هر صفحه که ساخته شد `route` آیتمش را پر کن (آیتم بدون route پیام «به‌زودی» می‌دهد و فعال‌بودن/`aria-current` خودکار است). صفحه‌های مدیریت: route با middleware `['auth', 'can:admin']`؛ مجوزهای ریزتر هر صفحه بعداً به‌صورت Gate/Policy جدا. ساخت اولین مدیر (بدون تغییر دیتابیس): `php artisan tinker` ← `App\Models\User::where('mobile','09...')->update(['role'=>'admin']);`
- **فرم‌های پنل**: از کامپوننت `<x-panel-field name label :value type ltr mono digits readonly wide help>` استفاده کن (خطا از `$errors->first(name)`؛ `digits` یعنی نمایش فارسی و ذخیره‌ی لاتین با `Fa::latin()` در کنترلر). پیام موفقیت را با `->with('status', ...)` بفرست (layout نشان می‌دهد).
- **صفحه‌های مدیریت**: route در گروه `Route::middleware(['auth','can:admin'])->prefix('panel/admin')->name('admin.')` (کنترلر در `App\Http\Controllers\Admin`، ویو در `resources/views/admin/...`) و `route` آیتم منو را در `config/panel.php` پر کن. فرم افزودن/ویرایش/حذف در `<dialog>` با `data-form-dialog-open="id" data-action data-method data-editing-id data-field-<نام>` پر می‌شود (`initFormDialogs`)؛ بعد از خطای اعتبارسنجی پنجره با `data-auto-open` و `old()` دوباره باز می‌شود. جدول‌ها: `data-filter-*` برای جستجو/فیلتر و `[data-filter-count]` برای شمارنده‌ی زنده.
- **ترتیب ساخت (تصمیم مالک پروژه)**: اول «محصولات»، چون ابزار و آموزش بر اساس محصول تفکیک می‌شوند؛ بعد لایسنس/محصولات کاربر، سپس ابزار و آموزش (با `product_id`) و تیکت‌ها.
- **هشدار «نمایش داده‌های نمونه»** فقط در صفحه‌هایی می‌آید که `@section('panel_demo', true)` دارند (فعلاً داشبورد).
- **آیکن محصول (قانون سراسری)**: هر جا محصولی نشان داده می‌شود (فهرست‌ها، لایسنس‌ها، ابزار، آموزش، تیکت، داشبورد، سایت عمومی، …) باید آیکن آن را با `<x-product-icon :product="$product" size="w-10 h-10" />` نشان بدهی؛ از آیکن ثابت/جداگانه برای محصول استفاده نکن. محصول بدون آیکن (قدیمی) آیکن پیش‌فرض می‌گیرد و در ویرایش بارگذاری PNG اجباری است. فایل‌ها با `.gitignore` از ریپو بیرون‌اند (`/public/uploads`)؛ روی هاست باید پوشه‌ی `public/uploads` برای PHP قابل نوشتن باشد.
- **بارگذاری فایل**: فرم `enctype="multipart/form-data"`، اعتبارسنجی با `mimes` + `mimetypes` + `dimensions` + `max`، ذخیره با نام تصادفی (`Str::uuid()`)؛ در تست از `Storage::fake('uploads')` و تولید PNG بدون GD (نمونه در `ProductTest::pngBytes`) استفاده می‌شود.
- **داده‌ی نمونه‌ی پنل**: تا زمانی که جدول‌ها ساخته نشده، `PANEL_DEMO=true` (پیش‌فرض) داده‌ی `config/panel.php → demo_data` را نشان می‌دهد و یک هشدار «نمایش داده‌های نمونه» بالای صفحه می‌آید؛ قبل از انتشار `PANEL_DEMO=false`. با false حالت‌های «خالی» نمایش داده می‌شود.
- **دکمه «ورود به پنل»** در هدر همیشه می‌ماند (مهمان → `/login`، کاربر واردشده → `/panel`). خروج داخل پنل است. خروج داخل منوی کناری پنل است.
- **فیلتر/جستجوی مشترک** (ماژول‌ها، ابزار، آموزش، FAQ): سرصفحه `partials/page-hero` (پارامترهای `badge,title,text,dot,search,filters`) + نشانه‌های `data-filter-search / data-filter-btn(data-filter-value) / data-filter-item(data-filter-category,data-search) / data-filter-empty`؛ JS مشترک `initFilter()`. `data-filter-category` می‌تواند چند مقدار با فاصله باشد (آیتم چندتگی).
- **تگ (گروه‌بندی قابل‌تعریف، چندتایی)**: جدول‌های `tags` (`scope`, `name`؛ هر بخش فهرست تگ جدا دارد) و `taggables` (چندریختی). مدل تگ‌پذیر: `use App\Models\Concerns\HasTags;` + ثبت نام کوتاه مدل در `Relation::morphMap` (`AppServiceProvider`؛ همان نام، `scope` تگ‌های آن بخش است). کنترلر: اعتبارسنجی `tags` / `tags.*` و `$model->syncTags($names)` (نام تازه = تگ جدید؛ تگ بی‌استفاده خودکار حذف می‌شود). فرم: `<x-tag-input name="tags" :suggestions="..." />` + JS `initTagInputs()`؛ دکمه‌ی بازکننده‌ی پنجره فهرست را در `data-tags` (JSON) می‌دهد. برای ابزارها/آموزش‌ها دسته‌بندی ثابت جدید نساز؛ از همین استفاده کن.
- **پیام شناور (toast)** در layout: هر دکمه با `data-toast="متن"` پیام نشان می‌دهد؛ `data-copy="متن"` کپی می‌کند. دکمه‌های دانلود بدون `url` فایل واقعی ندارند و پیام «هنوز بارگذاری نشده» می‌دهند — **هرگز پیام دروغ «در حال دریافت…» نگذار**.
- داده‌ی هر صفحه‌ی عمومی در `config/site.php` با همان شکل رکوردهای آینده است (`snake_case`: `show_public`, `btn_label`, …). منتقل‌کردن به دیتابیس فقط عوض‌کردن منبع داده در `PageController` است.
- محتوای متغیر (بنر تخفیف، مشتریان، سایر نرم‌افزارها، آموزش، FAQ، ابزارها) **نباید `localStorage` باشد** (در طراحی برای شبیه‌سازی بوده)؛ از دیتابیس + پنل مدیریت می‌آید.
  فعلاً در `config/site.php` با همان ساختار رکوردهای آینده.

## نقشه‌ی صفحه‌ها و وضعیت
| صفحه | وضعیت |
|---|---|
| صفحه اصلی (روشن) | ✅ مرحله ۱ — `resources/views/home.blade.php` |
| صفحه اصلی تیره (دارک) | ⏳ منتظر تصمیم روش تم (متغیرهای CSS + کلاس `dark`) |
| ماژول‌های سیگما پلاس (روشن) | ✅ `resources/views/modules.blade.php` (جستجو/فیلتر + dialog جزئیات؛ داده در `config/site.php` → `catalog_modules`) |
| تضمین و نحوه خرید (`/purchase`) | ✅ `purchase.blade.php` (انتخاب ماژول با `aria-pressed`) |
| ابزار و پیش‌نیازها (`/tools`) | ✅ داده از **دیتابیس** (`Tool::with('tags')`، فقط `show_public`)؛ دکمه‌های فیلتر = تگ‌های ابزارها |
| آموزش‌ها (`/training`) | ✅ داده از **دیتابیس** (`Tutorial::with('product')`، فقط `show_public`، جدیدترین اول)؛ نمایش درون‌صفحه‌ای |
| سوالات متداول (`/faq`) | ✅ داده از **دیتابیس** (`Faq::with(['files','tags'])`، جدیدترین اول)؛ دکمه‌های فیلتر = تگ‌های سوالات؛ آکاردئون با `<details data-accordion>` و `data-reveal` |
| تماس با ما (`/contact`) | ✅ اطلاعات از `config('site.contact.*')`؛ دکمه کپی |
| ورود (رمز / کد پیامکی)، ثبت‌نام دومرحله‌ای، تایید کد ۵ رقمی | ✅ `AuthController`, `views/auth/*`, `layouts/auth` (کاربر جدید فقط بعد از تایید کد ساخته می‌شود) |
| بازیابی رمز عبور (`/forgot-password` ← کد پیامکی ← `/reset-password`) | ✅ `AuthController::requestReset/showReset/resetPassword`؛ هدف OTP با `purpose=reset`؛ پس از تایید کد فقط مجوز ۱۵ دقیقه‌ای در session (`password_reset`) و ورود خودکار پس از تعیین رمز؛ تست: `tests/Feature/PasswordResetTest.php` |
| پنل (یکی برای کاربر و مدیر): قالب مشترک + داشبورد (`/panel`) | ✅ `layouts/panel.blade.php`، `partials/panel/{sidebar,header}`، `panel/dashboard.blade.php`؛ داده‌ی داشبورد فعلاً نمونه (`PANEL_DEMO`) |
| تنظیمات حساب (`/panel/settings`): مشخصات + تغییر رمز | ✅ `SettingsController`, `panel/settings.blade.php`؛ migration فیلدهای `national_id, city, address` روی users؛ تست: `tests/Feature/SettingsTest.php` (موبایل قابل ویرایش نیست؛ تصویر پروفایل پیاده نشده) |
| پنل کاربر: تیکت‌ها (+ثبت و پیوست)، ابزار مورد نیاز، آموزش‌ها | ✅ `Panel\{Ticket,Tool,Tutorial}Controller`, `views/panel/{tickets,tools,tutorials}/*`, middleware `EnsureHasActiveProduct` (برای کاربر بدون محصول فعال این ۳ منو پنهان و دسترسی ۴۰۳ است؛ اگر کاربر فقط ۱ محصول فعال دارد انتخاب نرم‌افزار در ثبت تیکت مخفی و خودکار است؛ پیوست تا ۱۰ مگابایت با هر پسوندی روی دیسک خصوصی `local`). تست: `tests/Feature/Panel/UserPanelTest.php` |
| مدیریت ← محصولات (`/panel/admin/products`) | ✅ `Admin\ProductController`, `admin/products/index.blade.php`, مدل `Product` (کلید محصول `code` را مدیر دستی وارد می‌کند: فقط عدد ≤۸ رقم، یکتا؛ ارقام فارسی به لاتین یکسان می‌شود؛ عمومی/خصوصی)؛ **آیکن محصول = فایل PNG اجباری** (۶۴..۱۰۲۴ پیکسل، ≤۵۱۲KB، نام تصادفی در `public/uploads/products` روی دیسک `uploads`؛ ستون `icon_path`)؛ تست: `tests/Feature/Admin/ProductTest.php`. «مشتریان فعال» و «نرم‌افزارهای فعال» تا ساخت جدول لایسنس‌ها صفر است |
| مدیریت ← معرفی سوالات متداول (`/panel/admin/faqs`) | ✅ `Admin\FaqController`, `admin/faqs/index.blade.php`, مدل‌های `Faq` و `FaqFile` (جدول‌های `faqs`, `faq_files`). گروه‌بندی با **تگ** (`HasTags`، scope `faq`؛ هر سوال ۱ تا ۱۰ تگ). پیوست‌ها چندتایی: **فایل بارگذاری‌شده** (نام تصادفی در `public/uploads/faq`، فقط پسوندهای `FaqFile::EXTENSIONS`، بدون سقف حجم در برنامه — فقط حد آپلود PHP هاست؛ هر سوال ≤۱۰ فایل) یا **لینک مستقیم** (http/https). ردیف‌های فرم با `files[n][id\|title\|size\|url\|upload]` و JS `initFaqFiles()` (ردیف از `<template>`، فایل با `DataTransfer`). هرگز پسوند اجرایی سرور (php و …) به فهرست مجاز اضافه نشود. نمونه‌های Stitch اختیاری: `php artisan db:seed --class=FaqSeeder`؛ تست: `tests/Feature/Admin/FaqTest.php` |
| مدیریت ← معرفی ابزار (`/panel/admin/tools`) | ✅ `Admin\ToolController`, `admin/tools/index.blade.php`, مدل `Tool` (جدول `tools`؛ ابزارهای نمونه‌ی `config/site.php` با migration منتقل شده‌اند). دسته‌بندی با **تگ** (scope `tool`). منبع دانلود: فایل بارگذاری‌شده (`uploads/tools`، پسوندهای `Tool::EXTENSIONS`) یا لینک مستقیم؛ ابزار بدون فایل در سایت پیام «هنوز بارگذاری نشده» می‌دهد. `show_public` / `show_portal` از جدول با یک کلیک عوض می‌شود (`tools.toggle`). صفحه‌ی «ابزار مورد نیاز» پنل کاربر هنوز ساخته نشده. تست: `tests/Feature/Admin/ToolTest.php` |
| مدیریت ← کاربران (`/panel/admin/users`) | ✅ `Admin\UserController`, `admin/users/index.blade.php`: افزودن/ویرایش/حذف، نوع کاربر (`role`: admin/user) و وضعیت (`is_active`) با کلید دوحالته. کاربر ساخته‌شده توسط مدیر تاییدشده است (`mobile_verified_at`)؛ رمز در ویرایش اختیاری است. مدیر نمی‌تواند خودش را حذف/غیرفعال/غیرمدیر کند. ستون «محصولات» تا ساخت جدول لایسنس‌ها صفر است. تست: `tests/Feature/Admin/UserTest.php` |
| مدیریت ← پاسخگویی به تیکت‌ها (`/panel/admin/tickets`) | ✅ `Admin\TicketController`, `admin/tickets/index.blade.php`, مدل‌های `Ticket` (وضعیت: waiting/review/answered/closed؛ اولویت: normal/urgent؛ شماره‌ی نمایشی «سال شمسی-شناسه») و `TicketMessage` (`is_staff` = پاسخ کارشناس). تیکت بازشده با `?ticket=id`؛ پاسخ آماده با `data-template`، تغییر وضعیت با `data-auto-submit` (`initFormHelpers`). **ثبت تیکت از پنل کاربر هنوز ساخته نشده** (صف تا آن زمان خالی است). تست: `tests/Feature/Admin/TicketTest.php` |
| مدیریت ← مدیریت آموزش‌ها (`/panel/admin/tutorials`) | ✅ `Admin\TutorialController`, `admin/tutorials/index.blade.php`, مدل `Tutorial` (جدول `tutorials`؛ آموزش‌های نمونه‌ی `config/site.php` با migration منتقل شده‌اند؛ `product_id` اختیاری = همه نرم‌افزارها). نوع: ویدیو (لینک آپارات یا فایل ZIP در `uploads/tutorials`) یا مقاله‌ی متنی؛ متن با `<x-rich-editor optional>` و `RichText`. صفحه‌ی عمومی `/training` از دیتابیس (فقط `show_public`). تست: `tests/Feature/Admin/TutorialTest.php` |
| مدیریت ← تبلیغات و تخفیفات (`/panel/admin/promo`) | ✅ `Admin\PromoController` (نوار بالای منو) + `Admin\ClientController` (مشتریان صفحه اصلی)، `admin/promo/index.blade.php`. مدل `PromoSetting` (جدول تک‌ردیف `promo_settings`؛ بدون ردیف = پیش‌فرض `config/site.php → promo`؛ همیشه با `PromoSetting::current()` بخوان) و `Client` (جدول `clients`؛ لوگو PNG/JPG/WEBP روی دیسک `uploads`، SVG پذیرفته نمی‌شود). `partials/promo-banner.blade.php` با `preview => true` همان پیش‌نمایش زنده است (`initPromoPreview` در `app.js`). کد تخفیف در طرح نیست. |
| مدیریت ← انتشار نسخه‌ها (`/panel/admin/releases`) | ✅ `Admin\ReleaseController`: لیست محصولات ← فایل‌های نصبی (`ReleaseFile`: نسخه `major.minor`، گروه ۰=عمومی تا ۲۰؛ فهرست مشترک `ReleaseFile::GROUPS`) ← آپدیت‌های هر فایل (`ReleaseUpdate`: ضروری/اختیاری). ویوها `admin/releases/index` و `admin/releases/items` (یک قالب برای هر دو لیست با `$mode`). فایل‌های ZIP روی دیسک **خصوصی** `local` (`storage/app/private/releases`) و فقط از route دانلود. با حذف فایل نصبی/محصول، آپدیت‌ها و فایل‌ها هم پاک می‌شوند. |
| مدیریت ← گزارشات و آمار (`/panel/admin/reports`) | ✅ `Admin\ReportController`, `admin/reports/index.blade.php`. بازدیدها: middleware `CountSiteVisit` روی صفحه‌های عمومی (جدول `site_visits`، یک ردیف در روز، بدون ربات‌ها). دو جدول و «دمو فعال» از `UserProduct` (جدول `user_products`: `is_demo`, `is_active`, `support_expires_at`) می‌آیند؛ **صفحه‌ی «محصولات کاربر» (`_20`) که این ردیف‌ها را می‌سازد هنوز ساخته نشده** ⏳. |
| مدیریت ← کاربران ← محصولات کاربر و نشست‌ها (`/panel/admin/users/{user}/products`) | ✅ `Admin\UserProductController`, `admin/user-products/index.blade.php`: تخصیص محصول به کاربر (`UserProduct`: گروه از `ReleaseFile::GROUPS`، تاریخ پایان پشتیبانی شمسی با `Fa::fromJalali()`، `install_limit`، فعال/غیرفعال با ثبت `deactivated_at`، عملیاتی/دمو، `config`)؛ هر محصول برای هر کاربر فقط یک‌بار. `Admin\ProductSessionController`, `admin/user-sessions/index.blade.php`: نشست‌های هر محصول (`ProductSession`، جدول `product_sessions`) با فعال/غیرفعال و حذف؛ ثبت نشست توسط نرم‌افزار (API) هنوز پیاده نشده. حذف کاربر یا محصولِ کاربر با cascade دیتابیس همه‌ی زیرمجموعه را حذف می‌کند. نام مسیرها زیر `admin.users.*`. تست: `tests/Feature/Admin/UserProductTest.php` |

## موارد باز (باید با صاحب پروژه روشن شود)
- مشتریان، ابزارها، آموزش‌ها و سوالات متداول در `config/site.php` **نمونه‌ی Stitch** هستند (لینک آپارات/فایل‌ها فرضی یا خالی)؛ قبل از انتشار از پنل مدیریت با محتوای واقعی جایگزین شود.
- «سایر نرم‌افزارها»: دو ردیف جانگهدار طراحی («نرم‌افزار شماره ۴/۵») عمداً حذف شده‌اند.
- لوگوی بردیا فقط ۱۱۱×۵۸ پیکسل است (روی نمایشگر Retina مات می‌شود) — نسخه بزرگ‌تر/SVG لازم است.
- صفحه‌ی «داشبورد مدیریت» جدا در طراحی نیست (منوی مدیریت داخل سایدبار پنل کاربر).
- پیامک OTP: پارس‌گرین (SendOtp)؛ ساختار پاسخ SendOtp در مستندات نیامده — اگر `R_Success/R_Code` برگشت کنترل می‌شود وگرنه فقط کد HTTP.
- ارتباط نرم‌افزار دسکتاپ (دلفی) با سایت (لایسنس/نشست‌ها/آپدیت) → API جدا در مراحل بعد.

## دستورهای پرکاربرد
```
composer install
npm install
npm run dev        # توسعه (Vite)
npm run build      # ساخت برای آپلود روی هاست
php artisan serve
php artisan migrate
```
