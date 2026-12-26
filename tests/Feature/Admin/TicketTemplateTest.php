<?php

namespace Tests\Feature\Admin;

use App\Models\Ticket;
use App\Models\TicketTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** مدیریت متن‌های آماده‌ی پاسخ تیکت‌ها. */
class TicketTemplateTest extends TestCase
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
            'name' => $role === 'admin' ? 'کارشناس' : 'مشتری',
            'mobile' => $mobile,
            'mobile_verified_at' => now(),
            'password' => 'Pass1234',
            'role' => $role,
        ]);
    }

    public function test_guest_is_redirected_and_normal_user_is_forbidden(): void
    {
        $this->get(route('admin.tickets.templates.index'))->assertRedirect(route('login'));
        $this->actingAs($this->user())->get(route('admin.tickets.templates.index'))->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_a_ticket_template(): void
    {
        $admin = $this->user('admin', '09120000009');

        $this->actingAs($admin)->get(route('admin.tickets.templates.index'))
            ->assertOk()
            ->assertSee('موضوع')
            ->assertSee('متن آماده')
            ->assertSee('بروزرسانی نسخه');

        $this->post(route('admin.tickets.templates.store'), [
            'subject' => 'درخواست اطلاعات بیشتر',
            'template_text' => 'لطفاً تصویر خطا را ارسال کنید.',
        ])->assertRedirect(route('admin.tickets.templates.index'))->assertSessionHasNoErrors();

        $template = TicketTemplate::where('subject', 'درخواست اطلاعات بیشتر')->firstOrFail();
        $this->assertSame('لطفاً تصویر خطا را ارسال کنید.', $template->template_text);

        $this->put(route('admin.tickets.templates.update', $template), [
            'subject' => 'ارسال تصویر خطا',
            'template_text' => 'لطفاً تصویر کامل خطا و شماره نسخه را ارسال کنید.',
        ])->assertRedirect(route('admin.tickets.templates.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ticket_templates', [
            'id' => $template->id,
            'subject' => 'ارسال تصویر خطا',
            'template_text' => 'لطفاً تصویر کامل خطا و شماره نسخه را ارسال کنید.',
        ]);

        $this->delete(route('admin.tickets.templates.destroy', $template))
            ->assertRedirect(route('admin.tickets.templates.index'));
        $this->assertDatabaseMissing('ticket_templates', ['id' => $template->id]);
    }

    public function test_ticket_conversation_uses_database_templates(): void
    {
        $admin = $this->user('admin', '09120000009');
        $customer = $this->user('user', '09120000001');
        $ticket = Ticket::create([
            'user_id' => $customer->id,
            'subject' => 'مشکل در ثبت سند',
            'status' => 'waiting',
            'priority' => 'normal',
        ]);
        $ticket->messages()->create([
            'user_id' => $customer->id,
            'is_staff' => false,
            'body' => 'لطفاً راهنمایی کنید.',
        ]);

        TicketTemplate::create([
            'subject' => 'پاسخ اختصاصی',
            'template_text' => 'متن ذخیره‌شده برای پاسخ اختصاصی',
        ]);

        $this->actingAs($admin)->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('پاسخ اختصاصی')
            ->assertSee('متن ذخیره‌شده برای پاسخ اختصاصی');
    }

    public function test_duplicate_template_subject_is_rejected(): void
    {
        $admin = $this->user('admin', '09120000009');

        TicketTemplate::create([
            'subject' => 'موضوع تکراری',
            'template_text' => 'متن اول',
        ]);

        $this->actingAs($admin)->post(route('admin.tickets.templates.store'), [
            'subject' => 'موضوع تکراری',
            'template_text' => 'متن دوم',
        ])->assertSessionHasErrors('subject');

        $this->assertSame(1, TicketTemplate::where('subject', 'موضوع تکراری')->count());
    }
}
