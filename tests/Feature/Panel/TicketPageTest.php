<?php

namespace Tests\Feature\Panel;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** صفحه‌ی فهرست و گفتگوی تیکت در پنل کاربر. */
class TicketPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(string $role = 'admin', string $mobile = '09120000001'): User
    {
        return User::forceCreate([
            'name' => $role === 'admin' ? 'کارشناس' : 'مشتری',
            'mobile' => $mobile,
            'mobile_verified_at' => now(),
            'password' => 'Pass1234',
            'role' => $role,
        ]);
    }

    private function ticket(User $owner, string $subject): Ticket
    {
        return $owner->tickets()->create([
            'subject' => $subject,
            'priority' => 'normal',
            'status' => 'waiting',
            'last_message_at' => now(),
        ]);
    }

    public function test_index_shows_a_ticket_list_and_links_to_separate_conversations(): void
    {
        $user = $this->user();
        $ticket = $this->ticket($user, 'موضوع اول');
        $ticket->messages()->create([
            'user_id' => $user->id,
            'is_staff' => false,
            'body' => 'پیام قدیمی که نباید در پیش‌نمایش بماند',
        ]);
        $ticket->messages()->create([
            'user_id' => $user->id,
            'is_staff' => false,
            'body' => 'خلاصه آخرین پیام',
        ]);
        $second = $this->ticket($user, 'موضوع دوم');

        $this->actingAs($user)->get(route('panel.tickets.index'))
            ->assertOk()
            ->assertSee('موضوع اول')
            ->assertSee('موضوع دوم')
            ->assertSee('خلاصه آخرین پیام')
            ->assertDontSee('پیام قدیمی که نباید در پیش‌نمایش بماند')
            ->assertSee(route('panel.tickets.show', $ticket), false)
            ->assertSee(route('panel.tickets.show', $second), false)
            ->assertSee('ثبت تیکت جدید')
            ->assertSee('data-filter-count', false)
            ->assertDontSee('ارسال پاسخ جدید');
    }

    public function test_show_displays_the_selected_ticket_conversation_and_reply_form(): void
    {
        $user = $this->user();
        $ticket = $this->ticket($user, 'موضوع گفتگو');
        $ticket->messages()->create([
            'user_id' => $user->id,
            'is_staff' => false,
            'body' => 'پیام مشتری',
        ]);
        $ticket->messages()->create([
            'user_id' => $user->id,
            'is_staff' => true,
            'body' => 'پاسخ کارشناس',
        ]);

        $this->actingAs($user)->get(route('panel.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('موضوع گفتگو')
            ->assertSee('پیام مشتری')
            ->assertSee('پاسخ کارشناس')
            ->assertSee('ارسال پیام')
            ->assertSee('bg-dx-navy border border-dx-navy text-white', false)
            ->assertSee('bg-dx-surface border border-dx-border', false)
            ->assertSee(route('panel.tickets.index'), false);
    }

    public function test_user_cannot_open_another_users_ticket_conversation(): void
    {
        $viewer = $this->user('admin', '09120000001');
        $owner = $this->user('user', '09120000002');
        $ticket = $this->ticket($owner, 'تیکت خصوصی');

        $this->actingAs($viewer)->get(route('panel.tickets.show', $ticket))
            ->assertForbidden();
    }

    public function test_old_ticket_query_redirects_to_the_separate_conversation_page(): void
    {
        $user = $this->user();
        $ticket = $this->ticket($user, 'تیکت قدیمی');

        $this->actingAs($user)->get(route('panel.tickets.index', ['ticket' => $ticket->id]))
            ->assertRedirect(route('panel.tickets.show', $ticket));
    }
}
