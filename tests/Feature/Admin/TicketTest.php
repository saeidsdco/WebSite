<?php

namespace Tests\Feature\Admin;

use App\Jobs\SendTicketSmsNotification;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserProduct;
use App\Services\ParsGreenSms;
use App\Support\Fa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** پاسخگویی به تیکت‌ها: php artisan test --filter=TicketTest */
class TicketTest extends TestCase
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
            'name' => $role === 'admin' ? 'کارشناس' : 'محمدرضا کریمی', 'mobile' => $mobile, 'mobile_verified_at' => now(), 'password' => 'Pass1234', 'role' => $role,
        ]);
    }

    private function ticket(User $user, string $subject = 'خطای ثبت فاکتور برگشت از فروش', string $status = 'waiting'): Ticket
    {
        $ticket = Ticket::create(['user_id' => $user->id, 'subject' => $subject, 'priority' => 'urgent', 'status' => $status, 'last_message_at' => now()]);
        $ticket->messages()->create(['user_id' => $user->id, 'is_staff' => false, 'body' => 'سلام، لطفاً راهنمایی بفرمایید.']);

        return $ticket;
    }

    public function test_guest_is_redirected_and_normal_user_is_forbidden(): void
    {
        $user = $this->user();
        $ticket = $this->ticket($user);

        $this->get(route('admin.tickets.index'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('admin.tickets.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.tickets.reply', $ticket), ['body' => 'پاسخ'])->assertForbidden();
        $this->assertSame(1, $ticket->messages()->count());
    }

    public function test_ticket_number_contains_only_the_incremental_id(): void
    {
        $ticket = $this->ticket($this->user());

        $this->assertSame((string) $ticket->id, Fa::latin($ticket->number));
        $this->assertMatchesRegularExpression('/^[0-9]+$/', Fa::latin($ticket->number));
    }

    public function test_ticket_sms_uses_only_the_incremental_id_without_the_jalali_year(): void
    {
        $ticket = $this->ticket($this->user());
        config()->set('services.parsgreen.key', 'test-api-key');
        Http::fake([
            '*' => Http::response(['R_Success' => true, 'R_Code' => 0], 200),
        ]);

        (new SendTicketSmsNotification($ticket->id, 'created'))->handle(app(ParsGreenSms::class));

        $expectedMessage = 'تیکت شماره '.Fa::digits((string) $ticket->getKey()).' ثبت شد و در حال بررسی است.';
        Http::assertSent(fn (HttpRequest $request) => $request['SmsBody'] === $expectedMessage);
    }

    public function test_admin_ticket_queue_and_conversation_are_separate_pages(): void
    {
        $user = $this->user();
        $first = $this->ticket($user);
        $this->ticket($user, 'عدم شناسایی قفل سخت‌افزاری', 'answered');
        $admin = $this->user('admin', '09120000009');

        $this->actingAs($admin)->get(route('admin.tickets.index'))->assertOk()
            ->assertSee('خطای ثبت فاکتور برگشت از فروش')
            ->assertSee('عدم شناسایی قفل سخت‌افزاری')
            ->assertDontSee('ارسال پاسخ');

        $this->actingAs($admin)->get(route('admin.tickets.show', $first))->assertOk()
            ->assertSee('سلام، لطفاً راهنمایی بفرمایید.')
            ->assertSee('اولویت فوری')
            ->assertDontSee('عدم شناسایی قفل سخت‌افزاری');
    }

    public function test_admin_ticket_queue_shows_the_support_status_of_the_ticket_product(): void
    {
        $user = $this->user();
        $expiredProduct = Product::create(['code' => '1001', 'name' => 'نرم‌افزار منقضی']);
        $activeProduct = Product::create(['code' => '1002', 'name' => 'نرم‌افزار فعال']);
        $trialProduct = Product::create(['code' => '1003', 'name' => 'نسخه آزمایشی']);
        $unlimitedProduct = Product::create(['code' => '1004', 'name' => 'پشتیبانی نامحدود']);

        UserProduct::create([
            'user_id' => $user->id, 'product_id' => $expiredProduct->id,
            'is_active' => true, 'is_demo' => false, 'support_expires_at' => today()->subDay(),
        ]);
        UserProduct::create([
            'user_id' => $user->id, 'product_id' => $activeProduct->id,
            'is_active' => true, 'is_demo' => false, 'support_expires_at' => today()->addDays(30),
        ]);
        UserProduct::create([
            'user_id' => $user->id, 'product_id' => $trialProduct->id,
            'is_active' => true, 'is_demo' => true, 'support_expires_at' => null,
        ]);
        UserProduct::create([
            'user_id' => $user->id, 'product_id' => $unlimitedProduct->id,
            'is_active' => true, 'is_demo' => false, 'support_expires_at' => null,
        ]);

        foreach ([
            [$expiredProduct, 'تیکت نرم‌افزار منقضی'],
            [$activeProduct, 'تیکت نرم‌افزار فعال'],
            [$trialProduct, 'تیکت نسخه آزمایشی'],
            [$unlimitedProduct, 'تیکت پشتیبانی نامحدود'],
        ] as [$product, $subject]) {
            $ticket = $this->ticket($user, $subject);
            $ticket->update(['product_id' => $product->id]);
        }

        $admin = $this->user('admin', '09120000009');

        $this->actingAs($admin)->get(route('admin.tickets.index'))->assertOk()
            ->assertSee('نرم‌افزار و وضعیت پشتیبانی')
            ->assertSee('پشتیبانی تمام شده')
            ->assertSee('پشتیبانی فعال')
            ->assertSee('نسخه آزمایشی')
            ->assertSee('پشتیبانی نامحدود');
    }

    public function test_reply_is_saved_as_staff_message_and_marks_the_ticket_answered(): void
    {
        $admin = $this->user('admin', '09120000009');
        $ticket = $this->ticket($this->user());

        $this->actingAs($admin)->post(route('admin.tickets.reply', $ticket), ['body' => 'مورد بررسی و برطرف شد.', 'mark_answered' => '1'])
            ->assertRedirect(route('admin.tickets.show', $ticket))->assertSessionHasNoErrors();

        $reply = $ticket->messages()->get()->last();
        $this->assertTrue($reply->is_staff);
        $this->assertSame($admin->id, $reply->user_id);
        $this->assertSame('مورد بررسی و برطرف شد.', $reply->body);
        $this->assertSame('answered', $ticket->fresh()->status);
    }

    public function test_reply_without_the_checkbox_keeps_the_status_and_empty_reply_is_rejected(): void
    {
        $admin = $this->user('admin', '09120000009');
        $ticket = $this->ticket($this->user(), 'موضوع', 'review');

        $this->actingAs($admin)->post(route('admin.tickets.reply', $ticket), ['body' => 'در حال بررسی هستیم.']);
        $this->assertSame('review', $ticket->fresh()->status);

        $this->actingAs($admin)->post(route('admin.tickets.reply', $ticket), ['body' => ''])->assertSessionHasErrors('body');
        $this->assertSame(2, $ticket->messages()->count());
    }

    public function test_admin_changes_the_ticket_status_only_to_a_known_one(): void
    {
        $admin = $this->user('admin', '09120000009');
        $ticket = $this->ticket($this->user());

        $this->actingAs($admin)->patch(route('admin.tickets.status', $ticket), ['status' => 'closed'])
            ->assertRedirect(route('admin.tickets.show', $ticket));
        $this->assertSame('closed', $ticket->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.tickets.status', $ticket), ['status' => 'deleted'])->assertSessionHasErrors('status');
        $this->assertSame('closed', $ticket->fresh()->status);
    }
}
