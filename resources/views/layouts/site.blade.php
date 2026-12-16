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

    @include('partials.toast')
</body>
</html>
