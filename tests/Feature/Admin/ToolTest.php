<?php

namespace Tests\Feature\Admin;

use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** معرفی ابزار: php artisan test --filter=ToolTest */
class ToolTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake(Tool::DISK);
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
            'tags' => ['پشتیبانی از راه دور'], 'title' => 'نرم‌افزار AnyDesk', 'icon' => 'desktop_windows',
            'source' => 'link', 'url' => 'https://dl.example.com/anydesk.exe', 'show_public' => '1', 'show_portal' => '1',
        ], $extra);
    }

    public function test_guest_is_redirected_and_normal_user_is_forbidden(): void
    {
        $this->get(route('admin.tools.index'))->assertRedirect(route('login'));

        $user = $this->user();
        $this->actingAs($user)->get(route('admin.tools.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.tools.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('tools', 0);
    }

    public function test_admin_adds_a_tool_with_a_direct_link_and_it_appears_on_the_public_page(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.tools.store'), $this->payload())
            ->assertRedirect(route('admin.tools.index'))->assertSessionHasNoErrors();

        $tool = Tool::firstOrFail();
        $this->assertSame('link', $tool->source);
        $this->assertSame('orange', $tool->tone);
        $this->assertSame('دانلود ابزار', $tool->btn_label);

        $this->get(route('tools'))->assertOk()
            ->assertSee('نرم‌افزار AnyDesk')
            ->assertSee('https://dl.example.com/anydesk.exe')
            ->assertSee('پشتیبانی از راه دور (۱)');
        $this->actingAs($admin)->get(route('admin.tools.index'))->assertOk()->assertSee('لینک مستقیم');
    }

    public function test_tool_hidden_from_public_site_is_not_shown_there(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.tools.store'), $this->payload(['show_public' => null]));
        $tool = Tool::firstOrFail();
        $this->assertFalse($tool->show_public);
        $this->assertTrue($tool->show_portal);
        $this->get(route('tools'))->assertOk()->assertDontSee('نرم‌افزار AnyDesk');

        // دکمه‌ی «سایت عمومی» جدول دوباره نمایش را روشن می‌کند
        $this->actingAs($admin)->patch(route('admin.tools.toggle', $tool), ['field' => 'show_public'])->assertRedirect(route('admin.tools.index'));
        $this->get(route('tools'))->assertSee('نرم‌افزار AnyDesk');

        $this->actingAs($admin)->patch(route('admin.tools.toggle', $tool), ['field' => 'title'])->assertSessionHasErrors('field');
    }

    public function test_title_and_category_are_required_and_link_must_be_http(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.tools.store'), $this->payload(['title' => '', 'tags' => [], 'url' => 'javascript:alert(1)', 'icon' => 'nope']))
            ->assertSessionHasErrors(['title', 'tags', 'url', 'icon']);
        $this->assertDatabaseCount('tools', 0);
    }

    public function test_uploaded_file_is_stored_replaced_by_a_link_and_removed_on_delete(): void
    {
        $admin = $this->admin();
        $file = UploadedFile::fake()->create('AnyDesk Setup.exe', 200);
        $this->actingAs($admin)->post(route('admin.tools.store'), $this->payload(['source' => 'upload', 'url' => '', 'file' => $file]))
            ->assertSessionHasNoErrors();

        $tool = Tool::firstOrFail();
        $this->assertSame('upload', $tool->source);
        $this->assertSame('AnyDesk Setup.exe', $tool->file_name);
        $this->assertMatchesRegularExpression('#^tools/[0-9a-f-]{36}\.exe$#', $tool->file_path);
        Storage::disk(Tool::DISK)->assertExists($tool->file_path);
        $path = $tool->file_path;

        // ویرایش بدون فایل تازه: فایل فعلی می‌ماند
        $this->actingAs($admin)->put(route('admin.tools.update', $tool), $this->payload(['source' => 'upload', 'url' => '', 'title' => 'AnyDesk 9']));
        $this->assertSame($path, $tool->fresh()->file_path);
        $this->assertSame('AnyDesk 9', $tool->fresh()->title);

        // تغییر به لینک مستقیم: فایل قبلی از دیسک پاک می‌شود
        $this->actingAs($admin)->put(route('admin.tools.update', $tool), $this->payload());
        Storage::disk(Tool::DISK)->assertMissing($path);
        $this->assertSame('link', $tool->fresh()->source);

        $this->actingAs($admin)->delete(route('admin.tools.destroy', $tool))->assertRedirect(route('admin.tools.index'));
        $this->assertDatabaseCount('tools', 0);
        $this->assertDatabaseMissing('tags', ['scope' => 'tool']);
    }

    public function test_server_executable_files_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.tools.store'), $this->payload(['source' => 'upload', 'url' => '', 'file' => UploadedFile::fake()->create('shell.php', 1)]))
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('tools', 0);
        $this->assertSame([], Storage::disk(Tool::DISK)->allFiles());
    }
}
