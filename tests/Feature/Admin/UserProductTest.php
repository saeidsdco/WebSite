<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ProductSession;
use App\Models\User;
use App\Models\UserProduct;
use App\Support\Fa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** محصولات کاربر و نشست‌های محصول: php artisan test --filter=UserProductTest */
class UserProductTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->product = Product::create(['code' => '101', 'name' => 'سیگما پلاس', 'is_public' => true]);
    }

    private function user(string $name = 'علی محمدی', string $mobile = '09124821930', string $role = 'user'): User
    {
        return User::forceCreate(['name' => $name, 'mobile' => $mobile, 'mobile_verified_at' => now(), 'password' => 'Pass1234', 'role' => $role]);
    }

    private function admin(): User
    {
        return $this->user('مدیر', '09120000009', 'admin');
    }

    private function payload(array $extra = []): array
    {
        return array_merge(['product_id' => $this->product->id, 'group_no' => '0', 'install_limit' => '۳', 'support_expires_at' => '۱۴۰۵/۱۰/۱۱', 'is_active' => '1'], $extra);
    }

    private function installSession(UserProduct $item, string $key, bool $active = true): ProductSession
    {
        return $item->sessions()->create(['api_key' => $key, 'system_id' => 'SYS-'.$key, 'is_active' => $active, 'computer_name' => 'PC-'.$key]);
    }

    public function test_jalali_dates_convert_to_gregorian_and_invalid_ones_are_rejected(): void
    {
        $this->assertSame('2027-01-01', Fa::fromJalali('۱۴۰۵/۱۰/۱۱')->toDateString());
        $this->assertSame('2026-03-21', Fa::fromJalali('1405-1-1')->toDateString());
        $this->assertSame('2025-03-20', Fa::fromJalali('1403/12/30')->toDateString()); // ۱۴۰۳ کبیسه است
        $this->assertNull(Fa::fromJalali('1404/12/30')); // ۱۴۰۴ کبیسه نیست
        $this->assertNull(Fa::fromJalali('1405/13/01'));
        $this->assertNull(Fa::fromJalali('2027-01-01'));
        $this->assertSame('۱۴۰۵/۱۰/۱۱', Fa::jalali(Fa::fromJalali('1405/10/11')));
    }

    public function test_guest_is_redirected_and_normal_user_is_forbidden(): void
    {
        $user = $this->user();
        $item = UserProduct::create(['user_id' => $user->id, 'product_id' => $this->product->id]);
        $session = $this->installSession($item, 'k1');

        $this->get(route('admin.users.products', $user))->assertRedirect(route('login'));
        $this->actingAs($user);
        $this->get(route('admin.users.products', $user))->assertForbidden();
        $this->post(route('admin.users.products.store', $user), $this->payload())->assertForbidden();
        $this->get(route('admin.users.sessions', $item))->assertForbidden();
        $this->patch(route('admin.users.sessions.toggle', $session))->assertForbidden();
        $this->delete(route('admin.users.products.destroy', $item))->assertForbidden();
        $this->assertTrue($session->fresh()->is_active);
    }

    public function test_admin_assigns_a_product_with_group_jalali_expiry_and_install_limit(): void
    {
        $user = $this->user();
        $store = route('admin.users.products.store', $user);

        $this->actingAs($this->admin())->post($store, $this->payload(['group_no' => '20', 'is_demo' => '1', 'config' => ' mode=full ']))
            ->assertRedirect(route('admin.users.products', $user));

        $item = $user->userProducts()->sole();
        $this->assertSame([20, 3, '2027-01-01', true, true, 'mode=full', null], [
            $item->group_no, $item->install_limit, $item->support_expires_at->toDateString(), $item->is_active, $item->is_demo, $item->config, $item->deactivated_at,
        ]);

        $this->get(route('admin.users.products', $user))->assertOk()->assertSee('سیگما پلاس')->assertSee('گروه ۲۰')->assertSee('۱۴۰۵/۱۰/۱۱')->assertSee('۳ سیستم');
        $this->get(route('admin.users.index'))->assertSee(route('admin.users.products', $user));
    }

    public function test_invalid_group_date_limit_and_duplicate_product_are_rejected(): void
    {
        $user = $this->user();
        $store = route('admin.users.products.store', $user);
        $this->actingAs($this->admin());

        $this->post($store, $this->payload(['group_no' => '21']))->assertSessionHasErrors('group_no');
        $this->post($store, $this->payload(['support_expires_at' => '1405/13/40']))->assertSessionHasErrors('support_expires_at');
        $this->post($store, $this->payload(['install_limit' => '0']))->assertSessionHasErrors('install_limit');
        $this->post($store, $this->payload(['product_id' => 999]))->assertSessionHasErrors('product_id');
        $this->assertSame(0, UserProduct::count());

        $this->post($store, $this->payload(['support_expires_at' => '']))->assertSessionHasNoErrors();
        $this->post($store, $this->payload())->assertSessionHasErrors('product_id');
        $this->assertSame(1, UserProduct::count());

        // همان محصول برای کاربر دیگر مجاز است؛ ویرایشِ خودِ ردیف هم خطای تکراری نمی‌دهد
        $this->post(route('admin.users.products.store', $this->user('سارا', '09121111111')), $this->payload())->assertSessionHasNoErrors();
        $this->put(route('admin.users.products.update', $user->userProducts()->sole()), $this->payload(['group_no' => '5']))->assertSessionHasNoErrors();
        $this->assertSame(5, $user->userProducts()->sole()->group_no);
    }

    public function test_deactivating_records_the_time_and_reactivating_clears_it(): void
    {
        $user = $this->user();
        $item = UserProduct::create(['user_id' => $user->id, 'product_id' => $this->product->id]);
        $update = route('admin.users.products.update', $item);
        $this->actingAs($this->admin());

        $this->put($update, $this->payload(['is_active' => '0']))->assertRedirect(route('admin.users.products', $user));
        $this->assertFalse($item->fresh()->is_active);
        $this->assertNotNull($item->fresh()->deactivated_at);
        $this->get(route('admin.reports.index'))->assertSee(route('admin.users.products', $user));

        $this->put($update, $this->payload())->assertSessionHasNoErrors();
        $this->assertTrue($item->fresh()->is_active);
        $this->assertNull($item->fresh()->deactivated_at);
    }

    public function test_sessions_page_lists_toggles_and_deletes_sessions(): void
    {
        $user = $this->user();
        $item = UserProduct::create(['user_id' => $user->id, 'product_id' => $this->product->id, 'install_limit' => 5]);
        $on = $this->installSession($item, 'key-one');
        $off = $this->installSession($item, 'key-two', false);
        $this->actingAs($this->admin());

        $this->get(route('admin.users.sessions', $item))->assertOk()->assertSee('key-one')->assertSee('PC-key-two')->assertSee('۱ نشست فعال از ۵ نصب مجاز');
        $this->get(route('admin.users.products', $user))->assertSee('۱ فعال از ۲');

        $this->patch(route('admin.users.sessions.toggle', $on))->assertRedirect(route('admin.users.sessions', $item));
        $this->assertFalse($on->fresh()->is_active);
        $this->patch(route('admin.users.sessions.toggle', $on));
        $this->assertTrue($on->fresh()->is_active);

        $this->delete(route('admin.users.sessions.destroy', $off))->assertRedirect(route('admin.users.sessions', $item));
        $this->assertSame([$on->id], ProductSession::pluck('id')->all());
    }

    public function test_deleting_a_user_product_or_a_user_removes_everything_below_it(): void
    {
        $user = $this->user();
        $keep = $this->user('سارا', '09121111111');
        $other = Product::create(['code' => '102', 'name' => 'سامانه مودیان', 'is_public' => true]);
        $first = UserProduct::create(['user_id' => $user->id, 'product_id' => $this->product->id]);
        $second = UserProduct::create(['user_id' => $user->id, 'product_id' => $other->id]);
        $kept = UserProduct::create(['user_id' => $keep->id, 'product_id' => $this->product->id]);
        $this->installSession($first, 'a');
        $this->installSession($second, 'b');
        $this->installSession($kept, 'c');
        $this->actingAs($this->admin());

        $this->delete(route('admin.users.products.destroy', $first))->assertRedirect(route('admin.users.products', $user));
        $this->assertSame(['b', 'c'], ProductSession::orderBy('api_key')->pluck('api_key')->all());

        $this->delete(route('admin.users.destroy', $user))->assertRedirect(route('admin.users.index'));
        $this->assertSame([$kept->id], UserProduct::pluck('id')->all());
        $this->assertSame(['c'], ProductSession::pluck('api_key')->all());
    }
}
