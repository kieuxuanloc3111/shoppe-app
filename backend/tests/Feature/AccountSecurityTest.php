<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit 2026-12-14 — mục 6 (khóa tài khoản không có tác dụng) + mục 9 (login không giới hạn,
 * token vĩnh viễn). Dùng token Bearer thật (không Sanctum::actingAs) để đi qua đúng lớp xác thực.
 */
class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $email, string $password = 'password')
    {
        return $this->postJson('/api/v1/login', ['email' => $email, 'password' => $password]);
    }

    private function me(string $token)
    {
        $this->app['auth']->forgetGuards(); // không dùng user đã cache từ request trước trong cùng test
        return $this->withToken($token)->getJson('/api/v1/me');
    }

    /* ===== 6. tài khoản bị khóa ===== */

    public function test_dang_nhap_dung_mat_khau_duoc_cap_token(): void
    {
        $u = User::factory()->create();
        $this->login($u->email)->assertOk()->assertJsonStructure(['token']);
    }

    public function test_sai_mat_khau_khong_cap_token(): void
    {
        $u = User::factory()->create();
        $this->login($u->email, 'sai-mat-khau')->assertJsonMissing(['token'])->assertJsonPath('response', 'error');
        $this->login('khong-ton-tai@test.com')->assertJsonMissing(['token']);
    }

    public function test_tai_khoan_bi_khoa_khong_dang_nhap_duoc(): void
    {
        $u = User::factory()->create(['status' => 'banned']);
        $this->login($u->email)->assertStatus(403)->assertJsonMissing(['token']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_khong_dang_nhap_qua_api(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->login($admin->email)->assertJsonMissing(['token']);
    }

    public function test_token_cu_cua_tai_khoan_bi_khoa_bi_tu_choi(): void
    {
        $u = User::factory()->create();
        $token = $u->createToken('t')->plainTextToken;
        $this->me($token)->assertOk();

        $u->update(['status' => 'banned']); // khóa trực tiếp trong DB (không qua màn admin)

        $this->me($token)->assertStatus(401);
    }

    public function test_admin_khoa_user_thu_hoi_moi_token(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $u = User::factory()->create();
        $u->createToken('may-1');
        $u->createToken('may-2');

        $this->actingAs($admin)->put(route('admin.user.update', $u->id), [
            'name' => $u->name, 'email' => $u->email, 'role' => 'user', 'status' => 'banned',
        ])->assertRedirect(route('admin.user.index'));

        $this->assertSame(0, $u->tokens()->count());
    }

    public function test_admin_sua_user_khong_khoa_thi_giu_token(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $u = User::factory()->create();
        $u->createToken('may-1');

        $this->actingAs($admin)->put(route('admin.user.update', $u->id), [
            'name' => 'Tên mới', 'email' => $u->email, 'role' => 'user', 'status' => 'active',
        ]);

        $this->assertSame(1, $u->tokens()->count());
    }

    public function test_admin_bi_khoa_khi_dang_dang_nhap_bi_da_ra(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'banned']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_bi_khoa_khong_dang_nhap_trang_admin_duoc(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'banned']);
        $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_dang_hoat_dong_van_vao_duoc(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    /* ===== 9. giới hạn đăng nhập + token hết hạn ===== */

    public function test_dang_nhap_qua_5_lan_mot_phut_bi_chan(): void
    {
        $u = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->login($u->email, 'sai-mat-khau')->assertOk();
        }
        // lần 6: bị chặn kể cả khi mật khẩu đúng
        $this->login($u->email)->assertStatus(429);

        $this->travel(61)->seconds();
        $this->login($u->email)->assertOk()->assertJsonStructure(['token']);
    }

    public function test_token_het_han_sau_30_ngay(): void
    {
        $u = User::factory()->create();
        $token = $u->createToken('t')->plainTextToken;

        $this->travel(29)->days();
        $this->me($token)->assertOk();

        $this->travel(2)->days();
        $this->me($token)->assertStatus(401);
    }
}
