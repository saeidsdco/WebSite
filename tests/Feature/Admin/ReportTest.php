<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** گزارشات و آمار: php artisan test --filter=ReportTest */
class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function user(string $name, string $mobile, string $role = 'user', ?string $company = null): User
    {
        return User::forceCreate([
            'name' => $name, 'company_name' => $company, 'mobile' => $mobile, 'mobile_verified_at' => now(), 'password' => 'Pass1234', 'role' => $role,
        ]);
    }

    public function test_guest_is_redirected_and_normal_user_is_forbidden(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
        $this->actingAs($this->user('کاربر', '09120000001'))->get(route('admin.reports.index'))->assertForbidden();
    }

    public function test_public_page_views_are_counted_but_panel_pages_and_bots_are_not(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('faq'))->assertOk();
        $this->get(route('home'), ['User-Agent' => 'Googlebot/2.1'])->assertOk();

        $admin = $this->user('مدیر', '09120000009', 'admin');
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk();

        $this->assertSame(2, (int) DB::table('site_visits')->sum('views'));
        $this->assertSame(1, DB::table('site_visits')->count());
    }

    public function test_report_counts_and_lists_come_from_real_records(): void
    {
        $admin = $this->user('مدیر', '09120000009', 'admin');
        $expiredUser = $this->user('حمیدرضا کریمی', '09123456781');
        $okUser = $this->user('مریم رضایی', '09165543210');
        $offUser = $this->user('بهرام کاظمی', '09132874590', 'user', 'پخش سراسری زاگرس');
        $product = Product::create(['code' => '101', 'name' => 'سیگما پلاس', 'is_public' => true]);
        $other = Product::create(['code' => '102', 'name' => 'سامانه مودیان', 'is_public' => true]);

        // فعال با پشتیبانی تمام‌شده (دیروز) → جدول اول
        UserProduct::create(['user_id' => $expiredUser->id, 'product_id' => $product->id, 'support_expires_at' => today()->subDay()]);
        // فعال با پشتیبانی معتبر (امروز) و دمو → در هیچ جدولی نیست
        UserProduct::create(['user_id' => $okUser->id, 'product_id' => $other->id, 'support_expires_at' => today(), 'is_demo' => true]);
        // غیرفعال (حتی با پشتیبانی تمام‌شده) → فقط جدول دوم
        UserProduct::create(['user_id' => $offUser->id, 'product_id' => $other->id, 'is_active' => false, 'support_expires_at' => today()->subMonth(), 'is_demo' => true]);

        Ticket::create(['user_id' => $okUser->id, 'subject' => 'سوال', 'status' => 'waiting']);
        Ticket::create(['user_id' => $okUser->id, 'subject' => 'سوال دیگر', 'status' => 'answered']);
        DB::table('site_visits')->insert(['day' => today()->subDay()->toDateString(), 'views' => 1234]);

        $response = $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk();

        $this->assertSame(1234, $response->viewData('visits'));
        $this->assertSame(1, $response->viewData('demos'));
        $this->assertSame(1, $response->viewData('waitingTickets'));
        $this->assertSame(4, $response->viewData('users'));
        $this->assertSame([$expiredUser->id], $response->viewData('expired')->pluck('user_id')->all());
        $this->assertSame([$offUser->id], $response->viewData('deactivated')->pluck('user_id')->all());
        $response->assertSee('۱٬۲۳۴')->assertSee('حمیدرضا کریمی')->assertSee('۰۹۱۲۳۴۵۶۷۸۱')->assertSee('پخش سراسری زاگرس')->assertDontSee('مریم رضایی');

        // ستون «محصولات» لیست کاربران از همین جدول می‌آید
        $this->actingAs($admin)->get(route('admin.users.index'))->assertSee('۱ محصول');
    }
}
