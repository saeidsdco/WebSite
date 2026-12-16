<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** تنظیمات حساب: php artisan test --filter=SettingsTest */
class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function makeUser(array $attributes = []): User
    {
        return User::forceCreate(array_merge([
            'name' => 'علی محمدی',
            'company_name' => 'بازرگانی کارون',
            'mobile' => '09124821930',
            'mobile_verified_at' => now(),
            'password' => 'OldPass123',
        ], $attributes));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('panel.settings'))->assertRedirect(route('login'));
    }

    public function test_settings_page_shows_current_data(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get(route('panel.settings'))
            ->assertOk()
            ->assertSee('علی محمدی')
            ->assertSee('بازرگانی کارون')
            ->assertSee('۰۹۱۲۴۸۲۱۹۳۰');
    }

    public function test_profile_is_updated_and_persian_digits_are_stored_as_latin(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('panel.settings.profile'), [
            'name' => 'علی رضایی',
            'company_name' => 'پخش خلیج فارس',
            'email' => 'ali@example.com',
            'national_id' => '۱۰۸۶۱۴۲۹۵۳۰',
            'city' => 'تهران — تهران',
            'address' => 'خیابان ولیعصر',
        ])->assertRedirect(route('panel.settings'))->assertSessionHas('status');

        $user->refresh();
        $this->assertSame('علی رضایی', $user->name);
        $this->assertSame('ali@example.com', $user->email);
        $this->assertSame('10861429530', $user->national_id);
        $this->assertSame('تهران — تهران', $user->city);
    }

    public function test_mobile_number_cannot_be_changed_here(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('panel.settings.profile'), ['name' => 'علی', 'mobile' => '09000000000']);

        $this->assertSame('09124821930', $user->fresh()->mobile);
    }

    public function test_duplicate_email_and_bad_national_id_are_rejected(): void
    {
        $this->makeUser(['mobile' => '09120000001', 'email' => 'taken@example.com']);
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('panel.settings.profile'), [
            'name' => 'علی', 'email' => 'taken@example.com', 'national_id' => '123',
        ])->assertSessionHasErrors(['email', 'national_id']);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('panel.settings.password'), [
            'current_password' => 'WrongPass1', 'password' => 'NewPass456', 'password_confirmation' => 'NewPass456',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('OldPass123', $user->fresh()->password));
    }

    public function test_password_is_changed_and_user_stays_logged_in(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('panel.settings.password'), [
            'current_password' => 'OldPass123', 'password' => 'NewPass456', 'password_confirmation' => 'NewPass456',
        ])->assertRedirect(route('panel.settings'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewPass456', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_weak_or_unchanged_password_is_rejected(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('panel.settings.password'), [
            'current_password' => 'OldPass123', 'password' => 'abc', 'password_confirmation' => 'abc',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->put(route('panel.settings.password'), [
            'current_password' => 'OldPass123', 'password' => 'OldPass123', 'password_confirmation' => 'OldPass123',
        ])->assertSessionHasErrors('password');
    }
}
