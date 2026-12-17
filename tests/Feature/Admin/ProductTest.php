<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** مدیریت محصولات: php artisan test --filter=ProductTest */
class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function user(string $role = 'user', string $mobile = '09120000001'): User
    {
        return User::forceCreate([
            'name' => 'کاربر', 'mobile' => $mobile, 'mobile_verified_at' => now(), 'password' => 'Pass1234', 'role' => $role,
        ]);
    }

    private function admin(): User
    {
        return $this->user('admin', '09120000009');
    }

    public function test_guest_is_redirected_and_normal_user_is_forbidden(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));

        $user = $this->user();
        $this->actingAs($user)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.products.store'), ['code' => '1001', 'name' => 'X'])->assertForbidden();
        $this->assertDatabaseCount('products', 0);
    }

    public function test_admin_sees_the_list_with_kpis(): void
    {
        Product::create(['code' => '1001', 'name' => 'سیگما پلاس', 'description' => 'مالی', 'is_public' => true]);
        Product::create(['code' => '2002', 'name' => 'باسکول', 'is_public' => false]);

        $this->actingAs($this->admin())->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('سیگما پلاس')
            ->assertSee('باسکول')
            ->assertSee('کلید: ۱۰۰۱', false)
            ->assertSee('۲ محصول')
            ->assertSee('۱ محصول');
    }

    public function test_product_is_created_with_the_manual_code_and_persian_digits_are_normalized(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.store'), ['code' => '۱۲۳۴', 'name' => 'انبارداری', 'description' => 'کاردکس', 'is_public' => '1'])
            ->assertRedirect(route('admin.products.index'))->assertSessionHas('status');
        $this->actingAs($admin)->post(route('admin.products.store'), ['code' => '5678', 'name' => 'خزانه'])->assertSessionHasNoErrors();

        $first = Product::where('name', 'انبارداری')->firstOrFail();
        $second = Product::where('name', 'خزانه')->firstOrFail();

        $this->assertSame('1234', $first->code);
        $this->assertSame('5678', $second->code);
        $this->assertTrue($first->is_public);
        $this->assertFalse($second->is_public); // تیک «عمومی» نخورده = خصوصی
    }

    public function test_code_is_required_numeric_and_unique(): void
    {
        Product::create(['code' => '1001', 'name' => 'سیگما پلاس']);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.store'), ['name' => 'الف'])->assertSessionHasErrors('code');
        $this->actingAs($admin)->post(route('admin.products.store'), ['code' => 'abc', 'name' => 'ب'])->assertSessionHasErrors('code');
        $this->actingAs($admin)->post(route('admin.products.store'), ['code' => '123456789', 'name' => 'ج'])->assertSessionHasErrors('code');
        $this->actingAs($admin)->post(route('admin.products.store'), ['code' => '۱۰۰۱', 'name' => 'د'])->assertSessionHasErrors('code');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_name_is_required_and_unique(): void
    {
        Product::create(['code' => '1001', 'name' => 'سیگما پلاس']);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.store'), ['code' => '2002', 'name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.products.store'), ['code' => '2002', 'name' => 'سیگما پلاس'])->assertSessionHasErrors('name');
    }

    public function test_update_allows_keeping_own_code_and_changing_it_to_a_free_one(): void
    {
        $product = Product::create(['code' => '1001', 'name' => 'سیگما پلاس', 'is_public' => true]);
        $other = Product::create(['code' => '2002', 'name' => 'باسکول']);
        $admin = $this->admin();

        // همان کلید و همان نام (متعلق به خودش) مجاز است
        $this->actingAs($admin)->put(route('admin.products.update', $product), ['code' => '1001', 'name' => 'سیگما پلاس', 'description' => 'جدید'])
            ->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertSame('جدید', $product->description);
        $this->assertFalse($product->is_public);

        // کلید محصول دیگر مجاز نیست
        $this->actingAs($admin)->put(route('admin.products.update', $product), ['code' => $other->code, 'name' => 'سیگما پلاس'])
            ->assertSessionHasErrors('code');
        $this->assertSame('1001', $product->fresh()->code);

        // کلید آزاد مجاز است
        $this->actingAs($admin)->put(route('admin.products.update', $product), ['code' => '3003', 'name' => 'سیگما پلاس'])
            ->assertSessionHasNoErrors();
        $this->assertSame('3003', $product->fresh()->code);
    }

    public function test_product_can_be_deleted(): void
    {
        $product = Product::create(['code' => '9009', 'name' => 'موقت']);

        $this->actingAs($this->admin())->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));

        $this->assertModelMissing($product);
    }

    public function test_product_icon_is_saved_defaults_and_is_validated(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.store'), ['code' => '1001', 'name' => 'باسکول', 'icon' => 'scale'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.products.store'), ['code' => '1002', 'name' => 'بدون آیکن'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.products.store'), ['code' => '1003', 'name' => 'آیکن نامعتبر', 'icon' => 'hacker'])->assertSessionHasErrors('icon');

        $this->assertSame('scale', Product::where('code', '1001')->value('icon'));
        $this->assertSame('inventory_2', Product::where('code', '1002')->value('icon'));
        $this->assertDatabaseMissing('products', ['code' => '1003']);

        $product = Product::where('code', '1001')->first();
        $this->actingAs($admin)->put(route('admin.products.update', $product), ['code' => '1001', 'name' => 'باسکول', 'icon' => 'factory'])->assertSessionHasNoErrors();
        $this->assertSame('factory', $product->fresh()->icon);
    }

    public function test_every_configured_product_icon_has_an_svg_file(): void
    {
        foreach (array_keys(config('panel.product_icons')) as $icon) {
            $this->assertFileExists(resource_path("svg/icons/{$icon}.svg"), "آیکن {$icon} فایل SVG ندارد");
        }
    }

    public function test_list_shows_the_icon_picker_and_each_products_icon(): void
    {
        Product::create(['code' => '1001', 'name' => 'باسکول', 'icon' => 'scale']);

        $this->actingAs($this->admin())->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('آیکن محصول')
            ->assertSee('data-field-icon="scale"', false)
            ->assertSee('name="icon" value="warehouse"', false);
    }

    public function test_dialog_has_no_automatic_key_text(): void
    {
        $this->actingAs($this->admin())->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee('به‌صورت خودکار صادر می‌شود')
            ->assertSee('کلید محصول');
    }

    public function test_settings_page_has_no_demo_notice(): void
    {
        config(['panel.demo' => true]);
        $user = $this->user();

        $this->actingAs($user)->get(route('panel.settings'))->assertOk()->assertDontSee('نمایش داده‌های نمونه');
        $this->actingAs($user)->get(route('panel'))->assertOk()->assertSee('نمایش داده‌های نمونه');
    }
}
