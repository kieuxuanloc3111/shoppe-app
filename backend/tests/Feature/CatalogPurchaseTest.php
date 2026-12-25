<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Products;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Audit 2026-12-14 — mục 7 (sửa sản phẩm làm mất variant: rơi khỏi giỏ, hủy đơn không hoàn kho)
 * + mục 8 (đặt/thêm giỏ sản phẩm đã xóa, bị ẩn, shop bị khóa).
 */
class CatalogPurchaseTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;
    private Shop $shop;
    private Category $cat;
    private Brand $brand;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seller = User::factory()->create();
        $this->shop = Shop::create(['user_id' => $this->seller->id, 'name' => 'S', 'slug' => 's', 'status' => 'active']);
        $this->cat = Category::create(['name' => 'Áo', 'commission_rate' => 4]);
        $this->brand = Brand::create(['name' => 'B']);
    }

    private function body(array $variants, array $options = []): array
    {
        return ['name' => 'Áo thun', 'category_id' => $this->cat->id, 'brand_id' => $this->brand->id, 'options' => $options, 'variants' => $variants];
    }

    // sản phẩm 1 nhóm "Màu" (Đỏ, Xanh). trả [product, đỏ, xanh]
    private function colorProduct(): array
    {
        Sanctum::actingAs($this->seller);
        $id = $this->postJson('/api/v1/user/product/add', $this->body([
            ['price' => 100000, 'stock' => 5, 'option_values' => ['Màu' => 'Đỏ']],
            ['price' => 120000, 'stock' => 5, 'option_values' => ['Màu' => 'Xanh']],
        ], [['name' => 'Màu', 'values' => ['Đỏ', 'Xanh']]]))->assertCreated()->json('data.id');

        $product = Products::find($id);
        $red = $product->variants->firstWhere('option_values.Màu', 'Đỏ');
        $blue = $product->variants->firstWhere('option_values.Màu', 'Xanh');
        return [$product, $red, $blue];
    }

    private function update(Products $p, array $variants, array $options = [])
    {
        Sanctum::actingAs($this->seller);
        return $this->postJson("/api/v1/user/product/update/{$p->id}", $this->body($variants, $options));
    }

    private function cartOf(User $buyer, ProductVariant $v, int $qty = 1): CartItem
    {
        $cart = Cart::firstOrCreate(['user_id' => $buyer->id]);
        return CartItem::create(['cart_id' => $cart->id, 'variant_id' => $v->id, 'qty' => $qty]);
    }

    private function checkout(User $buyer)
    {
        Sanctum::actingAs($buyer);
        return $this->postJson('/api/v1/checkout', ['receiver_name' => 'A', 'receiver_phone' => '09', 'receiver_address' => 'H', 'payment_method' => 'cod']);
    }

    /* ===== 7. sửa sản phẩm giữ variant ===== */

    public function test_sua_gia_giu_nguyen_variant_va_gio_hang_cua_khach(): void
    {
        [$product, $red, $blue] = $this->colorProduct();
        $item = $this->cartOf(User::factory()->create(), $red);

        $this->update($product, [
            ['price' => 90000, 'stock' => 7, 'option_values' => ['Màu' => 'Đỏ']],
            ['price' => 120000, 'stock' => 5, 'option_values' => ['Màu' => 'Xanh']],
        ], [['name' => 'Màu', 'values' => ['Đỏ', 'Xanh']]])->assertOk();

        $this->assertEqualsCanonicalizing([$red->id, $blue->id], $product->variants()->pluck('id')->all());
        $this->assertEquals(90000, $red->fresh()->price);
        $this->assertSame(7, $red->fresh()->stock);
        $this->assertDatabaseHas('cart_items', ['id' => $item->id]); // trước đây bị xóa theo
    }

    public function test_bo_mot_to_hop_chi_xoa_dung_variant_do(): void
    {
        [$product, $red, $blue] = $this->colorProduct();

        $this->update($product, [
            ['price' => 100000, 'stock' => 5, 'option_values' => ['Màu' => 'Đỏ']],
        ], [['name' => 'Màu', 'values' => ['Đỏ']]])->assertOk();

        $this->assertNotNull($red->fresh());
        $this->assertNull($blue->fresh());
    }

    public function test_them_to_hop_moi_tao_variant_moi_giu_cai_cu(): void
    {
        [$product, $red, $blue] = $this->colorProduct();

        $this->update($product, [
            ['price' => 100000, 'stock' => 5, 'option_values' => ['Màu' => 'Đỏ']],
            ['price' => 120000, 'stock' => 5, 'option_values' => ['Màu' => 'Xanh']],
            ['price' => 130000, 'stock' => 5, 'option_values' => ['Màu' => 'Đen']],
        ], [['name' => 'Màu', 'values' => ['Đỏ', 'Xanh', 'Đen']]])->assertOk();

        $ids = $product->variants()->pluck('id')->all();
        $this->assertCount(3, $ids);
        $this->assertContains($red->id, $ids);
        $this->assertContains($blue->id, $ids);
    }

    public function test_thu_tu_nhom_phan_loai_khac_van_khop(): void
    {
        Sanctum::actingAs($this->seller);
        $id = $this->postJson('/api/v1/user/product/add', $this->body([
            ['price' => 100, 'stock' => 1, 'option_values' => ['Màu' => 'Đỏ', 'Size' => 'M']],
        ]))->json('data.id');
        $old = ProductVariant::where('product_id', $id)->first();

        $this->update(Products::find($id), [
            ['price' => 200, 'stock' => 1, 'option_values' => ['Size' => 'M', 'Màu' => 'Đỏ']],
        ])->assertOk();

        $this->assertSame([$old->id], ProductVariant::where('product_id', $id)->pluck('id')->all());
    }

    public function test_san_pham_khong_phan_loai_giu_variant(): void
    {
        Sanctum::actingAs($this->seller);
        $id = $this->postJson('/api/v1/user/product/add', $this->body([['price' => 100, 'stock' => 1]]))->json('data.id');
        $old = ProductVariant::where('product_id', $id)->first();

        $this->update(Products::find($id), [['price' => 150, 'stock' => 3]])->assertOk();

        $this->assertSame([$old->id], ProductVariant::where('product_id', $id)->pluck('id')->all());
    }

    public function test_huy_don_sau_khi_seller_sua_san_pham_van_hoan_kho(): void
    {
        [$product, $red, $blue] = $this->colorProduct();
        $buyer = User::factory()->create();
        $this->cartOf($buyer, $red, 2);
        $this->checkout($buyer)->assertCreated();
        $this->assertSame(3, $red->fresh()->stock);

        $this->update($product, [
            ['price' => 100000, 'stock' => 3, 'option_values' => ['Màu' => 'Đỏ']],
            ['price' => 120000, 'stock' => 5, 'option_values' => ['Màu' => 'Xanh']],
        ], [['name' => 'Màu', 'values' => ['Đỏ', 'Xanh']]])->assertOk();

        Sanctum::actingAs($buyer);
        $so = \App\Models\ShopOrder::first();
        $this->postJson("/api/v1/orders/{$so->id}/cancel")->assertOk();
        $this->assertSame(5, $red->fresh()->stock); // trước đây variant_id = null → không hoàn
    }

    /* ===== 8. không bán sản phẩm đã xóa / ẩn / shop khóa ===== */

    private function variant(): ProductVariant
    {
        $p = Products::create(['shop_id' => $this->shop->id, 'category_id' => $this->cat->id, 'brand_id' => $this->brand->id, 'name' => 'P']);
        return ProductVariant::create(['product_id' => $p->id, 'price' => 100, 'stock' => 5]);
    }

    /** @return array<string, array{callable}> */
    public static function khongBanDuoc(): array
    {
        return [
            'san pham da xoa' => [fn (ProductVariant $v) => $v->product->delete()],
            'san pham bi an'  => [fn (ProductVariant $v) => $v->product->update(['is_active' => false])],
            'shop tam khoa'   => [fn (ProductVariant $v) => $v->product->shop->update(['status' => 'suspended'])],
            'shop cho duyet'  => [fn (ProductVariant $v) => $v->product->shop->update(['status' => 'pending'])],
        ];
    }

    #[DataProvider('khongBanDuoc')]
    public function test_dat_hang_bi_chan(callable $breakIt): void
    {
        $v = $this->variant();
        $buyer = User::factory()->create();
        $this->cartOf($buyer, $v, 2);
        $breakIt($v);

        $this->checkout($buyer)->assertStatus(422); // sản phẩm xóa mềm: trước đây lỗi 500
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(5, $v->fresh()->stock);
    }

    #[DataProvider('khongBanDuoc')]
    public function test_them_gio_bi_chan(callable $breakIt): void
    {
        $v = $this->variant();
        $breakIt($v);

        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/cart', ['variant_id' => $v->id, 'qty' => 1])->assertStatus(422);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_san_pham_binh_thuong_van_dat_duoc(): void
    {
        $v = $this->variant();
        $buyer = User::factory()->create();
        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/cart', ['variant_id' => $v->id, 'qty' => 2])->assertOk();
        $this->checkout($buyer)->assertCreated();
        $this->assertSame(3, $v->fresh()->stock);
    }

    public function test_dat_hang_lan_hai_khi_gio_da_dat_thi_400(): void
    {
        $v = $this->variant();
        $buyer = User::factory()->create();
        $this->cartOf($buyer, $v, 1);

        $this->checkout($buyer)->assertCreated();
        $this->checkout($buyer)->assertStatus(400);
        $this->assertDatabaseCount('orders', 1);
    }
}
