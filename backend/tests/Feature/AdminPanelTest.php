<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductImage;
use App\Models\ProductOption;
use App\Models\Products;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\ShopOrderFee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Admin blade: mọi màn render được + hành vi mới (duyệt shop, ẩn/xóa sản phẩm, chặn xóa danh mục/brand...).
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Quản Trị']);
    }

    private function shop(string $status = 'active', ?User $owner = null): Shop
    {
        $owner ??= User::factory()->create();
        return Shop::create(['user_id' => $owner->id, 'name' => 'Shop ' . uniqid(), 'slug' => 's' . uniqid(), 'status' => $status]);
    }

    private function product(array $attrs = []): Products
    {
        $p = Products::create($attrs + [
            'shop_id'     => $this->shop()->id,
            'category_id' => Category::create(['name' => 'Cat ' . uniqid(), 'commission_rate' => 4.5])->id,
            'brand_id'    => Brand::create(['name' => 'Brand ' . uniqid()])->id,
            'name'        => 'Áo thun ' . uniqid(),
            'description' => 'Mô tả',
        ]);
        ProductVariant::create(['product_id' => $p->id, 'sku' => 'SKU1', 'price' => 150000, 'stock' => 5, 'option_values' => ['Màu' => 'Đỏ']]);
        ProductVariant::create(['product_id' => $p->id, 'price' => 250000, 'stock' => 0]);
        ProductImage::create(['product_id' => $p->id, 'url' => 'a.jpg', 'sort_order' => 1]);
        ProductOption::create(['product_id' => $p->id, 'name' => 'Màu', 'values' => ['Đỏ']]);
        return $p;
    }

    private function order(): Order
    {
        $p = $this->product();
        $order = Order::create(['buyer_id' => User::factory()->create()->id, 'receiver_name' => 'Người Nhận', 'receiver_phone' => '0901234567',
            'receiver_address' => 'Hà Nội', 'grand_total' => 300000, 'payment_method' => 'vnpay', 'payment_status' => 'paid']);
        $so = ShopOrder::create(['order_id' => $order->id, 'shop_id' => $p->shop_id, 'subtotal' => 300000, 'status' => 'shipping']);
        OrderItem::create(['shop_order_id' => $so->id, 'product_id' => $p->id, 'variant_id' => $p->variants->first()->id,
            'name' => $p->name, 'unit_price' => 150000, 'qty' => 2, 'line_total' => 300000]);
        ShopOrderFee::create(['shop_order_id' => $so->id, 'commission' => 13500, 'payment_fee' => 15000, 'tech_fee' => 15000,
            'infra_fee' => 3000, 'platform_total' => 46500, 'seller_earning' => 253500]);
        Payment::create(['order_id' => $order->id, 'gateway' => 'vnpay', 'amount' => 300000, 'gateway_txn_id' => 'TX1', 'status' => 'success']);
        return $order;
    }

    /* ---------- every GET screen renders ---------- */

    public function test_moi_man_admin_render_200_khi_co_du_lieu(): void
    {
        $order = $this->order();
        $product = Products::first();
        $child = Category::create(['name' => 'Con', 'parent_id' => $product->category_id]);
        $this->shop('pending');
        Blog::create(['title' => 'Bài 1', 'description' => '<p>Nội dung</p>']);
        $country = Country::create(['name' => 'Việt Nam']);

        $urls = [
            route('admin.dashboard'), route('admin.profile'),
            route('admin.user.index'), route('admin.user.index', ['q' => 'a', 'role' => 'user', 'status' => 'active']),
            route('admin.user.edit', $this->admin->id),
            route('admin.shop.index'), route('admin.shop.index', ['status' => 'pending', 'q' => 'Shop']),
            route('admin.product.index'), route('admin.product.index', ['q' => 'Áo', 'shop_id' => $product->shop_id, 'category_id' => $product->category_id, 'active' => '1']),
            route('admin.product.show', $product->id),
            route('admin.order.index'), route('admin.order.index', ['q' => (string) $order->id, 'status' => 'shipping', 'payment_status' => 'paid']),
            route('admin.order.show', $order->id),
            route('admin.category.index'), route('admin.category.create'), route('admin.category.edit', $child->id),
            route('admin.brand.index'), route('admin.brand.create'), route('admin.brand.edit', $product->brand_id),
            route('admin.country.index'), route('admin.country.create'), route('admin.country.edit', $country->id),
            route('admin.blog.index'), route('admin.blog.create'), route('admin.blog.edit', Blog::first()->id),
        ];

        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('kieuxuanloc 2026');
        }
    }

    public function test_moi_man_danh_sach_render_khi_rong(): void
    {
        foreach (['dashboard', 'user.index', 'shop.index', 'product.index', 'order.index', 'category.index', 'brand.index', 'country.index', 'blog.index'] as $name) {
            $this->actingAs($this->admin)->get(route("admin.$name"))->assertOk();
        }
    }

    public function test_dashboard_hien_so_lieu_that_va_shop_cho_duyet(): void
    {
        $order = $this->order();
        $pending = $this->shop('pending');

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($pending->name)
            ->assertSee('#' . $order->id)
            ->assertSee('300.000 ₫');
    }

    public function test_trang_dang_nhap_render(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Đăng nhập');
    }

    public function test_chi_tiet_san_pham_hien_variant_va_anh(): void
    {
        $p = $this->product();

        $this->actingAs($this->admin)->get(route('admin.product.show', $p->id))
            ->assertOk()
            ->assertSee('Màu: Đỏ')
            ->assertSee('150.000 ₫')
            ->assertSee('Hết hàng')
            ->assertSee('upload/product/a.jpg');
    }

    public function test_chi_tiet_don_hien_item_va_phi(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin)->get(route('admin.order.show', $order->id))
            ->assertOk()
            ->assertSee('253.500 ₫')
            ->assertSee('TX1')
            ->assertSee('Người Nhận');
    }

    /* ---------- auth ---------- */

    public function test_khach_bi_chuyen_ve_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_user_thuong_bi_403_o_moi_hanh_dong(): void
    {
        $user = User::factory()->create();
        $shop = $this->shop('pending');
        $p = $this->product();
        $order = $this->order();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.shop.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.order.show', $order->id))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.shop.approve', $shop->id))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.shop.suspend', $shop->id))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.product.toggle', $p->id))->assertForbidden();
        $this->actingAs($user)->delete(route('admin.product.delete', $p->id))->assertForbidden();

        $this->assertSame('pending', $shop->fresh()->status);
        $this->assertTrue($p->fresh()->is_active);
        $this->assertNotSoftDeleted($p);
    }

    /* ---------- shops ---------- */

    public function test_duyet_shop_pending_thanh_active(): void
    {
        $shop = $this->shop('pending');

        $this->actingAs($this->admin)->from(route('admin.shop.index'))
            ->patch(route('admin.shop.approve', $shop->id))
            ->assertRedirect(route('admin.shop.index'))
            ->assertSessionHas('success');

        $this->assertSame('active', $shop->fresh()->status);
    }

    public function test_mo_lai_shop_bi_tam_khoa(): void
    {
        $shop = $this->shop('suspended');
        $this->actingAs($this->admin)->patch(route('admin.shop.approve', $shop->id))->assertSessionHas('success');
        $this->assertSame('active', $shop->fresh()->status);
    }

    public function test_duyet_shop_da_active_bao_loi_khong_doi(): void
    {
        $shop = $this->shop('active');
        $this->actingAs($this->admin)->patch(route('admin.shop.approve', $shop->id))->assertSessionHas('error');
        $this->assertSame('active', $shop->fresh()->status);
    }

    public function test_tam_khoa_shop(): void
    {
        $shop = $this->shop('active');
        $this->actingAs($this->admin)->patch(route('admin.shop.suspend', $shop->id))->assertSessionHas('success');
        $this->assertSame('suspended', $shop->fresh()->status);
    }

    public function test_tam_khoa_shop_da_khoa_bao_loi(): void
    {
        $shop = $this->shop('suspended');
        $this->actingAs($this->admin)->patch(route('admin.shop.suspend', $shop->id))->assertSessionHas('error');
        $this->assertSame('suspended', $shop->fresh()->status);
    }

    public function test_shop_khong_ton_tai_404(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.shop.approve', 999))->assertNotFound();
        $this->actingAs($this->admin)->patch(route('admin.shop.suspend', 999))->assertNotFound();
    }

    public function test_loc_shop_theo_trang_thai(): void
    {
        $pending = $this->shop('pending');
        $active = $this->shop('active');

        $this->actingAs($this->admin)->get(route('admin.shop.index', ['status' => 'pending']))
            ->assertSee($pending->name)->assertDontSee($active->name);
    }

    /* ---------- products ---------- */

    public function test_an_roi_hien_lai_san_pham(): void
    {
        $p = $this->product();

        $this->actingAs($this->admin)->patch(route('admin.product.toggle', $p->id))->assertSessionHas('success');
        $this->assertFalse($p->fresh()->is_active);

        $this->actingAs($this->admin)->patch(route('admin.product.toggle', $p->id))->assertSessionHas('success');
        $this->assertTrue($p->fresh()->is_active);
    }

    public function test_xoa_mem_san_pham(): void
    {
        $p = $this->product();

        $this->actingAs($this->admin)->delete(route('admin.product.delete', $p->id))
            ->assertRedirect(route('admin.product.index'));

        $this->assertSoftDeleted($p);
        $this->assertDatabaseCount('product_variants', 2); // không đụng dữ liệu seller
    }

    public function test_san_pham_khong_ton_tai_hoac_da_xoa_404(): void
    {
        $p = $this->product();
        $p->delete();

        $this->actingAs($this->admin)->get(route('admin.product.show', 999))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.product.show', $p->id))->assertNotFound();
        $this->actingAs($this->admin)->patch(route('admin.product.toggle', $p->id))->assertNotFound();
        $this->actingAs($this->admin)->delete(route('admin.product.delete', $p->id))->assertNotFound();
    }

    public function test_loc_san_pham_dang_an(): void
    {
        $shown = $this->product(['name' => 'Đang bán XYZ']);
        $hidden = $this->product(['name' => 'Bị ẩn QWE', 'is_active' => false]);

        $this->actingAs($this->admin)->get(route('admin.product.index', ['active' => '0']))
            ->assertSee($hidden->name)->assertDontSee($shown->name);
    }

    public function test_khong_con_route_sua_san_pham(): void
    {
        $p = $this->product();
        $this->actingAs($this->admin)->put("/admin/product/{$p->id}", ['name' => 'X'])->assertStatus(405);
    }

    /* ---------- orders ---------- */

    public function test_don_khong_ton_tai_404(): void
    {
        $this->actingAs($this->admin)->get(route('admin.order.show', 999))->assertNotFound();
    }

    public function test_loc_don_theo_thanh_toan(): void
    {
        $order = $this->order();

        $this->actingAs($this->admin)->get(route('admin.order.index', ['payment_status' => 'pending']))
            ->assertOk()->assertDontSee(route('admin.order.show', $order->id));
        $this->actingAs($this->admin)->get(route('admin.order.index', ['payment_status' => 'paid']))
            ->assertOk()->assertSee(route('admin.order.show', $order->id));
    }

    /* ---------- categories / brands ---------- */

    public function test_khong_xoa_danh_muc_con_san_pham(): void
    {
        $p = $this->product();

        $this->actingAs($this->admin)->delete(route('admin.category.delete', $p->category_id))->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $p->category_id]);
        $this->assertNotSoftDeleted($p);
    }

    public function test_xoa_danh_muc_rong_con_thanh_goc(): void
    {
        $parent = Category::create(['name' => 'Cha']);
        $child = Category::create(['name' => 'Con', 'parent_id' => $parent->id]);

        $this->actingAs($this->admin)->delete(route('admin.category.delete', $parent->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $parent->id]);
        $this->assertNull($child->fresh()->parent_id);
    }

    public function test_khong_chon_con_chau_lam_cha(): void
    {
        $a = Category::create(['name' => 'A']);
        $b = Category::create(['name' => 'B', 'parent_id' => $a->id]);
        $c = Category::create(['name' => 'C', 'parent_id' => $b->id]);

        $this->actingAs($this->admin)->put(route('admin.category.update', $a->id), ['name' => 'A', 'parent_id' => $c->id])
            ->assertSessionHasErrors('parent_id');
        $this->actingAs($this->admin)->put(route('admin.category.update', $a->id), ['name' => 'A', 'parent_id' => $a->id])
            ->assertSessionHasErrors('parent_id');
        $this->assertNull($a->fresh()->parent_id);
    }

    public function test_tao_va_sua_danh_muc_voi_hoa_hong(): void
    {
        $root = Category::create(['name' => 'Gốc']);

        $this->actingAs($this->admin)->post(route('admin.category.store'), ['name' => 'Điện thoại', 'parent_id' => $root->id, 'commission_rate' => 6.5])
            ->assertRedirect(route('admin.category.index'));
        $cat = Category::where('name', 'Điện thoại')->firstOrFail();
        $this->assertEquals('6.50', $cat->commission_rate);

        $this->actingAs($this->admin)->put(route('admin.category.update', $cat->id), ['name' => 'Điện thoại', 'parent_id' => '', 'commission_rate' => 3])
            ->assertSessionHas('success');
        $this->assertNull($cat->fresh()->parent_id);
        $this->assertEquals('3.00', $cat->fresh()->commission_rate);

        $this->actingAs($this->admin)->post(route('admin.category.store'), ['name' => '', 'commission_rate' => 101])
            ->assertSessionHasErrors(['name', 'commission_rate']);
    }

    public function test_khong_xoa_brand_con_san_pham(): void
    {
        $p = $this->product();

        $this->actingAs($this->admin)->delete(route('admin.brand.delete', $p->brand_id))->assertSessionHas('error');
        $this->assertDatabaseHas('brands', ['id' => $p->brand_id]);

        $free = Brand::create(['name' => 'Trống']);
        $this->actingAs($this->admin)->delete(route('admin.brand.delete', $free->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('brands', ['id' => $free->id]);
    }

    public function test_crud_country_va_blog_van_chay(): void
    {
        $this->actingAs($this->admin)->post(route('admin.country.store'), ['name' => 'Lào'])->assertRedirect(route('admin.country.index'));
        $c = Country::where('name', 'Lào')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('admin.country.destroy', $c->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('countries', ['id' => $c->id]);

        $this->actingAs($this->admin)->post(route('admin.blog.store'), ['title' => 'Tin mới', 'description' => '<p>x</p>', 'image' => 'userfiles/a.jpg'])
            ->assertRedirect(route('admin.blog.index'));
        $b = Blog::where('title', 'Tin mới')->firstOrFail();
        $this->actingAs($this->admin)->put(route('admin.blog.update', $b->id), ['title' => 'Tin sửa'])->assertSessionHas('success');
        $this->assertSame('Tin sửa', $b->fresh()->title);
        $this->actingAs($this->admin)->post(route('admin.blog.store'), ['title' => ''])->assertSessionHasErrors('title');
        $this->actingAs($this->admin)->delete(route('admin.blog.delete', $b->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('blogs', ['id' => $b->id]);
    }

    public function test_xoa_qua_get_khong_con_hoat_dong(): void
    {
        $blog = Blog::create(['title' => 'Giữ']);
        $this->actingAs($this->admin)->get("/admin/blogs/{$blog->id}/delete")->assertNotFound();
        $this->assertDatabaseHas('blogs', ['id' => $blog->id]);
    }

    /* ---------- users ---------- */

    public function test_tim_va_loc_user(): void
    {
        User::factory()->create(['name' => 'Nguyễn Tìm Thấy', 'status' => 'banned']);
        User::factory()->create(['name' => 'Trần Không Khớp']);

        $this->actingAs($this->admin)->get(route('admin.user.index', ['q' => 'Tìm Thấy']))
            ->assertSee('Nguyễn Tìm Thấy')->assertDontSee('Trần Không Khớp');
        $this->actingAs($this->admin)->get(route('admin.user.index', ['status' => 'banned']))
            ->assertSee('Nguyễn Tìm Thấy')->assertDontSee('Trần Không Khớp');
    }

    public function test_sua_user_khoa_tai_khoan_giu_so_dien_thoai(): void
    {
        $u = User::factory()->create(['phone' => '0911', 'address' => 'HCM']);

        $this->actingAs($this->admin)->put(route('admin.user.update', $u->id), [
            'name' => 'Tên mới', 'email' => $u->email, 'role' => 'user', 'status' => 'banned', 'phone' => '0911', 'address' => 'HCM',
        ])->assertRedirect(route('admin.user.index'));

        $u->refresh();
        $this->assertSame('banned', $u->status);
        $this->assertSame('Tên mới', $u->name);
        $this->assertSame('0911', $u->phone);
    }

    public function test_sua_user_email_trung_bao_loi(): void
    {
        $other = User::factory()->create();
        $u = User::factory()->create();

        $this->actingAs($this->admin)->put(route('admin.user.update', $u->id), ['name' => 'X', 'email' => $other->email, 'role' => 'user'])
            ->assertSessionHasErrors('email');
    }

    public function test_admin_khong_tu_ha_quyen_hay_tu_khoa(): void
    {
        $this->actingAs($this->admin)->put(route('admin.user.update', $this->admin->id), [
            'name' => 'A', 'email' => $this->admin->email, 'role' => 'user',
        ])->assertSessionHas('error');
        $this->actingAs($this->admin)->put(route('admin.user.update', $this->admin->id), [
            'name' => 'A', 'email' => $this->admin->email, 'role' => 'admin', 'status' => 'banned',
        ])->assertSessionHas('error');

        $this->assertSame('admin', $this->admin->fresh()->role);
        $this->assertSame('active', $this->admin->fresh()->status);
    }

    public function test_xoa_user(): void
    {
        $u = User::factory()->create();
        $otherAdmin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($this->admin)->delete(route('admin.user.delete', $u->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $u->id]);

        $this->actingAs($this->admin)->delete(route('admin.user.delete', $this->admin->id))->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.user.delete', $otherAdmin->id))->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.user.delete', 999))->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
    }

    public function test_cap_nhat_ho_so_admin(): void
    {
        $this->actingAs($this->admin)->post(route('admin.profile.update'), [
            'name' => 'Tên Hồ Sơ', 'email' => $this->admin->email, 'phone' => '0987',
        ])->assertRedirect(route('admin.profile'))->assertSessionHas('success');

        $this->assertSame('Tên Hồ Sơ', $this->admin->fresh()->name);

        $this->actingAs($this->admin)->post(route('admin.profile.update'), ['name' => 'X', 'email' => 'khac@x.com'])
            ->assertSessionHasErrors('email');
    }
}
