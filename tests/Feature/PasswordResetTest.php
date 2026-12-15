<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * بازیابی رمز عبور: موبایل ← کد پیامکی (SendOtp پارس‌گرین، با Http::fake) ← رمز جدید.
 * اجرا: php artisan test --filter=PasswordResetTest
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const MOBILE = '09120000000';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.parsgreen.key' => 'test-key']);
    }

    private function makeUser(): User
    {
        return User::forceCreate([
            'name' => 'کاربر آزمایشی',
            'mobile' => self::MOBILE,
            'mobile_verified_at' => now(),
            'password' => 'OldPass123',
        ]);
    }

    /** درخواست کد و برگرداندن کدی که به پارس‌گرین فرستاده شده است */
    private function requestCode(): string
    {
        Http::fake(['*' => Http::response(['R_Success' => true, 'R_Code' => 0])]);

        $this->post(route('password.email'), ['mobile' => self::MOBILE])->assertRedirect(route('otp.show'));

        [$request] = Http::recorded()->first();
        $this->assertTrue($request['AddName']);
        $this->assertSame(self::MOBILE, $request['Mobile']);

        return $request['SmsCode'];
    }

    public function test_forgot_page_renders(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSee('بازیابی رمز عبور');
    }

    public function test_unknown_mobile_is_rejected_without_sending_sms(): void
    {
        Http::fake();

        $this->post(route('password.email'), ['mobile' => '09129999999'])->assertSessionHasErrors('mobile');

        Http::assertNothingSent();
    }

    public function test_full_reset_flow_changes_password_and_logs_in(): void
    {
        $user = $this->makeUser();
        $code = $this->requestCode();

        $this->post(route('otp.verify'), ['code' => str_split($code)])->assertRedirect(route('password.reset'));
        $this->get(route('password.reset'))->assertOk();

        $this->post(route('password.update'), ['password' => 'NewPass456', 'password_confirmation' => 'NewPass456'])
            ->assertRedirect(route('panel'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('NewPass456', $user->fresh()->password));
    }

    public function test_wrong_code_does_not_open_the_reset_step(): void
    {
        $this->makeUser();
        $this->requestCode();

        $this->post(route('otp.verify'), ['code' => str_split('00000')])->assertSessionHasErrors('code');
        $this->get(route('password.reset'))->assertRedirect(route('password.request'));
    }

    public function test_reset_requires_a_verified_session(): void
    {
        $user = $this->makeUser();

        $this->post(route('password.update'), ['password' => 'NewPass456', 'password_confirmation' => 'NewPass456'])
            ->assertRedirect(route('password.request'));

        $this->assertTrue(Hash::check('OldPass123', $user->fresh()->password));
        $this->assertGuest();
    }

    public function test_weak_password_is_rejected(): void
    {
        $user = $this->makeUser();
        $code = $this->requestCode();
        $this->post(route('otp.verify'), ['code' => str_split($code)]);

        $this->post(route('password.update'), ['password' => 'abc', 'password_confirmation' => 'abc'])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('OldPass123', $user->fresh()->password));
    }
}
