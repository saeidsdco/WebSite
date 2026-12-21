<?php

namespace Tests\Feature\Admin;

use App\Models\Faq;
use App\Models\FaqFile;
use App\Models\Tag;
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
        return array_merge(['tags' => ['نصب و راه‌اندازی'], 'question' => 'چطور نصب کنم؟', 'answer' => 'فایل نصبی را اجرا کنید.'], $extra);
    }

    /** سوال مستقیم در دیتابیس (بدون فرم) */
    private function faq(array $extra = []): Faq
    {
        $data = $this->payload($extra);
        $faq = Faq::create(['question' => $data['question'], 'answer' => $data['answer']]);
        $faq->syncTags($data['tags']);

        return $faq;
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
        $faq = $this->faq();
        $faq->files()->create(['title' => 'راهنمای نصب', 'name' => 'guide.pdf', 'size' => '۴۸۰ کیلوبایت', 'url' => 'https://example.com/guide.pdf']);

        $this->actingAs($this->admin())->get(route('admin.faqs.index'))
            ->assertOk()
            ->assertSee('چطور نصب کنم؟')
            ->assertSee('نصب و راه‌اندازی')
            ->assertSee('راهنمای نصب')
            ->assertSee('۱ مورد');
    }

    public function test_question_answer_and_at_least_one_tag_are_required(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['question' => '']))->assertSessionHasErrors('question');
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['answer' => '']))->assertSessionHasErrors('answer');
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['tags' => []]))->assertSessionHasErrors('tags');
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['tags' => ['   ']]))->assertSessionHasErrors('tags.0');
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['tags' => [str_repeat('ن', Tag::MAX_LENGTH + 1)]]))->assertSessionHasErrors('tags.0');
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['tags' => array_map(fn ($i) => 'گروه '.$i, range(1, Tag::MAX_PER_ITEM + 1))]))->assertSessionHasErrors('tags');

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

    public function test_large_uploads_are_accepted_without_a_size_limit(): void
    {
        $this->actingAs($this->admin())->post(route('admin.faqs.store'), $this->payload(['files' => [['upload' => UploadedFile::fake()->create('setup.zip', 30 * 1024)]]]))
            ->assertSessionHasNoErrors();

        $this->assertSame('setup.zip', Faq::firstOrFail()->files()->firstOrFail()->name);
    }

    public function test_server_side_scripts_and_bad_links_are_rejected(): void
    {
        $admin = $this->admin();

        foreach (['shell.php', 'shell.phtml', '.htaccess', 'page.html', 'noext'] as $name) {
            $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['files' => [['upload' => UploadedFile::fake()->create($name, 5)]]]))
                ->assertSessionHasErrors('files.0.upload');
        }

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

        $other = $this->faq(['question' => 'سوال دیگر']);
        $foreign = $other->files()->create(['title' => 'مال سوال دیگر', 'name' => 'x.pdf', 'url' => 'https://example.com/x.pdf']);

        $this->actingAs($admin)->put(route('admin.faqs.update', $faq), $this->payload(['tags' => ['سامانه مودیان'], 'question' => 'سوال ویرایش‌شده', 'files' => [
            ['id' => $b->id, 'title' => 'ب جدید', 'size' => '۲ مگ'],          // می‌ماند، عنوان و حجم عوض می‌شود
            ['id' => $foreign->id, 'title' => 'دزدی'],                        // فایل سوال دیگر: نادیده گرفته می‌شود
            ['title' => 'ج', 'url' => 'https://example.com/c.exe'],          // لینک جدید
        ]]))->assertRedirect(route('admin.faqs.index'))->assertSessionHasNoErrors();

        $faq->refresh()->load('files');
        $this->assertSame(['سامانه مودیان'], $faq->tags->pluck('name')->all());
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

        $faq = $this->faq();
        $faq->files()->create(['title' => 'راهنمای نصب', 'name' => 'guide.pdf', 'size' => '۴۸۰ کیلوبایت', 'url' => 'https://example.com/guide.pdf']);

        $this->get(route('faq'))->assertOk()
            ->assertSee('چطور نصب کنم؟')
            ->assertSee('فایل نصبی را اجرا کنید.')
            ->assertSee('https://example.com/guide.pdf')
            ->assertDontSee('هنوز سوالی ثبت نشده است.');
    }

    public function test_a_faq_can_be_in_several_tags_and_existing_tags_are_reused(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['tags' => ['نصب', 'شبکه', ' نصب ']]))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['question' => 'سوال دوم', 'tags' => ['شبکه', 'لایسنس']]))->assertSessionHasNoErrors();

        // «نصب» تکراری یک‌بار حساب می‌شود و «شبکه» بین دو سوال مشترک است
        $this->assertSame(['شبکه', 'لایسنس', 'نصب'], Tag::where('scope', 'faq')->orderBy('name')->pluck('name')->all());
        [$second, $first] = Faq::with('tags')->orderByDesc('id')->get()->all();
        $this->assertSame(['شبکه', 'نصب'], $first->tags->pluck('name')->all());
        $this->assertSame(['شبکه', 'لایسنس'], $second->tags->pluck('name')->all());
        $this->assertDatabaseCount('taggables', 4);
    }

    public function test_unused_tags_are_removed_and_other_sections_tags_are_untouched(): void
    {
        $admin = $this->admin();
        // تگ هم‌نام در بخشی دیگر (مثلاً ابزارها): نه استفاده می‌شود و نه پاک
        $toolTag = Tag::create(['scope' => 'tool', 'name' => 'نصب']);

        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['tags' => ['نصب', 'شبکه']]));
        $faq = Faq::firstOrFail();
        $this->assertNotContains($toolTag->id, $faq->tags->pluck('id')->all());

        $this->actingAs($admin)->put(route('admin.faqs.update', $faq), $this->payload(['tags' => ['شبکه']]))->assertSessionHasNoErrors();
        $this->assertSame(['شبکه'], Tag::where('scope', 'faq')->pluck('name')->all());

        $this->actingAs($admin)->delete(route('admin.faqs.destroy', $faq));
        $this->assertDatabaseCount('taggables', 0);
        $this->assertSame(['نصب'], Tag::pluck('name')->all());
        $this->assertSame('tool', Tag::firstOrFail()->scope);
    }

    public function test_public_page_filters_by_tag_and_a_faq_shows_under_each_of_its_tags(): void
    {
        $both = $this->faq(['question' => 'سوال دوگروهی', 'tags' => ['نصب', 'شبکه']]);
        $this->faq(['question' => 'سوال تک‌گروهی', 'tags' => ['شبکه']]);
        $ids = Tag::pluck('id', 'name');

        $this->get(route('faq'))->assertOk()
            ->assertSee('همه سوالات (۲)')
            ->assertSee('شبکه (۲)')
            ->assertSee('نصب (۱)')
            ->assertSee('data-filter-value="'.$ids['نصب'].'"', false)
            ->assertSee('data-filter-category="'.$both->tags->pluck('id')->implode(' ').'"', false)
            ->assertSee('data-filter-category="'.$ids['شبکه'].'"', false);
    }

    public function test_answer_keeps_bold_and_color_and_drops_everything_else(): void
    {
        $admin = $this->admin();
        $answer = '<div>پورت <b onclick="alert(1)">۱۴۳۳</b> را <font color="#b83e00">باز</font> کنید.</div><script>alert(1)</script><a href="https://example.com">لینک</a>';

        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['answer' => $answer]))->assertSessionHasNoErrors();

        $faq = Faq::firstOrFail();
        $this->assertSame('<p>پورت <strong>۱۴۳۳</strong> را <span style="color:#b83e00">باز</span> کنید.</p><a href="https://example.com" target="_blank" rel="noopener noreferrer">لینک</a>', $faq->answer);

        // صفحه‌ی عمومی قالب را نشان می‌دهد و متن جستجو بدون تگ است
        $this->get(route('faq'))->assertOk()
            ->assertSee('پورت <strong>۱۴۳۳</strong> را <span style="color:#b83e00">باز</span> کنید.', false)
            ->assertSee('پورت ۱۴۳۳ را باز کنید. لینک')
            ->assertDontSee('alert(1)', false);

        // فرم ویرایش همان HTML را (escape‌شده در data-field-answer) می‌گیرد
        $this->actingAs($admin)->get(route('admin.faqs.index'))->assertOk()
            ->assertSee('data-field-answer="'.e($faq->answer).'"', false);
    }

    public function test_answer_with_only_formatting_or_too_long_text_is_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['answer' => '<b> </b><br><div><br></div>']))->assertSessionHasErrors('answer');
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['answer' => '<b>'.str_repeat('ن', 5001).'</b>']))->assertSessionHasErrors('answer');
        $this->assertDatabaseCount('faqs', 0);

        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['answer' => '<b>'.str_repeat('ن', 5000).'</b>']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('faqs', 1);
    }

    public function test_old_plain_text_answer_is_shown_escaped_on_the_public_page(): void
    {
        $this->faq(['answer' => 'اگر a < b بود <script>alert(1)</script> تمام']);

        $this->get(route('faq'))->assertOk()
            ->assertSee('اگر a &lt; b بود  تمام', false)
            ->assertDontSee('<script>alert(1)', false);
    }

    public function test_shared_editor_upload_requires_admin_and_valid_images(): void
    {
        $url = route('admin.editor.images');
        $this->postJson($url)->assertUnauthorized();
        $this->actingAs($this->user())->postJson($url)->assertForbidden();
        $this->actingAs($this->admin())->postJson($url, ['image' => UploadedFile::fake()->image('photo.png', 50, 50)])
            ->assertCreated()->assertJsonStructure(['url']);
        $this->assertCount(1, Storage::disk('uploads')->allFiles('rich-editor'));
        $this->postJson($url, ['image' => UploadedFile::fake()->create('bad.svg', 2, 'image/svg+xml')])->assertUnprocessable();
        $this->postJson($url, ['image' => UploadedFile::fake()->image('big.png')->size(5121)])->assertUnprocessable();
        $this->postJson($url, ['image' => UploadedFile::fake()->image('wide.png', 4097, 1)])->assertUnprocessable();
    }

    public function test_full_editor_content_is_stored_on_create_and_update_and_displayed(): void
    {
        $admin = $this->admin();
        $html = '<h2>راهنما</h2><p><em>متن</em> <u>زیرخط</u> <mark style="background-color:#fef08a">مهم</mark></p><ul><li>اول</li></ul><blockquote><p>نکته</p></blockquote><table><tbody><tr><td style="background-color:#dbeafe">سلول</td></tr></tbody></table><pre><code class="language-sql">SELECT * FROM users;</code></pre>';
        $this->actingAs($admin)->post(route('admin.faqs.store'), $this->payload(['answer' => $html]))->assertSessionHasNoErrors();
        $faq = Faq::firstOrFail();
        // پاک‌ساز زبان بلوک کد را روی <pre> هم می‌گذارد (برچسب نام زبان)
        $stored = str_replace('<pre>', '<pre data-language="sql">', $html);
        $this->assertSame($stored, $faq->answer);
        $this->actingAs($admin)->put(route('admin.faqs.update', $faq), $this->payload(['answer' => $html]))->assertSessionHasNoErrors();
        $this->assertSame($stored, $faq->fresh()->answer);
        $this->get(route('faq'))->assertOk()->assertSee($stored, false);
    }
}
