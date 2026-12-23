<?php

namespace Tests\Feature\Panel;

use App\Models\Product;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\Tool;
use App\Models\Tutorial;
use App\Models\User;
use App\Models\UserProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserPanelTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $code, string $name): Product
    {
        return Product::create([
            'code' => (string) $code,
            'name' => $name,
            'description' => 'توضیح '.$name,
            'icon_path' => 'products/test.png',
            'is_public' => true,
        ]);
    }

    private function assignProduct(User $user, Product $product, bool $active = true): UserProduct
    {
        return UserProduct::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'group_no' => 0,
            'install_limit' => 1,
            'is_demo' => false,
            'is_active' => $active,
        ]);
    }

    public function test_user_without_active_product_cannot_see_menu_or_access_customer_sections(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(101, 'سیگما پلاس');
        $this->assignProduct($user, $product, active: false);

        $this->actingAs($user)->get(route('panel.settings'))
            ->assertOk()
            ->assertDontSee(route('panel.tickets.index'), false)
            ->assertDontSee(route('panel.tools.index'), false)
            ->assertDontSee(route('panel.tutorials.index'), false);

        $this->actingAs($user)->get(route('panel.tickets.index'))->assertForbidden();
        $this->actingAs($user)->get(route('panel.tickets.create'))->assertForbidden();
        $this->actingAs($user)->get(route('panel.tools.index'))->assertForbidden();
        $this->actingAs($user)->get(route('panel.tutorials.index'))->assertForbidden();
    }

    public function test_single_product_user_hides_product_selector_and_auto_assigns_product_with_attachment(): void
    {
        Storage::fake(TicketMessage::DISK);

        $user = User::factory()->create();
        $product = $this->makeProduct(101, 'سیگما پلاس');
        $otherProduct = $this->makeProduct(102, 'پخش مویرگی');
        $this->assignProduct($user, $product);

        $this->actingAs($user)->get(route('panel.tickets.create'))
            ->assertOk()
            ->assertDontSee('name="product_id"', false);

        $file = UploadedFile::fake()->create('error-log.xyz', 512);

        $this->actingAs($user)->post(route('panel.tickets.store'), [
            'product_id' => $otherProduct->id,
            'subject' => 'خطای چاپ فاکتور',
            'priority' => 'urgent',
            'body' => 'هنگام چاپ خطای ۵۰۰ می‌آید.',
            'attachment' => $file,
        ])->assertRedirect();

        $ticket = Ticket::with('messages')->firstOrFail();
        $this->assertSame($product->id, $ticket->product_id);
        $this->assertSame('waiting', $ticket->status);
        $this->assertCount(1, $ticket->messages);

        $message = $ticket->messages->first();
        $this->assertSame('error-log.xyz', $message->attachment_name);
        Storage::disk(TicketMessage::DISK)->assertExists($message->attachment_path);

        $this->actingAs($user)->get(route('panel.tickets.attachment', $message))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->get(route('panel.tickets.attachment', $message))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('panel.tickets.attachment', $message))->assertOk();
    }

    public function test_multi_product_user_only_picks_own_products_and_rejects_oversized_attachment(): void
    {
        Storage::fake(TicketMessage::DISK);

        $user = User::factory()->create();
        $p1 = $this->makeProduct(201, 'سیگما پلاس');
        $p2 = $this->makeProduct(202, 'پخش مویرگی');
        $p3 = $this->makeProduct(203, 'محصول دیگر');
        $this->assignProduct($user, $p1);
        $this->assignProduct($user, $p2);

        $this->actingAs($user)->get(route('panel.tickets.create'))
            ->assertOk()
            ->assertSee('سیگما پلاس')
            ->assertSee('پخش مویرگی')
            ->assertDontSee('محصول دیگر');

        $this->actingAs($user)->post(route('panel.tickets.store'), [
            'product_id' => $p3->id,
            'subject' => 'تست غیرمجاز',
            'body' => 'توضیح',
        ])->assertSessionHasErrors('product_id');

        $tooBig = UploadedFile::fake()->create('huge.zip', TicketMessage::MAX_KB + 10);
        $this->actingAs($user)->post(route('panel.tickets.store'), [
            'product_id' => $p2->id,
            'subject' => 'فایل بزرگ',
            'body' => 'توضیح',
            'attachment' => $tooBig,
        ])->assertSessionHasErrors('attachment');
    }

    public function test_user_can_reply_and_close_own_ticket_but_not_others(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $product = $this->makeProduct(301, 'سیگما پلاس');
        $this->assignProduct($owner, $product);
        $this->assignProduct($other, $product);

        $ticket = Ticket::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'subject' => 'سؤال مودیان',
            'priority' => 'normal',
            'status' => 'answered',
            'last_message_at' => now(),
        ]);

        $this->actingAs($other)->post(route('panel.tickets.reply', $ticket), ['body' => 'سلام'])->assertForbidden();
        $this->actingAs($other)->patch(route('panel.tickets.close', $ticket))->assertForbidden();

        $this->actingAs($owner)->post(route('panel.tickets.reply', $ticket), ['body' => 'توضیح تکمیلی'])
            ->assertRedirect(route('panel.tickets.index', ['ticket' => $ticket->id]));
        $this->assertSame('waiting', $ticket->fresh()->status);

        $this->actingAs($owner)->patch(route('panel.tickets.close', $ticket))
            ->assertRedirect(route('panel.tickets.index', ['ticket' => $ticket->id]));
        $this->assertSame('closed', $ticket->fresh()->status);
    }

    public function test_portal_tools_and_tutorials_respect_show_portal_and_user_products(): void
    {
        $user = User::factory()->create();
        $p1 = $this->makeProduct(401, 'سیگما پلاس');
        $p2 = $this->makeProduct(402, 'ارسال مودیان');
        $this->assignProduct($user, $p1);

        Tool::create([
            'title' => 'ابزار پنل',
            'description' => 'توضیح',
            'tone' => 'orange',
            'icon' => 'build',
            'btn_label' => 'دانلود',
            'show_public' => false,
            'show_portal' => true,
            'sort_order' => 1,
        ]);
        Tool::create([
            'title' => 'ابزار فقط عمومی',
            'description' => 'توضیح',
            'tone' => 'blue',
            'icon' => 'build',
            'btn_label' => 'دانلود',
            'show_public' => true,
            'show_portal' => false,
            'sort_order' => 2,
        ]);

        $this->actingAs($user)->get(route('panel.tools.index'))
            ->assertOk()
            ->assertSee('ابزار پنل')
            ->assertDontSee('ابزار فقط عمومی');

        Tutorial::create([
            'product_id' => $p1->id,
            'title' => 'آموزش سیگما',
            'kind' => 'video',
            'show_public' => false,
            'show_portal' => true,
        ]);
        Tutorial::create([
            'product_id' => null,
            'title' => 'آموزش عمومی پنل',
            'kind' => 'article',
            'content' => '<p>متن مقاله</p>',
            'show_public' => false,
            'show_portal' => true,
        ]);
        Tutorial::create([
            'product_id' => $p2->id,
            'title' => 'آموزش محصول دیگر',
            'kind' => 'video',
            'show_public' => true,
            'show_portal' => true,
        ]);
        Tutorial::create([
            'product_id' => $p1->id,
            'title' => 'آموزش مخفی از پنل',
            'kind' => 'video',
            'show_public' => true,
            'show_portal' => false,
        ]);

        $this->actingAs($user)->get(route('panel.tutorials.index'))
            ->assertOk()
            ->assertSee('آموزش سیگما')
            ->assertSee('آموزش عمومی پنل')
            ->assertDontSee('آموزش محصول دیگر')
            ->assertDontSee('آموزش مخفی از پنل');
    }
}
