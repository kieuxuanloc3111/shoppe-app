<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Upload ảnh cho trình soạn thảo: admin (web) + seller (API). Thay CKFinder.
class EditorUploadTest extends TestCase
{
    use RefreshDatabase;

    private array $created = [];

    protected function tearDown(): void
    {
        foreach ($this->created as $path) {
            File::delete(public_path($path));
        }
        parent::tearDown();
    }

    private function assertStored($res): void
    {
        $res->assertCreated()->assertJsonStructure(['path', 'url']);
        $path = $res->json('path');
        $this->created[] = $path;

        $this->assertMatchesRegularExpression('#^uploads/editor/\d{4}/\d{2}/[0-9a-f-]{36}\.(jpg|jpeg|png)$#', $path);
        $this->assertFileExists(public_path($path));
        $this->assertStringEndsWith($path, $res->json('url'));
    }

    private function seller(): User
    {
        $u = User::factory()->create();
        Shop::create(['user_id' => $u->id, 'name' => 'S', 'slug' => 's-' . $u->id, 'status' => 'active']);
        return $u;
    }

    public function test_admin_upload_anh_thanh_cong_ten_file_khong_lay_tu_client(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $res = $this->actingAs($admin)->postJson(route('admin.upload.image'), [
            'image' => UploadedFile::fake()->image('../../evil name.png', 40, 40),
        ]);

        $this->assertStored($res);
        $this->assertStringNotContainsString('evil', $res->json('path'));
    }

    public function test_admin_upload_tu_choi_file_khong_phai_anh(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->postJson(route('admin.upload.image'), [
            'image' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ])->assertStatus(422)->assertJsonValidationErrors('image');

        $this->actingAs($admin)->postJson(route('admin.upload.image'), [])
            ->assertStatus(422)->assertJsonValidationErrors('image');
    }

    public function test_admin_upload_tu_choi_anh_qua_5mb(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->postJson(route('admin.upload.image'), [
            'image' => UploadedFile::fake()->image('big.jpg')->size(6000),
        ])->assertStatus(422)->assertJsonValidationErrors('image');
    }

    public function test_user_thuong_va_khach_khong_upload_duoc_qua_admin(): void
    {
        $file = fn () => ['image' => UploadedFile::fake()->image('a.png')];

        $this->actingAs(User::factory()->create())
            ->postJson(route('admin.upload.image'), $file())->assertForbidden();

        auth()->logout();
        $this->postJson(route('admin.upload.image'), $file())->assertUnauthorized();
    }

    public function test_seller_upload_qua_api(): void
    {
        Sanctum::actingAs($this->seller());

        $this->assertStored($this->postJson('/api/v1/uploads/image', [
            'image' => UploadedFile::fake()->image('mo-ta.jpg', 60, 40),
        ]));
    }

    public function test_api_chan_khach_va_nguoi_chua_co_shop(): void
    {
        $file = ['image' => UploadedFile::fake()->image('a.png')];

        $this->postJson('/api/v1/uploads/image', $file)->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/uploads/image', $file)->assertForbidden();
    }
}
