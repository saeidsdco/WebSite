<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ReleaseFile;
use App\Models\ReleaseUpdate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** انتشار نسخه‌ها: php artisan test --filter=ReleaseTest */
class ReleaseTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake(ReleaseFile::DISK);
        Storage::fake(Product::ICON_DISK);
        $this->product = Product::create(['code' => '101', 'name' => 'سیگما پلاس', 'is_public' => true]);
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

    private function zip(string $name = 'SigmaPlus_Setup.zip'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 2048, 'application/zip');
    }

    private function payload(array $extra = []): array
    {
        return array_merge(['version' => '۴.۱۲', 'group_no' => '0', 'description' => 'نسخه کامل نصبی', 'file' => $this->zip()], $extra);
    }

    private function addFile(User $admin, array $extra = []): ReleaseFile
    {
        $this->actingAs($admin)->post(route('admin.releases.files.store', $this->product), $this->payload($extra))->assertSessionHasNoErrors();

        return ReleaseFile::latest('id')->firstOrFail();
    }

    public function test_guest_is_redirected_and_normal_user_cannot_see_or_download_releases(): void
    {
        $file = $this->addFile($this->admin());
        auth()->logout();

        $this->get(route('admin.releases.index'))->assertRedirect(route('login'));

        $user = $this->user();
        $this->actingAs($user)->get(route('admin.releases.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.releases.files.download', $file))->assertForbidden();
        $this->actingAs($user)->post(route('admin.releases.files.store', $this->product), $this->payload(['version' => '5.0']))->assertForbidden();
        $this->assertDatabaseCount('release_files', 1);
    }

    public function test_admin_publishes_an_install_file_kept_off_the_public_folder(): void
    {
        $admin = $this->admin();
        $file = $this->addFile($admin);

        $this->assertSame('4.12', $file->version);
        $this->assertSame('SigmaPlus_Setup.zip', $file->file_name);
        Storage::disk('local')->assertExists($file->file_path);
        $this->assertSame('local', ReleaseFile::DISK);

        $this->actingAs($admin)->get(route('admin.releases.index'))->assertOk()->assertSee('سیگما پلاس')->assertSee('۴.۱۲')->assertSee('۱ فایل نصبی');
        $this->actingAs($admin)->get(route('admin.releases.files', $this->product))->assertOk()->assertSee('SigmaPlus_Setup.zip')->assertSee('عمومی');
        $this->actingAs($admin)->get(route('admin.releases.files.download', $file))->assertOk()->assertDownload('SigmaPlus_Setup.zip');
    }

    public function test_install_file_needs_a_zip_a_valid_version_and_a_new_version_per_group(): void
    {
        $admin = $this->admin();
        $store = route('admin.releases.files.store', $this->product);

        $this->actingAs($admin)->post($store, $this->payload(['file' => UploadedFile::fake()->create('setup.exe', 100)]))->assertSessionHasErrors('file');
        $this->actingAs($admin)->post($store, $this->payload(['file' => null]))->assertSessionHasErrors('file');
        $this->actingAs($admin)->post($store, $this->payload(['version' => 'v4']))->assertSessionHasErrors('version');
        $this->actingAs($admin)->post($store, $this->payload(['group_no' => '21']))->assertSessionHasErrors('group_no');
        $this->assertDatabaseCount('release_files', 0);

        $this->addFile($admin);
        $this->actingAs($admin)->post($store, $this->payload())->assertSessionHasErrors('version');
        // همان نسخه برای گروه دیگر مجاز است
        $this->actingAs($admin)->post($store, $this->payload(['group_no' => '1']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('release_files', 2);
    }

    public function test_editing_keeps_the_file_unless_a_new_zip_is_chosen(): void
    {
        $admin = $this->admin();
        $file = $this->addFile($admin);
        $oldPath = $file->file_path;

        $this->actingAs($admin)->put(route('admin.releases.files.update', $file), ['version' => '4.13', 'group_no' => '2', 'description' => 'اصلاحیه'])
            ->assertRedirect(route('admin.releases.files', $this->product))->assertSessionHasNoErrors();
        $file->refresh();
        $this->assertSame(['4.13', 2, $oldPath], [$file->version, $file->group_no, $file->file_path]);

        $this->actingAs($admin)->put(route('admin.releases.files.update', $file), ['version' => '4.13', 'group_no' => '2', 'description' => 'اصلاحیه', 'file' => $this->zip('new.zip')])
            ->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($file->fresh()->file_path);
        $this->assertSame('new.zip', $file->fresh()->file_name);
    }

    public function test_updates_set_the_latest_version_and_are_removed_with_their_install_file(): void
    {
        $admin = $this->admin();
        $file = $this->addFile($admin);
        $store = route('admin.releases.updates.store', $file);

        $this->actingAs($admin)->post($store, ['version' => '4/14', 'is_required' => '1', 'description' => 'ساختار جدید مودیان', 'file' => $this->zip('Update_4.14.zip')])
            ->assertRedirect(route('admin.releases.updates', $file))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post($store, ['version' => '4.14', 'description' => 'تکراری', 'file' => $this->zip()])->assertSessionHasErrors('version');

        $update = ReleaseUpdate::firstOrFail();
        $this->assertSame('4.14', $update->version);
        $this->assertTrue($update->is_required);
        $this->actingAs($admin)->get(route('admin.releases.updates', $file))->assertOk()->assertSee('Update_4.14.zip')->assertSee('ضروری');
        $this->actingAs($admin)->get(route('admin.releases.index'))->assertSee('۴.۱۴');
        $this->actingAs($admin)->get(route('admin.releases.updates.download', $update))->assertOk()->assertDownload('Update_4.14.zip');

        $this->actingAs($admin)->delete(route('admin.releases.files.destroy', $file))->assertRedirect(route('admin.releases.files', $this->product));
        $this->assertDatabaseCount('release_updates', 0);
        Storage::disk('local')->assertMissing($file->file_path);
        Storage::disk('local')->assertMissing($update->file_path);
    }

    public function test_deleting_a_product_removes_its_release_files_from_storage(): void
    {
        $file = $this->addFile($this->admin());
        $this->product->delete();

        $this->assertDatabaseCount('release_files', 0);
        Storage::disk('local')->assertMissing($file->file_path);
    }
}
