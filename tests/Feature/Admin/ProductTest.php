<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** مدیریت محصولات: php artisan test --filter=ProductTest */
class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake(Product::ICON_DISK);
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

    /** یک PNG واقعی w×h (بدون نیاز به افزونه GD). */
    private function pngBytes(int $w = 128, int $h = 128): string
    {
        $raw = str_repeat("\x00".str_repeat("\xFF\x7A\x1A\xFF", $w), $h); // هر ردیف: بایت فیلتر + پیکسل‌های RGBA
        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $w, $h, 8, 6, 0, 0, 0))
            .$chunk('IDAT', gzcompress($raw))
            .$chunk('IEND', '');
    }

    private function png(int $w = 128, int $h = 128, string $name = 'icon.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $this->pngBytes($w, $h));
    }

    private function payload(array $extra = []): array
    {
        return array_merge(['code' => '1001', 'name' => 'سیگما پلاس', 'icon' => $this->png()], $extra);
    }

    public function test_guest_is_redirected_and_normal_user_is_forbidden(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));

        $user = $this->user();
        $this->actingAs($user)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.products.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('products', 0);
    }

    public function test_admin_sees_the_list_with_kpis(): void
    {
        Product::create(['code' => '1001', 'name' => 'سیگما پلاس', 'description' => 'مالی', 'is_public' => true]);
        Product::create(['code' => '2002', 'name' => 'باسکول', 'is_public' => false]);

        $this->actingAs($this->admin())->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('سیگما پلاس')
            ->assertSee('باسکول')
            ->assertSee('کلید: ۱۰۰۱', false)
            ->assertSee('۲ محصول')
            ->assertSee('۱ محصول');
    }

    public function test_product_is_created_with_the_manual_code_and_persian_digits_are_normalized(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload(['code' => '۱۲۳۴', 'name' => 'انبارداری', 'description' => 'کاردکس', 'is_public' => '1']))
            ->assertRedirect(route('admin.products.index'))->assertSessionHas('status');
        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload(['code' => '5678', 'name' => 'خزانه']))->assertSessionHasNoErrors();

        $first = Product::where('name', 'انبارداری')->firstOrFail();
        $second = Product::where('name', 'خزانه')->firstOrFail();

        $this->assertSame('1234', $first->code);
        $this->assertSame('5678', $second->code);
        $this->assertTrue($first->is_public);
        $this->assertFalse($second->is_public); // تیک «عمومی» نخورده = خصوصی
    }

    public function test_code_is_required_numeric_and_unique(): void
    {
        Product::create(['code' => '1001', 'name' => 'سیگما پلاس']);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload(['code' => '', 'name' => 'الف']))->assertSessionHasErrors('code');
        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload(['code' => 'abc', 'name' => 'ب']))->assertSessionHasErrors('code');
        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload(['code' => '123456789', 'name' => 'ج']))->assertSessionHasErrors('code');
        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload(['code' => '۱۰۰۱', 'name' => 'د']))->assertSessionHasErrors('code');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_name_is_required_and_unique(): void
    {
        Product::create(['code' => '1001', 'name' => 'سیگما پلاس']);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload(['code' => '2002', 'name' => '']))->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload(['code' => '2002', 'name' => 'سیگما پلاس']))->assertSessionHasErrors('name');
    }

    public function test_icon_png_is_required_and_stored_under_a_random_name(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.products.store'), ['code' => '1001', 'name' => 'بدون آیکن'])->assertSessionHasErrors('icon');
        $this->assertDatabaseCount('products', 0);

        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload(['icon' => $this->png(200, 200, 'my logo (final).png')]))
            ->assertSessionHasNoErrors();

        $product = Product::firstOrFail();
        $this->assertMatchesRegularExpression('#^products/[0-9a-f-]{36}\.png$#', $product->icon_path); // نام فایل کاربر ذخیره نمی‌شود
        Storage::disk(Product::ICON_DISK)->assertExists($product->icon_path);
        $this->assertStringEndsWith('/uploads/'.$product->icon_path, $product->icon_url);
    }

    public function test_icon_must_be_a_real_png_with_valid_size_and_dimensions(): void
    {
        $admin = $this->admin();
        $try = fn (UploadedFile $file, string $code) => $this->actingAs($admin)->post(route('admin.products.store'), $this->payload(['code' => $code, 'name' => "p{$code}", 'icon' => $file]));

        $try(UploadedFile::fake()->createWithContent('icon.png', 'این یک تصویر نیست'), '1001')->assertSessionHasErrors('icon');           // پسوند png ولی محتوا متن
        $try(UploadedFile::fake()->createWithContent('icon.png', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')), '1002')->assertSessionHasErrors('icon'); // محتوا GIF است نه PNG
        $try($this->png(32, 32), '1003')->assertSessionHasErrors('icon');                                                                   // خیلی کوچک
        $try($this->png(1500, 1500), '1004')->assertSessionHasErrors('icon');                                                               // خیلی بزرگ
        $try(UploadedFile::fake()->createWithContent('icon.png', $this->pngBytes().str_repeat('x', 600 * 1024)), '1005')->assertSessionHasErrors('icon'); // بیش از ۵۱۲ کیلوبایت

        $this->assertDatabaseCount('products', 0);
        $this->assertSame([], Storage::disk(Product::ICON_DISK)->allFiles());
    }

    public function test_update_keeps_the_icon_unless_a_new_one_is_sent_and_replaces_the_old_file(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload())->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $oldPath = $product->icon_path;

        // بدون فایل: آیکن فعلی می‌ماند
        $this->actingAs($admin)->put(route('admin.products.update', $product), ['code' => '1001', 'name' => 'سیگما پلاس', 'description' => 'جدید'])
            ->assertSessionHasNoErrors();
        $this->assertSame($oldPath, $product->fresh()->icon_path);

        // با فایل جدید: آیکن عوض و فایل قبلی پاک می‌شود
        $this->actingAs($admin)->put(route('admin.products.update', $product), ['code' => '1001', 'name' => 'سیگما پلاس', 'icon' => $this->png(256, 256)])
            ->assertSessionHasNoErrors();
        $newPath = $product->fresh()->icon_path;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk(Product::ICON_DISK)->assertMissing($oldPath);
        Storage::disk(Product::ICON_DISK)->assertExists($newPath);
    }

    public function test_product_without_an_icon_must_get_one_on_edit(): void
    {
        $legacy = Product::create(['code' => '1001', 'name' => 'قدیمی']); // icon_path خالی (قبل از این تغییر)

        $this->actingAs($this->admin())->put(route('admin.products.update', $legacy), ['code' => '1001', 'name' => 'قدیمی'])
            ->assertSessionHasErrors('icon');

        $this->actingAs($this->admin())->put(route('admin.products.update', $legacy), ['code' => '1001', 'name' => 'قدیمی', 'icon' => $this->png()])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($legacy->fresh()->icon_path);
    }

    public function test_update_allows_keeping_own_code_and_changing_it_to_a_free_one(): void
    {
        $product = Product::create(['code' => '1001', 'name' => 'سیگما پلاس', 'icon_path' => 'products/x.png', 'is_public' => true]);
        $other = Product::create(['code' => '2002', 'name' => 'باسکول', 'icon_path' => 'products/y.png']);
        $admin = $this->admin();

        // همان کلید و همان نام (متعلق به خودش) مجاز است
        $this->actingAs($admin)->put(route('admin.products.update', $product), ['code' => '1001', 'name' => 'سیگما پلاس', 'description' => 'جدید'])
            ->assertRedirect(route('admin.products.index'))->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertSame('جدید', $product->description);
        $this->assertFalse($product->is_public);

        // کلید محصول دیگر مجاز نیست
        $this->actingAs($admin)->put(route('admin.products.update', $product), ['code' => $other->code, 'name' => 'سیگما پلاس'])
            ->assertSessionHasErrors('code');
        $this->assertSame('1001', $product->fresh()->code);

        // کلید آزاد مجاز است
        $this->actingAs($admin)->put(route('admin.products.update', $product), ['code' => '3003', 'name' => 'سیگما پلاس'])
            ->assertSessionHasNoErrors();
        $this->assertSame('3003', $product->fresh()->code);
    }

    public function test_deleting_a_product_removes_its_icon_file(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload());
        $product = Product::firstOrFail();
        $path = $product->icon_path;
        Storage::disk(Product::ICON_DISK)->assertExists($path);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));

        $this->assertModelMissing($product);
        Storage::disk(Product::ICON_DISK)->assertMissing($path);
    }

    public function test_list_shows_the_product_icon_and_the_uploader(): void
    {
        $product = Product::create(['code' => '1001', 'name' => 'باسکول', 'icon_path' => 'products/abc.png']);

        $this->actingAs($this->admin())->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('آیکن محصول (PNG)')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('type="file" name="icon"', false)
            ->assertSee('/uploads/products/abc.png', false);
    }

    public function test_dialog_has_no_automatic_key_text(): void
    {
        $this->actingAs($this->admin())->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee('به‌صورت خودکار صادر می‌شود')
            ->assertSee('کلید محصول');
    }

    public function test_settings_page_has_no_demo_notice(): void
    {
        config(['panel.demo' => true]);
        $user = $this->user();

        $this->actingAs($user)->get(route('panel.settings'))->assertOk()->assertDontSee('نمایش داده‌های نمونه');
        $this->actingAs($user)->get(route('panel'))->assertOk()->assertSee('نمایش داده‌های نمونه');
    }
}
