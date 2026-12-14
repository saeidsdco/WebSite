<header class="sticky top-0 z-30 bg-dx-obsidian/95 backdrop-blur-sm border-b border-white/10">
    <div class="max-w-[1200px] mx-auto px-4 md:px-6 h-16 flex items-center justify-between gap-3 md:gap-6">
        <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0">
            <img src="{{ asset('images/bardia-logo.png') }}" alt="لوگوی بردیا سیستم" width="111" height="58" class="h-8 sm:h-10 w-auto object-contain">
            <div class="flex flex-col">
                <span class="font-headline text-base font-bold text-white leading-tight">بردیا سیستم</span>
                <span class="hidden sm:block text-[11px] text-slate-300">نرم‌افزارهای مالی و اداری</span>
            </div>
        </a>

        <nav aria-label="منوی اصلی" class="hidden md:flex items-center text-sm font-medium text-slate-200">
            @foreach (config('site.nav') as $item)
                @php($active = $item['route'] && request()->routeIs($item['route']))
                <a href="{{ $item['route'] ? route($item['route']) : '#' }}" @if ($active) aria-current="page" @endif class="px-3.5 py-1 whitespace-nowrap {{ $active ? 'text-dx-orange-bright font-bold' : 'hover:text-dx-orange-bright' }} {{ $loop->last ? '' : 'border-l border-white/15' }}">{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2.5 shrink-0">
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-2.5 sm:px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/15 border border-white/20 text-white text-sm font-semibold whitespace-nowrap">
                        <x-icon name="logout" class="text-[17px]" />
                        <span class="hidden sm:inline">خروج</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 px-2.5 sm:px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/15 border border-white/20 text-white text-sm font-semibold whitespace-nowrap">
                    <x-icon name="login" class="text-[17px]" />
                    <span class="hidden sm:inline">ورود به پنل</span>
                </a>
            @endauth
            <a href="@yield('contact_href', route('home').'#contact')" class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-dx-orange hover:bg-dx-orange-hover text-white text-sm font-semibold whitespace-nowrap shadow-sm">
                <span>نسخه آزمایشی رایگان</span>
            </a>
            <button type="button" id="mobile-menu-toggle" aria-expanded="false" aria-controls="mobile-nav-drawer" aria-label="باز کردن منو" class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg bg-white/10 hover:bg-white/15 border border-white/15 text-white">
                <x-icon name="menu" data-menu-icon="open" class="text-[20px]" />
                <x-icon name="close" data-menu-icon="close" class="hidden text-[20px]" />
            </button>
        </div>
    </div>

    <nav id="mobile-nav-drawer" aria-label="منوی موبایل" class="hidden md:hidden border-t border-white/10 bg-dx-obsidian px-6 py-4 flex-col gap-1 text-sm font-medium text-slate-200">
        @foreach (config('site.nav') as $item)
            <a href="{{ $item['route'] ? route($item['route']) : '#' }}" class="px-3 py-2.5 rounded-lg bg-white/10 text-dx-orange-bright font-bold">{{ $item['label'] }}</a>
        @endforeach
        <a href="@yield('contact_href', route('home').'#contact')" class="sm:hidden mt-2 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-lg bg-dx-orange hover:bg-dx-orange-hover text-white text-sm font-semibold shadow-sm">نسخه آزمایشی رایگان</a>
    </nav>
</header>
