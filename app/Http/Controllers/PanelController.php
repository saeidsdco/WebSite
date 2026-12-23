<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ReleaseFile;
use App\Models\Ticket;
use App\Models\UserProduct;
use App\Support\Fa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PanelController extends Controller
{
    /** کلید ثابت محصول سیگما پلاس (نسخه آزمایشی و کارت‌های ماژول‌های فعال) */
    public const SIGMA_PLUS_CODE = '2687';

    /** پیکربندی پیش‌فرض نسخه آزمایشی سیگما پلاس */
    public const DEMO_CONFIG = 'ACC:ON;STO:ON;TRE:ON;CUS:ON;SUP:ON;DEMO=ON;COM=1';

    /** فهرست ماژول‌های محصول ۲۶۸۷ به ترتیب نمایش در داشبورد */
    private const SIGMA_MODULES = [
        ['key' => 'ACC', 'icon' => 'account_balance', 'name' => 'حسابداری'],
        ['key' => 'STO', 'icon' => 'inventory_2', 'name' => 'انبارداری'],
        ['key' => 'SUP', 'icon' => 'shopping_cart', 'name' => 'خرید'],
        ['key' => 'CUS', 'icon' => 'point_of_sale', 'name' => 'فروش'],
        ['key' => 'TRE', 'icon' => 'payments', 'name' => 'خزانه‌داری'],
        ['key' => 'TAX', 'icon' => 'receipt_long', 'name' => 'سامانه مودیان'],
    ];

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $userProducts = $user->userProducts()
            ->with(['product', 'sessions'])
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get()
            ->filter(fn (UserProduct $up) => $up->product !== null)
            ->values();

        if ($userProducts->isEmpty()) {
            return view('panel.dashboard', [
                'products' => [],
                'tickets' => [],
                'canAccessTickets' => $user->canAccessCustomerSections(),
            ]);
        }

        $productIds = $userProducts->pluck('product_id')->unique()->all();

        $releasesByKey = ReleaseFile::query()
            ->whereIn('product_id', $productIds)
            ->with('updates')
            ->get()
            ->groupBy(fn (ReleaseFile $rf) => $rf->product_id.':'.$rf->group_no);

        $ticketsByProduct = Ticket::query()
            ->where('user_id', $user->id)
            ->whereIn('product_id', $productIds)
            ->get(['id', 'product_id', 'status'])
            ->groupBy('product_id');

        $products = $userProducts->map(function (UserProduct $up) use ($releasesByKey, $ticketsByProduct) {
            return $this->formatProduct($up, $releasesByKey, $ticketsByProduct);
        })->all();

        $recentTickets = Ticket::query()
            ->where('user_id', $user->id)
            ->with('product')
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Ticket $t) => [
                'id' => $t->id,
                'no' => $t->number,
                'subject' => $t->subject,
                'product' => $t->product?->name ?? 'عمومی',
                'updated' => Fa::jalali($t->last_message_at ?? $t->created_at),
                'status' => $t->status,
                'status_label' => $t->status_label,
            ])
            ->all();

        return view('panel.dashboard', [
            'products' => $products,
            'tickets' => $recentTickets,
            'canAccessTickets' => $user->canAccessCustomerSections(),
        ]);
    }

    /** فعال‌سازی نسخه آزمایشی محصول ۲۶۸۷ برای کاربری که هیچ محصولی در user_products ندارد */
    public function activateDemo(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->userProducts()->exists()) {
            return redirect()->route('panel')->withErrors(['demo' => 'نسخه آزمایشی فقط برای کاربرانی فعال می‌شود که هنوز محصولی ندارند.']);
        }

        $product = Product::query()->where('code', self::SIGMA_PLUS_CODE)->first();
        if (! $product) {
            return redirect()->route('panel')->withErrors(['demo' => 'محصول سیگما پلاس (کلید ۲۶۸۷) در سیستم تعریف نشده است؛ لطفاً با پشتیبانی تماس بگیرید.']);
        }

        UserProduct::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'group_no' => 0,
            'install_limit' => 1,
            'is_demo' => true,
            'is_active' => true,
            'support_expires_at' => null,
            'config' => self::DEMO_CONFIG,
        ]);

        return redirect()->route('panel')->with('status', 'نسخه آزمایشی سیگما پلاس با موفقیت برای شما فعال شد.');
    }

    /** دانلود آخرین فایل نصبی هم‌گروه با محصول کاربر از دیسک خصوصی */
    public function downloadInstaller(Request $request, UserProduct $userProduct): StreamedResponse
    {
        abort_unless($userProduct->user_id === $request->user()->id, 403);
        abort_unless($userProduct->is_active, 403, 'این محصول غیرفعال است.');

        $latest = ReleaseFile::query()
            ->where('product_id', $userProduct->product_id)
            ->where('group_no', $userProduct->group_no)
            ->get()
            ->sort(fn (ReleaseFile $a, ReleaseFile $b) => ReleaseFile::compareVersions($a->version, $b->version))
            ->first();

        abort_unless($latest && Storage::disk(ReleaseFile::DISK)->exists($latest->file_path), 404, 'فایل نصبی برای گروه این محصول یافت نشد.');

        return Storage::disk(ReleaseFile::DISK)->download($latest->file_path, $latest->file_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return array<string, mixed> */
    private function formatProduct(UserProduct $up, Collection $releasesByKey, Collection $ticketsByProduct): array
    {
        $product = $up->product;
        $isSigma = (string) $product->code === self::SIGMA_PLUS_CODE;

        // ۱. وضعیت پشتیبانی
        if (! $up->is_active) {
            $support = ['badge' => 'غیرفعال', 'tone' => 'muted', 'days' => '—', 'unit' => '', 'expiry' => 'این محصول غیرفعال شده است'];
        } elseif ($up->support_expires_at === null) {
            $support = $up->is_demo
                ? ['badge' => 'آزمایشی', 'tone' => 'orange', 'days' => 'آزمایشی', 'unit' => '', 'expiry' => 'نسخه آزمایشی فعال است']
                : ['badge' => 'فعال', 'tone' => 'emerald', 'days' => 'نامحدود', 'unit' => '', 'expiry' => 'بدون تاریخ انقضا'];
        } elseif ($up->supportExpired()) {
            $support = ['badge' => 'منقضی‌شده', 'tone' => 'red', 'days' => '۰', 'unit' => 'روز باقیمانده', 'expiry' => 'پایان یافته در '.Fa::jalali($up->support_expires_at)];
        } else {
            $daysLeft = (int) today()->diffInDays($up->support_expires_at);
            $support = ['badge' => 'فعال', 'tone' => 'emerald', 'days' => Fa::digits((string) $daysLeft), 'unit' => 'روز باقیمانده', 'expiry' => 'تا '.Fa::jalali($up->support_expires_at)];
        }

        // ۲. نسخه فعلی از بزرگ‌ترین نسخه جدول نشست‌های همین محصول کاربر
        $sessions = $up->sessions;
        $topSession = $sessions
            ->filter(fn ($s) => is_string($s->version) && trim($s->version) !== '')
            ->sort(fn ($a, $b) => ReleaseFile::compareVersions($a->version, $b->version))
            ->first();
        $latestLogin = $sessions->pluck('last_login_at')->filter()->sortDesc()->first();
        $currentVersion = $topSession ? Fa::digits($topSession->version) : '—';
        $lastLoginLabel = $latestLogin ? 'آخرین ورود: '.Fa::jalali($latestLogin) : 'هنوز نشستی ثبت نشده است';

        // ۳. آخرین نسخه منتشرشده (فایل نصبی یا آپدیت‌های آن، محدود به گروه محصول کاربر)
        /** @var Collection<int, ReleaseFile> $groupFiles */
        $groupFiles = $releasesByKey->get($up->product_id.':'.$up->group_no, collect());
        $latestInstaller = $groupFiles
            ->sort(fn (ReleaseFile $a, ReleaseFile $b) => ReleaseFile::compareVersions($a->version, $b->version))
            ->first();

        $candidates = collect();
        foreach ($groupFiles as $rf) {
            $candidates->push(['version' => $rf->version, 'date' => $rf->created_at]);
            foreach ($rf->updates as $upd) {
                $candidates->push(['version' => $upd->version, 'date' => $upd->created_at]);
            }
        }
        $topRelease = $candidates
            ->sort(fn (array $a, array $b) => ReleaseFile::compareVersions($a['version'], $b['version']) ?: (($b['date']?->timestamp ?? 0) <=> ($a['date']?->timestamp ?? 0)))
            ->first();

        $latestVersion = $topRelease ? Fa::digits($topRelease['version']) : '—';
        $releaseDateLabel = $topRelease && $topRelease['date'] ? 'منتشرشده در '.Fa::jalali($topRelease['date']) : 'هنوز نسخه‌ای منتشر نشده است';

        // ۴. آمار تیکت‌های این محصول
        $pTickets = $ticketsByProduct->get($up->product_id, collect());
        $openCount = $pTickets->where('status', '!=', 'closed')->count();
        $answeredCount = $pTickets->where('status', 'answered')->count();
        $waitingCount = $pTickets->whereIn('status', ['waiting', 'review'])->count();
        $ticketsDetail = $openCount > 0
            ? Fa::digits((string) $answeredCount).' پاسخ‌داده‌شده، '.Fa::digits((string) $waitingCount).' در انتظار بررسی'
            : 'بدون تیکت در جریان';

        // ۵. ماژول‌های فعال (فقط برای محصول ۲۶۸۷)
        $modules = [];
        $companyLimit = null;
        if ($isSigma) {
            $cfg = $up->parsedConfig();
            foreach (self::SIGMA_MODULES as $m) {
                $modules[] = [
                    'key' => $m['key'],
                    'icon' => $m['icon'],
                    'name' => $m['name'],
                    'on' => ($cfg[$m['key']] ?? '') === 'ON',
                ];
            }
            if (isset($cfg['COM']) && $cfg['COM'] !== '') {
                $companyLimit = Fa::digits($cfg['COM']).' شرکت';
            }
        }

        return [
            'id' => $up->id,
            'code' => $product->code,
            'name' => $product->name,
            'desc' => $product->description ?: $up->group_label,
            'product' => $product,
            'is_active' => $up->is_active,
            'is_demo' => $up->is_demo,
            'is_sigma' => $isSigma,
            'group_label' => $up->group_label,
            'support_badge' => $support['badge'],
            'support_tone' => $support['tone'],
            'days' => $support['days'],
            'days_unit' => $support['unit'],
            'expiry' => $support['expiry'],
            'current' => $currentVersion,
            'last_login' => $lastLoginLabel,
            'latest' => $latestVersion,
            'release_date' => $releaseDateLabel,
            'tickets' => Fa::digits((string) $openCount),
            'tickets_detail' => $ticketsDetail,
            'installer_url' => ($up->is_active && $latestInstaller) ? route('panel.installer', $up) : '',
            'modules' => $modules,
            'company_limit' => $companyLimit,
        ];
    }
}
