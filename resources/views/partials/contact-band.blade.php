{{-- بخش تماس (نوار تیره) — در چند صفحه مشترک است. $cta: عنوان دکمه --}}
<section id="contact" class="bg-dx-obsidian text-white py-14 border-t border-white/10 scroll-mt-20">
    <div data-reveal class="max-w-[1200px] mx-auto px-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-8">
        <div class="flex flex-col gap-3.5">
            <h2 class="font-headline text-2xl font-extrabold text-white">شما را تا رسیدن به خواسته‌هایتان همراهی می کنیم</h2>
            <div class="flex flex-col gap-2.5 text-sm text-slate-300">
                <div class="flex items-start gap-2.5">
                    <x-icon name="location_on" class="text-dx-orange-bright text-[18px] mt-0.5 shrink-0" />
                    <span>{{ config('site.contact.address') }}</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <x-icon name="mail" class="text-dx-orange-bright text-[18px] shrink-0" />
                    <span class="font-mono text-slate-200" dir="ltr">{{ config('site.contact.email') }}</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <x-icon name="call" class="text-dx-orange-bright text-[18px] shrink-0" />
                    <span class="font-body text-slate-200 tabular-nums" dir="ltr">{{ config('site.contact.phones_text') }}</span>
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-4 shrink-0">
            <a href="tel:{{ config('site.contact.tel') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-dx-orange hover:bg-dx-orange-hover text-white text-sm font-bold shadow-lg">
                <x-icon name="call" class="text-[18px]" />
                <span>{{ $cta ?? 'تماس با ما' }}</span>
            </a>
        </div>
    </div>
</section>
