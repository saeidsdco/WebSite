<?php

namespace Tests\Feature\Admin;

use App\Models\Client;
use App\Models\PromoSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** تبلیغات و تخفیفات: php artisan test --filter=PromoTest */
class PromoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake(Client::DISK);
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

    private function payload(array $extra = []): array
    {
        return array_merge([
            'enabled' => '1', 'before_text' => 'جشنواره زمستانه با', 'badge_text' => '۳۵٪', 'after_text' => 'تخفیف ویژه',
            'ribbon_color' => 'emerald', 'phones_text' => '۰۶۱-۱۲۳۴۵۶۷۸',
        ], $extra);
    }

    public function test_guest_is_redirected_and_normal_user_is_forbidden(): void
    {
        $this->get(route('admin.promo.index'))->assertRedirect(route('login'));

        $user = $this->user();
        $this->actingAs($user)->get(route('admin.promo.index'))->assertForbidden();
        $this->actingAs($user)->put(route('admin.promo.update'), $this->payload())->assertForbidden();
        $this->actingAs($user)->post(route('admin.clients.store'), ['name' => 'شرکت', 'icon' => 'apartment'])->assertForbidden();
        $this->assertDatabaseCount('promo_settings', 0);
        $this->assertDatabaseCount('clients', 0);
    }

    public function test_site_shows_the_default_bar_until_admin_saves_new_texts(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(config('site.promo.before_text'));

        $this->actingAs($this->admin())->put(route('admin.promo.update'), $this->payload())
            ->assertRedirect(route('admin.promo.index'))->assertSessionHasNoErrors();

        $this->assertSame(1, PromoSetting::count());
        $this->get(route('home'))->assertOk()
            ->assertSee('جشنواره زمستانه با')->assertSee('۳۵٪')->assertSee('تخفیف ویژه')->assertSee('۰۶۱-۱۲۳۴۵۶۷۸')->assertSee('#059669')
            ->assertDontSee(config('site.promo.before_text'));
    }

    public function test_hidden_bar_is_not_shown_on_the_site_and_reset_brings_the_default_back(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.promo.update'), $this->payload(['enabled' => null]))->assertSessionHasNoErrors();
        $this->get(route('home'))->assertOk()->assertDontSee('جشنواره زمستانه با');

        $this->actingAs($admin)->delete(route('admin.promo.reset'))->assertRedirect(route('admin.promo.index'));
        $this->assertDatabaseCount('promo_settings', 0);
        $this->get(route('home'))->assertSee(config('site.promo.before_text'));
    }

    public function test_visible_bar_needs_a_text_and_a_valid_ribbon_colour(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put(route('admin.promo.update'), $this->payload(['before_text' => ' ', 'badge_text' => '', 'after_text' => '']))
            ->assertSessionHasErrors('before_text');
        $this->actingAs($admin)->put(route('admin.promo.update'), $this->payload(['ribbon_color' => 'purple']))
            ->assertSessionHasErrors('ribbon_color');
        $this->assertDatabaseCount('promo_settings', 0);
    }

    public function test_admin_adds_a_client_with_logo_and_only_active_clients_are_on_the_home_page(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.clients.store'), [
            'name' => 'گروه صنعتی فولاد خوزستان', 'icon' => 'factory', 'is_active' => '1', 'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])->assertRedirect(route('admin.promo.index'))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.clients.store'), ['name' => 'شرکت پنهان', 'icon' => 'apartment'])->assertSessionHasNoErrors();

        $client = Client::where('name', 'گروه صنعتی فولاد خوزستان')->firstOrFail();
        Storage::disk(Client::DISK)->assertExists($client->logo_path);
        $this->get(route('home'))->assertOk()->assertSee('گروه صنعتی فولاد خوزستان')->assertSee($client->logo_url)->assertDontSee('شرکت پنهان');

        // حذف لوگو در ویرایش، و حذف شرکت
        $this->actingAs($admin)->put(route('admin.clients.update', $client), ['name' => 'فولاد خوزستان', 'icon' => 'factory', 'is_active' => '1', 'remove_logo' => '1'])
            ->assertSessionHasNoErrors();
        Storage::disk(Client::DISK)->assertMissing($client->logo_path);
        $this->assertNull($client->fresh()->logo_path);

        $this->actingAs($admin)->delete(route('admin.clients.destroy', $client))->assertRedirect(route('admin.promo.index'));
        $this->get(route('home'))->assertDontSee('فولاد خوزستان');
    }

    public function test_client_needs_a_name_and_logo_must_be_a_plain_image(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.clients.store'), ['name' => '', 'icon' => 'apartment'])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.clients.store'), [
            'name' => 'شرکت', 'icon' => 'apartment', 'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ])->assertSessionHasErrors('logo');
        $this->assertDatabaseCount('clients', 0);
    }
}
