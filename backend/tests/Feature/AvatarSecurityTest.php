<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Avatar: không được ghi file theo đuôi client khai (từng cho phép tạo file .php công khai khi đăng ký)
class AvatarSecurityTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;
    private array $before;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = public_path('uploads/avatars');
        $this->before = $this->files();
    }

    protected function tearDown(): void
    {
        File::delete(array_map(fn ($f) => "$this->dir/$f", array_diff($this->files(), $this->before)));
        parent::tearDown();
    }

    private function files(): array
    {
        return is_dir($this->dir) ? array_values(array_diff(scandir($this->dir), ['.', '..'])) : [];
    }

    private function png(int $w = 20, int $h = 20): string
    {
        $im = imagecreatetruecolor($w, $h);
        ob_start();
        imagepng($im);
        return ob_get_clean();
    }

    private function url(string $mime, string $binary): string
    {
        return "data:$mime;base64," . base64_encode($binary);
    }

    private function update(User $u, string $avatar)
    {
        Sanctum::actingAs($u);
        return $this->postJson("/api/v1/user/update/{$u->id}", ['name' => $u->name, 'email' => $u->email, 'avatar' => $avatar]);
    }

    public function test_dang_ky_khong_ghi_file_tu_avatar(): void
    {
        $this->postJson('/api/v1/register', [
            'name' => 'A', 'email' => 'a@a.vn', 'password' => '123456', 'phone' => '09', 'address' => 'HN',
            'avatar' => $this->url('image/php', '<?php echo 1;'),
        ])->assertOk();

        $this->assertNull(User::where('email', 'a@a.vn')->value('avatar'));
        $this->assertSame($this->before, $this->files());
    }

    public function test_ho_so_luu_anh_that_va_xoa_anh_cu(): void
    {
        $u = User::factory()->create();

        $this->update($u, $this->url('image/png', $this->png()))->assertOk();
        $first = $u->fresh()->avatar;
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.png$/', $first);
        $this->assertSame([200, 200], array_slice(getimagesize("$this->dir/$first"), 0, 2));

        $this->update($u->fresh(), $this->url('image/png', $this->png()))->assertOk();
        $this->assertFileDoesNotExist("$this->dir/$first");
        $this->assertFileExists("$this->dir/" . $u->fresh()->avatar);
    }

    public function test_duoi_file_theo_noi_dung_khong_theo_khai_bao(): void
    {
        $u = User::factory()->create();

        // ảnh thật nhưng khai là php, kèm mã php ở cuối → lưu .png, mã bị bỏ
        $this->update($u, $this->url('image/php', $this->png() . '<?php system($_GET[0]);'))->assertOk();

        $name = $u->fresh()->avatar;
        $this->assertStringEndsWith('.png', $name);
        $this->assertStringNotContainsString('<?php', file_get_contents("$this->dir/$name"));
    }

    public function test_tu_choi_du_lieu_khong_phai_anh_va_giu_avatar_cu(): void
    {
        $u = User::factory()->create();
        $this->update($u, $this->url('image/png', $this->png()))->assertOk();
        $old = $u->fresh()->avatar;
        $files = $this->files();

        foreach ([
            $this->url('image/php', '<?php echo 1;'),
            $this->url('image/svg+xml', '<svg onload="alert(1)"/>'),
            'data:image/png;base64,@@@',
            'khong-phai-anh',
            $this->url('image/png', substr($this->png(), 0, 40)), // ảnh cụt
        ] as $bad) {
            $this->update($u->fresh(), $bad)->assertStatus(422)->assertJsonValidationErrors('avatar');
        }

        $this->assertSame($old, $u->fresh()->avatar);
        $this->assertSame($files, $this->files());
    }

    public function test_tu_choi_anh_kich_thuoc_khong_lo(): void
    {
        // sửa header PNG thành 30000x30000: file nhỏ nhưng bung ra ~3,6 GB RAM
        $bomb = substr_replace($this->png(), pack('NN', 30000, 30000), 16, 8);

        $this->update(User::factory()->create(), $this->url('image/png', $bomb))
            ->assertStatus(422)->assertJsonValidationErrors('avatar');
    }
}
