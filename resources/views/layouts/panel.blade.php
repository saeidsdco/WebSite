<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'پنل کاربری — بردیا سیستم | سیگما پلاس')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-dx-surface-alt text-dx-ink font-body antialiased">
    {{--
        قالب مشترک همه‌ی صفحه‌های پنل (کاربر + مدیر): منوی کناری، نوار بالا و فوتر فقط اینجا هستند.
        هر صفحه‌ی پنل فقط این بخش‌ها را پر می‌کند:
          @section('panel_title', 'عنوان')        @section('panel_subtitle', 'زیرعنوان')   (اختیاری)
          @section('panel_actions') ... @endsection   دکمه‌های اضافه‌ی نوار بالا              (اختیاری)
          @section('panel_demo', true)                 فقط صفحه‌هایی که داده‌ی نمونه نشان می‌دهند (هشدار «نمایش داده‌های نمونه»)
          @section('content') ... @endsection         محتوای صفحه
    --}}
    @include('partials.panel.sidebar')

    <div class="min-h-screen flex flex-col lg:mr-64">
        @include('partials.panel.header')

        <main class="flex-1 p-6 lg:p-8 flex flex-col gap-6 max-w-[1200px] w-full mx-auto">
            @if (session('status'))
                <x-form-alert type="success">{{ session('status') }}</x-form-alert>
            @endif

            @if (config('panel.demo'))
                @hasSection('panel_demo')
                    <x-form-alert type="info" title="نمایش داده‌های نمونه">اطلاعات این پنل فعلاً نمونه است و پس از ساخت بخش‌های دیتابیس، واقعی می‌شود.</x-form-alert>
                @endif
            @endif

            @yield('content')
        </main>

        @include('partials.footer')
    </div>

    @include('partials.toast')
</body>
</html>
