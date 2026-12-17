<?php

/*
|--------------------------------------------------------------------------
| پنل کاربری / مدیریت (یک پنل؛ مدیر بخش «مدیریت» اضافه در منو می‌بیند)
|--------------------------------------------------------------------------
| route = نام route صفحه (null = هنوز ساخته نشده؛ با کلیک پیام «به‌زودی» می‌آید).
| هر صفحه که ساخته شد، نام route آن را اینجا بگذار.
| دسترسی بخش مدیریت: Gate «admin» (کاربری که role او admin است).
|
| demo = نمایش داده‌های نمونه‌ی طراحی در داشبورد تا زمانی که جدول‌های واقعی ساخته نشده‌اند.
| قبل از انتشار در .env بگذار: PANEL_DEMO=false
*/

return [

    'demo' => (bool) env('PANEL_DEMO', true),

    'menu' => [
        ['label' => 'داشبورد', 'icon' => 'dashboard', 'route' => 'panel'],
        ['label' => 'تیکت‌های پشتیبانی', 'icon' => 'support_agent', 'route' => null, 'demo_badge' => '۲'],
        ['label' => 'ابزار مورد نیاز', 'icon' => 'handyman', 'route' => null],
        ['label' => 'آموزش‌ها', 'icon' => 'school', 'route' => null],
        ['label' => 'تنظیمات حساب', 'icon' => 'settings', 'route' => 'panel.settings'],
    ],

    // فقط برای کاربر مجاز به Gate «admin»
    'admin_menu' => [
        ['label' => 'محصولات', 'icon' => 'inventory_2', 'route' => 'admin.products.index'],
        ['label' => 'کاربران', 'icon' => 'group', 'route' => null],
        ['label' => 'پاسخگویی به تیکت‌ها', 'icon' => 'quickreply', 'route' => null],
        ['label' => 'مدیریت آموزش‌ها', 'icon' => 'video_library', 'route' => null],
        ['label' => 'معرفی ابزار', 'icon' => 'build', 'route' => null],
        ['label' => 'معرفی سوالات متداول', 'icon' => 'quiz', 'route' => null],
        ['label' => 'تبلیغات و تخفیفات', 'icon' => 'campaign', 'route' => null],
        ['label' => 'گزارشات و آمار', 'icon' => 'bar_chart', 'route' => null],
        ['label' => 'انتشار نسخه‌ها', 'icon' => 'new_releases', 'route' => null],
    ],

    // آیکن‌های قابل انتخاب برای محصول (نام آیکن => برچسب). فایل SVG هر کدام باید در resources/svg/icons باشد.
    'product_icons' => [
        'inventory_2' => 'محصول عمومی',
        'calculate' => 'حسابداری',
        'account_balance' => 'بانک و مالی',
        'point_of_sale' => 'فروش',
        'shopping_cart' => 'خرید',
        'storefront' => 'فروشگاه',
        'local_shipping' => 'توزیع و پخش',
        'warehouse' => 'انبار',
        'factory' => 'تولید و صنعت',
        'scale' => 'باسکول و توزین',
        'engineering' => 'پیمانکاری و پروژه',
        'payments' => 'خزانه‌داری',
        'receipt_long' => 'فاکتور و مودیان',
        'request_quote' => 'پیش‌فاکتور',
        'savings' => 'سرمایه و پس‌انداز',
        'credit_card' => 'کارتخوان و پرداخت',
        'analytics' => 'تحلیل داده',
        'bar_chart' => 'گزارشات',
        'monitoring' => 'پایش و نظارت',
        'menu_book' => 'دفاتر و مستندات',
        'description' => 'اسناد',
        'print' => 'چاپ',
        'barcode_scanner' => 'بارکد',
        'qr_code_2' => 'کد QR',
        'group' => 'منابع انسانی',
        'badge' => 'پرسنلی و حقوق',
        'apartment' => 'ساختمان و املاک',
        'hub' => 'یکپارچه‌سازی',
        'cloud' => 'ابری',
        'database' => 'پایگاه داده',
        'desktop_windows' => 'نرم‌افزار دسکتاپ',
        'smartphone' => 'موبایل',
        'support_agent' => 'پشتیبانی',
        'build' => 'ابزار',
        'verified_user' => 'امنیت و لایسنس',
        'school' => 'آموزش',
    ],

    // ---- داده‌ی نمونه‌ی داشبورد (شکل رکوردهای آینده) ----
    'demo_data' => [
        'products' => [
            [
                'id' => 'sigma', 'name' => 'سیگما پلاس', 'desc' => 'حسابداری و بازرگانی جامع · نسخه ۸.۴.۰',
                'logo' => 'images/sigma-plus-emblem.webp', 'icon' => null, 'tone' => 'orange',
                'days' => '۱۴۲', 'expiry' => 'انقضا: ۱۴۰۶/۰۱/۲۵', 'current' => '۸.۴.۰', 'last_login' => 'آخرین ورود: ۱۰:۲۴ · ۱۴۰۵/۰۹/۱۷',
                'latest' => '۸.۴.۲', 'release_date' => 'انتشار: ۱۴۰۵/۰۹/۱۲', 'tickets' => '۲', 'tickets_detail' => '۱ پاسخ کارشناس، ۱ در حال بررسی',
            ],
            [
                'id' => 'pakhsh', 'name' => 'پخش مویرگی بردیا', 'desc' => 'مدیریت توزیع و ویزیتوری · نسخه ۵.۲.۱',
                'logo' => null, 'icon' => 'local_shipping', 'tone' => 'blue',
                'days' => '۲۱۰', 'expiry' => 'انقضا: ۱۴۰۶/۰۴/۰۵', 'current' => '۵.۲.۱', 'last_login' => 'آخرین ورود: ۰۹:۱۰ · ۱۴۰۵/۰۹/۱۶',
                'latest' => '۵.۲.۴', 'release_date' => 'انتشار: ۱۴۰۵/۰۹/۰۸', 'tickets' => '۱', 'tickets_detail' => '۱ تیکت در حال بررسی',
            ],
            [
                'id' => 'moadian', 'name' => 'ارسال مودیان بردیا', 'desc' => 'سامانه صورتحساب الکترونیکی · نسخه ۳.۱.۴',
                'logo' => null, 'icon' => 'receipt_long', 'tone' => 'emerald',
                'days' => '۹۵', 'expiry' => 'انقضا: ۱۴۰۵/۱۲/۱۰', 'current' => '۳.۱.۴', 'last_login' => 'آخرین ورود: ۱۴:۳۵ · ۱۴۰۵/۰۹/۱۷',
                'latest' => '۳.۱.۴', 'release_date' => 'انتشار: ۱۴۰۵/۰۸/۲۸', 'tickets' => '۰', 'tickets_detail' => 'بدون تیکت باز',
            ],
        ],

        'modules' => [
            ['icon' => 'account_balance', 'name' => 'حسابداری', 'on' => true],
            ['icon' => 'inventory_2', 'name' => 'انبارداری', 'on' => true],
            ['icon' => 'shopping_cart', 'name' => 'خرید', 'on' => true],
            ['icon' => 'point_of_sale', 'name' => 'فروش', 'on' => true],
            ['icon' => 'payments', 'name' => 'خزانه‌داری', 'on' => false],
            ['icon' => 'receipt_long', 'name' => 'سامانه مودیان', 'on' => true],
        ],
        'company_limit' => '۵ شرکت',

        // status: answered | review | closed
        'tickets' => [
            ['no' => '۱۴۰۵-۸۸۲', 'subject' => 'ارسال صورتحساب اصلاحی در سامانه مودیان', 'department' => 'پشتیبانی مودیان', 'updated' => 'امروز، ۱۰:۴۵', 'status' => 'answered'],
            ['no' => '۱۴۰۵-۸۷۴', 'subject' => 'تنظیمات چاپگر لیبل‌زن بارکد انبار', 'department' => 'پشتیبانی فنی', 'updated' => '۲ روز پیش', 'status' => 'review'],
            ['no' => '۱۴۰۵-۸۴۱', 'subject' => 'انتقال اطلاعات سال مالی ۱۴۰۴ به ۱۴۰۵', 'department' => 'حسابداری', 'updated' => '۱۴۰۵/۰۸/۲۴', 'status' => 'closed'],
        ],
    ],
];
