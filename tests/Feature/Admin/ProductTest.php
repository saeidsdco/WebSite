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
        $this->actingAs($user)->post(route('admin.products.store'), ['name' => 'X'])->assertForbidden();
        $this->assertDatabaseCount('products', 0);
    }

    public function test_admin_sees_the_list_with_kpis(): void
    {
        Product::create(['name' => 'سیگما پلاس', 'description' => 'مالی', 'is_public' => true]);
        Product::create(['name' => 'باسکول', 'is_public' => false]);

        $this->actingAs($this->admin())->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('سیگما پلاس')
            ->assertSee('باسکول')
            ->assertSee('۲ محصول')
            ->assertSee('۱ محصول');
    }

    public function test_product_is_created_with_an_automatic_unique_code(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.store'), ['name' => 'انبارداری', 'description' => 'کاردکس', 'is_public' => '1'])
            ->assertRedirect(route('admin.products.index'))->assertSessionHas('status');
        $this->actingAs($admin)->post(route('admin.products.store'), ['name' => 'خزانه'])->assertSessionHasNoErrors();

        $first = Product::where('name', 'انبارداری')->firstOrFail();
        $second = Product::where('name', 'خزانه')->firstOrFail();

        $this->assertMatchesRegularExpression('/^\d{4,6}$/', $first->code);
        $this->assertNotSame($first->code, $second->code);
        $this->assertTrue($first->is_public);
        $this->assertFalse($second->is_public); // تیک «عمومی» نخورده = خصوصی
    }

    public function test_name_is_required_and_unique(): void
    {
        Product::create(['name' => 'سیگما پلاس']);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.store'), ['name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.products.store'), ['name' => 'سیگما پلاس'])->assertSessionHasErrors('name');
    }

    public function test_update_keeps_the_code_and_allows_the_same_name(): void
    {
        $product = Product::create(['name' => 'سیگما پلاس', 'is_public' => true]);
        $code = $product->code;

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), ['name' => 'سیگما پلاس', 'description' => 'جدید'])
            ->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame($code, $product->code);
        $this->assertSame('جدید', $product->description);
        $this->assertFalse($product->is_public);
    }

    public function test_product_can_be_deleted(): void
    {
        $product = Product::create(['name' => 'موقت']);

        $this->actingAs($this->admin())->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));

        $this->assertModelMissing($product);
    }

    public function test_settings_page_has_no_demo_notice(): void
    {
        config(['panel.demo' => true]);
        $user = $this->user();

        $this->actingAs($user)->get(route('panel.settings'))->assertOk()->assertDontSee('نمایش داده‌های نمونه');
        $this->actingAs($user)->get(route('panel'))->assertOk()->assertSee('نمایش داده‌های نمونه');
    }
}
