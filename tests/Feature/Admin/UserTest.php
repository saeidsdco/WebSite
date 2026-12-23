<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** مدیریت کاربران: php artisan test --filter=UserTest */
class UserTest extends TestCase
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

    private function payload(array $extra = []): array
    {
        return array_merge([
            'name' => 'رضا کریمی', 'company_name' => 'صنایع غذایی پارس', 'mobile' => '۰۹۱۲۳۴۵۶۷۸۹',
            'email' => 'Reza@Company.ir', 'password' => 'Secret123', 'is_active' => '1',
        ], $extra);
    }

    public function test_guest_is_redirected_and_normal_user_is_forbidden(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));

        $user = $this->user();
        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.users.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_admin_adds_a_user_who_can_then_sign_in(): void
    {
        $admin = $this->user('admin', '09120000009');
        $this->actingAs($admin)->post(route('admin.users.store'), $this->payload())
            ->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

        $user = User::where('mobile', '09123456789')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertSame('reza@company.ir', $user->email);
        $this->assertNotNull($user->mobile_verified_at);
        $this->assertTrue(Hash::check('Secret123', $user->password));

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('رضا کریمی')->assertSee('صنایع غذایی پارس');
    }

    public function test_mobile_must_be_valid_and_unique_and_password_is_required_for_a_new_user(): void
    {
        $admin = $this->user('admin', '09120000009');
        $this->actingAs($admin)->post(route('admin.users.store'), $this->payload(['name' => '', 'mobile' => '0912', 'password' => '']))
            ->assertSessionHasErrors(['name', 'mobile', 'password']);
        $this->actingAs($admin)->post(route('admin.users.store'), $this->payload(['mobile' => '09120000009', 'password' => 'short']))
            ->assertSessionHasErrors(['mobile', 'password']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_admin_edits_role_and_status_and_empty_password_keeps_the_old_one(): void
    {
        $admin = $this->user('admin', '09120000009');
        $user = $this->user();

        $this->actingAs($admin)->put(route('admin.users.update', $user), $this->payload(['password' => '', 'is_admin' => '1', 'is_active' => null]))
            ->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('admin', $user->role);
        $this->assertFalse($user->is_active);
        $this->assertSame('رضا کریمی', $user->name);
        $this->assertTrue(Hash::check('Pass1234', $user->password));
    }

    public function test_admin_cannot_lock_out_or_delete_their_own_account(): void
    {
        $admin = $this->user('admin', '09120000009');

        $this->actingAs($admin)->put(route('admin.users.update', $admin), $this->payload(['mobile' => '09120000009', 'is_admin' => null]))
            ->assertSessionHasErrors('role');
        $this->actingAs($admin)->put(route('admin.users.update', $admin), $this->payload(['mobile' => '09120000009', 'is_admin' => '1', 'is_active' => null]))
            ->assertSessionHasErrors('role');
        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHasErrors('delete');

        $admin->refresh();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->is_active);
    }

    public function test_admin_deletes_another_user(): void
    {
        $admin = $this->user('admin', '09120000009');
        $user = $this->user();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $user))->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
