<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('site.title'))</title>
    <meta name="description" content="@yield('description', config('site.description'))">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-dx-surface-alt text-dx-ink font-body antialiased">
    <div class="min-h-screen flex flex-col">
        @include('partials.promo-banner')
        @include('partials.header')

        <main id="top" class="flex-1">
            @yield('content')
        </main>

        @include('partials.footer')
    </div>

    {{-- پیام کوتاه شناور (دانلود، کپی و ...)؛ با data-toast="متن" روی هر دکمه فعال می‌شود --}}
    <div id="site-toast" role="status" aria-live="polite" class="hidden fixed bottom-6 left-6 z-50 max-w-[calc(100%-3rem)] bg-dx-navy text-white px-4 py-3 rounded-xl border border-white/15 shadow-2xl flex items-center gap-2.5 text-xs font-semibold">
        <x-icon name="check_circle" class="text-emerald-400 text-[18px]" />
        <span data-toast-text></span>
    </div>
</body>
</html>
