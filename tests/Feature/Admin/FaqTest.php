<?php

namespace Tests\Feature\Admin;

use App\Models\Faq;
use App\Models\FaqFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** معرفی سوالات متداول: php artisan test --filter=FaqTest */
class FaqTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake(FaqFile::DISK);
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
        return array_merge(['category' => 'install', 'question' => 'چطور نصب کنم؟', 'answer' => 'فایل نصبی را اجرا کنید.'], $extra);
    }

    public function test_guest_is_redirected_and_normal_user_is_forbidden(): void
    {
        $this->get(route('admin.faqs.index'))->assertRedirect(route('login'));

        $user = $this->user();
        $this->actingAs($user)->get(route('admin.faqs.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.faqs.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('faqs', 0);
    }

    public function test_admin_sees_the_list(): void
    {
        $faq = Faq::create($this->payload());
        $faq->files()->create(['title' => 'راهنمای نصب', 'name' => 'guide.pdf', 'size' => '۴۸۰ کیلوبایت', 'url' => 'https://example.com/guide.pdf']);

        $this->actingAs($this->admin())->get(route('admin.faqs.index'))
            ->assertOk()
            ->assertSee('چطور نصب کنم؟')
            ->assertSee('نصب و راه‌اندازی')
            ->assertSee('راهنمای نصب')
            ->assertSee('۱ مورد');
    }

    public function test_question_answer_and_a_valid_category_are_required(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['question' => '']))->assertSessionHasErrors('question');
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['answer' => '']))->assertSessionHasErrors('answer');
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['category' => 'all']))->assertSessionHasErrors('category');
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['category' => 'nope']))->assertSessionHasErrors('category');

        $this->assertDatabaseCount('faqs', 0);
    }

    public function test_faq_is_created_with_an_uploaded_file_and_a_direct_link(): void
    {
        $this->actingAs($this->admin())->post(route('admin.faqs.store'), $this->payload(['files' => [
            3 => ['title' => 'بازکردن پورت', 'size' => '', 'upload' => UploadedFile::fake()->create('Fix Port (1433).BAT', 12)],
            7 => ['title' => '', 'size' => '۱.۸ مگابایت', 'url' => 'https://dl.example.com/fixes/Moadian-SSL.exe'],
        ]]))->assertRedirect(route('admin.faqs.index'))->assertSessionHasNoErrors();

        $faq = Faq::with('files')->firstOrFail();
        $this->assertCount(2, $faq->files);

        [$uploaded, $link] = $faq->files->all();

        // فایل با نام تصادفی و همان پسوند ذخیره می‌شود؛ نام اصلی فقط برای نمایش/دانلود می‌ماند
        $this->assertSame('بازکردن پورت', $uploaded->title);
        $this->assertSame('Fix Port (1433).BAT', $uploaded->name);
        $this->assertSame('۱۲ کیلوبایت', $uploaded->size);
        $this->assertMatchesRegularExpression('#^faq/[0-9a-f-]{36}\.bat$#', $uploaded->path);
        Storage::disk(FaqFile::DISK)->assertExists($uploaded->path);
        $this->assertSame(asset('uploads/'.$uploaded->path), $uploaded->download_url);

        // لینک بدون عنوان، نام فایل را از آدرس می‌گیرد
        $this->assertSame('Moadian-SSL.exe', $link->name);
        $this->assertSame('Moadian-SSL.exe', $link->title);
        $this->assertSame('۱.۸ مگابایت', $link->size);
        $this->assertNull($link->path);
        $this->assertSame('https://dl.example.com/fixes/Moadian-SSL.exe', $link->download_url);
    }

    public function test_server_side_scripts_oversized_files_and_bad_links_are_rejected(): void
    {
        $admin = $this->admin();

        foreach (['shell.php', 'shell.phtml', '.htaccess', 'page.html', 'noext'] as $name) {
            $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['files' => [['upload' => UploadedFile::fake()->create($name, 5)]]]))
                ->assertSessionHasErrors('files.0.upload');
        }

        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['files' => [['upload' => UploadedFile::fake()->create('big.zip', FaqFile::MAX_KB + 1)]]]))
            ->assertSessionHasErrors('files.0.upload');
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['files' => [['url' => 'javascript:alert(1)']]]))
            ->assertSessionHasErrors('files.0.url');
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['files' => array_fill(0, FaqFile::MAX_PER_FAQ + 1, ['url' => 'https://example.com/a.zip'])]))
            ->assertSessionHasErrors('files');

        $this->assertDatabaseCount('faqs', 0);
        $this->assertSame([], Storage::disk(FaqFile::DISK)->allFiles());
    }

    public function test_update_keeps_edits_adds_and_removes_files(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['files' => [
            ['title' => 'الف', 'upload' => UploadedFile::fake()->create('a.pdf', 100)],
            ['title' => 'ب', 'upload' => UploadedFile::fake()->create('b.zip', 2048)],
        ]]));
        $faq = Faq::with('files')->firstOrFail();
        [$a, $b] = $faq->files->all();

        $other = Faq::create($this->payload(['question' => 'سوال دیگر']));
        $foreign = $other->files()->create(['title' => 'مال سوال دیگر', 'name' => 'x.pdf', 'url' => 'https://example.com/x.pdf']);

        $this->actingAs($admin)->put(route('admin.faqs.update', $faq), $this->payload(['category' => 'tax', 'question' => 'سوال ویرایش‌شده', 'files' => [
            ['id' => $b->id, 'title' => 'ب جدید', 'size' => '۲ مگ'],          // می‌ماند، عنوان و حجم عوض می‌شود
            ['id' => $foreign->id, 'title' => 'دزدی'],                        // فایل سوال دیگر: نادیده گرفته می‌شود
            ['title' => 'ج', 'url' => 'https://example.com/c.exe'],          // لینک جدید
        ]]))->assertRedirect(route('admin.faqs.index'))->assertSessionHasNoErrors();

        $faq->refresh()->load('files');
        $this->assertSame('tax', $faq->category);
        $this->assertSame('سوال ویرایش‌شده', $faq->question);
        $this->assertSame(['ب جدید', 'ج'], $faq->files->pluck('title')->all());
        $this->assertSame('۲ مگ', $faq->files[0]->size);
        $this->assertSame($b->path, $faq->files[0]->path);

        // فایل حذف‌شده از دیسک هم پاک می‌شود؛ فایل سوال دیگر دست‌نخورده می‌ماند
        Storage::disk(FaqFile::DISK)->assertMissing($a->path);
        Storage::disk(FaqFile::DISK)->assertExists($b->path);
        $this->assertSame('مال سوال دیگر', $foreign->refresh()->title);
        $this->assertSame($other->id, $foreign->faq_id);
    }

    public function test_deleting_a_faq_removes_its_files_from_disk(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['files' => [['upload' => UploadedFile::fake()->create('a.pdf', 100)]]]));
        $faq = Faq::with('files')->firstOrFail();
        $path = $faq->files[0]->path;

        $this->actingAs($admin)->delete(route('admin.faqs.destroy', $faq))->assertRedirect(route('admin.faqs.index'));

        $this->assertDatabaseCount('faqs', 0);
        $this->assertDatabaseCount('faq_files', 0);
        Storage::disk(FaqFile::DISK)->assertMissing($path);
    }

    public function test_public_faq_page_reads_from_the_database(): void
    {
        $this->get(route('faq'))->assertOk()->assertSee('هنوز سوالی ثبت نشده است.');

        $faq = Faq::create($this->payload());
        $faq->files()->create(['title' => 'راهنمای نصب', 'name' => 'guide.pdf', 'size' => '۴۸۰ کیلوبایت', 'url' => 'https://example.com/guide.pdf']);

        $this->get(route('faq'))->assertOk()
            ->assertSee('چطور نصب کنم؟')
            ->assertSee('فایل نصبی را اجرا کنید.')
            ->assertSee('https://example.com/guide.pdf')
            ->assertDontSee('هنوز سوالی ثبت نشده است.');
    }
}
