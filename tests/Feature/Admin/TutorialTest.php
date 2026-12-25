<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\Tutorial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** مدیریت آموزش‌ها: php artisan test --filter=TutorialTest */
class TutorialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake(Tutorial::DISK);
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
            'tags' => ['راهنمای نرم‌افزار'],
            'published_at' => \App\Support\Fa::jalali(today()),
            'title' => 'آموزش ثبت چک‌های صیادی', 'duration' => '۱۸:۴۰', 'source' => 'aparat',
            'iframe_code' => '<iframe src="https://www.aparat.com/video/video/embed/videohash/sigma105/vt/frame"></iframe>',
            'content' => '<p>ثبت دریافت و پرداخت <strong>چک</strong>.</p>',
            'show_public' => '1', 'show_portal' => '1',
        ], $extra);
    }

    public function test_guest_is_redirected_and_normal_user_is_forbidden(): void
    {
        $this->get(route('admin.tutorials.index'))->assertRedirect(route('login'));

        $user = $this->user();
        $this->actingAs($user)->get(route('admin.tutorials.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.tutorials.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('tutorials', 0);
    }

    public function test_admin_publishes_a_video_for_a_product_and_it_appears_on_the_public_page(): void
    {
        $admin = $this->admin();
        $product = Product::create(['code' => '1001', 'name' => 'سیگما پلاس', 'is_public' => true]);

        $this->actingAs($admin)->post(route('admin.tutorials.store'), $this->payload(['product_id' => $product->id]))
            ->assertRedirect(route('admin.tutorials.index'))->assertSessionHasNoErrors();

        $tutorial = Tutorial::firstOrFail();
        $this->assertSame('aparat', $tutorial->source);
        $this->assertSame($product->id, $tutorial->product_id);

        $this->get(route('training'))->assertOk()
            ->assertSee('آموزش ثبت چک‌های صیادی')
            ->assertSee('https://www.aparat.com/video/video/embed/videohash/sigma105/vt/frame')
            ->assertSee('۱۸:۴۰')
            ->assertSee('همه آموزش‌ها (۱)')
            ->assertDontSee('آموزش تصویری')
            ->assertDontSee('مقاله متنی')
            ->assertDontSee('مشاهده ویدیو')
            ->assertDontSee('مطالعه مقاله');
        $this->actingAs($admin)->get(route('admin.tutorials.index'))->assertOk()->assertSee('آپارات')->assertSee('سیگما پلاس')->assertDontSee('مقاله متنی')->assertDontSee('ویدیو ·');
    }

    public function test_tutorial_hidden_from_public_site_is_not_shown_there(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.tutorials.store'), $this->payload(['show_public' => null]));
        $tutorial = Tutorial::firstOrFail();
        $this->assertFalse($tutorial->show_public);
        $this->get(route('training'))->assertOk()->assertDontSee('آموزش ثبت چک‌های صیادی');

        $this->actingAs($admin)->patch(route('admin.tutorials.toggle', $tutorial), ['field' => 'show_public'])->assertRedirect(route('admin.tutorials.index'));
        $this->get(route('training'))->assertSee('آموزش ثبت چک‌های صیادی');

        $this->actingAs($admin)->patch(route('admin.tutorials.toggle', $tutorial), ['field' => 'title'])->assertSessionHasErrors('field');
    }

    public function test_article_needs_text_and_its_text_is_cleaned_before_it_is_shown(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.tutorials.store'), $this->payload(['source' => null, 'iframe_code' => '', 'content' => '<p> </p>']))
            ->assertSessionHasErrors('content');
        $this->assertDatabaseCount('tutorials', 0);

        $this->actingAs($admin)->post(route('admin.tutorials.store'), $this->payload([
            'source' => null, 'iframe_code' => '', 'content' => '<p>مراحل <strong>بستن حساب‌ها</strong></p><script>alert(1)</script>',
        ]))->assertSessionHasNoErrors();

        $tutorial = Tutorial::firstOrFail();
        $this->assertNull($tutorial->url); // مقاله ویدیو ندارد
        $this->assertStringNotContainsString('<script', $tutorial->content);
        $this->get(route('training'))->assertOk()->assertSee('<strong>بستن حساب‌ها</strong>', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_title_is_required_and_aparat_iframe_and_product_must_be_valid(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.tutorials.store'), $this->payload(['title' => '', 'source' => 'aparat', 'iframe_code' => '<iframe src="javascript:alert(1)"></iframe>', 'product_id' => 999]))
            ->assertSessionHasErrors(['title', 'iframe_code', 'product_id']);
        $this->assertDatabaseCount('tutorials', 0);
    }

    public function test_only_zip_is_uploaded_and_the_file_is_removed_with_the_tutorial(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.tutorials.store'), $this->payload(['source' => 'upload', 'url' => '', 'file' => UploadedFile::fake()->create('video.mp4', 10)]))
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('tutorials', 0);

        $this->actingAs($admin)->post(route('admin.tutorials.store'), $this->payload(['source' => 'upload', 'url' => '', 'file' => UploadedFile::fake()->create('Training Video.zip', 200)]))
            ->assertSessionHasNoErrors();

        $tutorial = Tutorial::firstOrFail();
        $this->assertSame('upload', $tutorial->source);
        $this->assertSame('Training Video.zip', $tutorial->file_name);
        $this->assertMatchesRegularExpression('#^tutorials/[0-9a-f-]{36}\.zip$#', $tutorial->file_path);
        Storage::disk(Tutorial::DISK)->assertExists($tutorial->file_path);
        $path = $tutorial->file_path;

        // ویرایش بدون فایل تازه: فایل فعلی می‌ماند
        $this->actingAs($admin)->put(route('admin.tutorials.update', $tutorial), $this->payload(['source' => 'upload', 'url' => '', 'title' => 'عنوان تازه']));
        $this->assertSame($path, $tutorial->fresh()->file_path);
        $this->assertSame('عنوان تازه', $tutorial->fresh()->title);

        $this->actingAs($admin)->delete(route('admin.tutorials.destroy', $tutorial))->assertRedirect(route('admin.tutorials.index'));
        $this->assertDatabaseCount('tutorials', 0);
        Storage::disk(Tutorial::DISK)->assertMissing($path);
    }
}
