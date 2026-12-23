<?php

namespace Tests\Feature;

use App\Http\Controllers\PanelController;
use App\Models\Product;
use App\Models\ProductSession;
use App\Models\ReleaseFile;
use App\Models\ReleaseUpdate;
use App\Models\User;
use App\Models\UserProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PanelDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $mobile = '09120000101'): User
    {
        return User::create([
            'name' => 'کاربر تست',
            'mobile' => $mobile,
            'password' => 'Secret1234',
            'mobile_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    private function makeProduct(string $code, string $name): Product
    {
        return Product::create([
            'code' => $code,
            'name' => $name,
            'description' => 'توضیح '.$name,
            'is_public' => true,
        ]);
    }

    public function test_empty_user_sees_demo_prompt_and_can_activate_sigma_2687(): void
    {
        $user = $this->makeUser();
        $sigma = $this->makeProduct('2687', 'سیگما پلاس');

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertSee('شما هنوز هیچ محصولی ندارید')
            ->assertSee('فعالسازی نسخه آزمایشی');

        $this->actingAs($user)->post('/panel/demo')
            ->assertRedirect(route('panel'));

        $up = UserProduct::where('user_id', $user->id)->where('product_id', $sigma->id)->first();
        $this->assertNotNull($up);
        $this->assertSame(0, $up->group_no);
        $this->assertSame(1, $up->install_limit);
        $this->assertTrue($up->is_demo);
        $this->assertTrue($up->is_active);
        $this->assertNull($up->support_expires_at);
        $this->assertSame(PanelController::DEMO_CONFIG, $up->config);

        // حالت تک‌محصولی: انتخابگر محصول نمایش داده نمی‌شود و ماژول‌های ۲۶۸۷ مطابق config روشن/خاموش‌اند
        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertDontSee('data-product-switcher', false)
            ->assertSee('ماژول‌های فعال نرم‌افزار شما')
            ->assertSee('۱ شرکت');
    }

    public function test_inactive_product_is_shown_as_inactive_without_demo_button(): void
    {
        $user = $this->makeUser('09120000102');
        $sigma = $this->makeProduct('2687', 'سیگما پلاس');

        UserProduct::create([
            'user_id' => $user->id,
            'product_id' => $sigma->id,
            'group_no' => 0, 'description' => 'نسخه عمومی',
            'install_limit' => 1,
            'is_demo' => false,
            'is_active' => false,
            'config' => 'ACC:ON;COM=2',
        ]);

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertDontSee('شما هنوز هیچ محصولی ندارید')
            ->assertDontSee('فعالسازی نسخه آزمایشی')
            ->assertSee('غیرفعال');

        $this->actingAs($user)->post('/panel/demo')
            ->assertRedirect(route('panel'))
            ->assertSessionHasErrors('demo');
    }

    public function test_modules_only_show_for_2687_and_parse_config_keys(): void
    {
        $user = $this->makeUser('09120000103');
        $other = $this->makeProduct('5001', 'نرم‌افزار دیگر');

        UserProduct::create([
            'user_id' => $user->id,
            'product_id' => $other->id,
            'group_no' => 0, 'description' => 'نسخه عمومی',
            'install_limit' => 1,
            'is_demo' => false,
            'is_active' => true,
            'config' => 'ACC:ON;TAX:ON;COM=4',
        ]);

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertDontSee('ماژول‌های فعال نرم‌افزار شما');

        // بررسی پارسر config روی ۲۶۸۷ (شامل حرکت اضافه در ابتدای ACC)
        $sigma = $this->makeProduct('2687', 'سیگما پلاس');
        $up = UserProduct::create([
            'user_id' => $user->id,
            'product_id' => $sigma->id,
            'group_no' => 0, 'description' => 'نسخه عمومی',
            'install_limit' => 1,
            'is_demo' => false,
            'is_active' => true,
            'config' => 'َACC:ON;STO:OFF;TRE:ON;CUS:ON;SUP:OFF;TAX:ON;COM=5',
        ]);

        $cfg = $up->parsedConfig();
        $this->assertSame('ON', $cfg['ACC']);
        $this->assertSame('OFF', $cfg['STO']);
        $this->assertSame('ON', $cfg['TAX']);
        $this->assertSame('5', $cfg['COM']);
    }

    public function test_current_and_latest_versions_respect_sessions_and_user_group_and_installer_download(): void
    {
        Storage::fake(ReleaseFile::DISK);

        $user = $this->makeUser('09120000104');
        $sigma = $this->makeProduct('2687', 'سیگما پلاس');

        $up = UserProduct::create([
            'user_id' => $user->id,
            'product_id' => $sigma->id,
            'group_no' => 8,
            'install_limit' => 2,
            'is_demo' => false,
            'is_active' => true,
            'support_expires_at' => now()->addDays(20),
            'config' => 'ACC:ON;COM=3',
        ]);

        ProductSession::create([
            'user_product_id' => $up->id, 'api_key' => 'k1', 'system_id' => 's1',
            'is_active' => true, 'version' => '3.2', 'last_login_at' => now()->subDays(2),
        ]);
        ProductSession::create([
            'user_product_id' => $up->id, 'api_key' => 'k2', 'system_id' => 's2',
            'is_active' => true, 'version' => '3.10', 'last_login_at' => now()->subDay(),
        ]);

        // فایل گروه عمومی با نسخه بالاتر که نباید برای کاربر گروه ۸ انتخاب شود
        ReleaseFile::create([
            'product_id' => $sigma->id, 'version' => '9.9', 'group_no' => 0, 'description' => 'نسخه عمومی',
            'file_path' => 'releases/g0.zip', 'file_name' => 'g0.zip', 'file_size' => 100,
        ]);

        // فایل گروه ۸ + آپدیت جدیدتر آن
        Storage::disk(ReleaseFile::DISK)->put('releases/g8.zip', 'zip-bytes');
        $rf8 = ReleaseFile::create([
            'product_id' => $sigma->id, 'version' => '4.1', 'group_no' => 8, 'description' => 'نسخه گروه ۸',
            'file_path' => 'releases/g8.zip', 'file_name' => 'sigma-g8.zip', 'file_size' => 9,
        ]);
        ReleaseUpdate::create([
            'release_file_id' => $rf8->id, 'version' => '4.5', 'is_required' => false, 'description' => 'آپدیت گروه ۸',
            'file_path' => 'releases/g8-upd.zip', 'file_name' => 'upd.zip', 'file_size' => 5,
        ]);

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertSee('۳.۱۰')
            ->assertSee('۴.۵')
            ->assertDontSee('۹.۹')
            ->assertSee(route('panel.installer', $up), false);

        $this->actingAs($user)->get(route('panel.installer', $up))
            ->assertOk()
            ->assertDownload('sigma-g8.zip');

        // کاربر دیگر اجازه دانلود ندارد
        $otherUser = $this->makeUser('09120000105');
        $this->actingAs($otherUser)->get(route('panel.installer', $up))
            ->assertForbidden();
    }
}
