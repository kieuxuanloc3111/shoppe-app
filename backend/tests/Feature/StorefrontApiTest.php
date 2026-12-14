<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Products;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Các endpoint nhỏ bổ sung cho storefront React (me, lọc theo shop/danh mục con, tên shop trong giỏ/đơn, blog an toàn)
class StorefrontApiTest extends TestCase
{
    use RefreshDatabase;

    private function shop(): Shop
    {
        $u = User::factory()->create();
        return Shop::create(['user_id' => $u->id, 'name' => 'Shop ' . $u->id, 'slug' => 'shop-' . $u->id, 'status' => 'active']);
    }

    private function product(Shop $shop, ?Category $cat = null, int $price = 100): Products
    {
        $p = Products::create([
            'shop_id'     => $shop->id,
            'category_id' => ($cat ?? Category::create(['name' => 'C' . uniqid()]))->id,
            'brand_id'    => Brand::create(['name' => 'B' . uniqid()])->id,
            'name'        => 'P' . uniqid(),
        ]);
        ProductVariant::create(['product_id' => $p->id, 'price' => $price, 'stock' => 5]);
        return $p;
    }

    /* ===== /me ===== */

    public function test_me_can_dang_nhap(): void
    {
        $this->getJson('/api/v1/me')->assertStatus(401);
    }

    public function test_me_chua_co_shop(): void
    {
        $u = User::factory()->create();
        Sanctum::actingAs($u);
        $this->getJson('/api/v1/me')
            ->assertStatus(200)
            ->assertJsonPath('data.id', $u->id)
            ->assertJsonPath('shop', null)
            ->assertJsonMissingPath('data.password');
    }

    public function test_me_co_shop(): void
    {
        $shop = $this->shop();
        Sanctum::actingAs($shop->user);
        $this->getJson('/api/v1/me')->assertJsonPath('shop.slug', $shop->slug);
    }

    /* ===== advanced-search ===== */

    public function test_loc_theo_shop(): void
    {
        $a = $this->shop();
        $b = $this->shop();
        $this->product($a);
        $this->product($b);

        $res = $this->getJson('/api/v1/advanced-search?shop_id=' . $a->id)->assertStatus(200);
        $this->assertCount(1, $res->json('data.data'));
        $this->assertSame($a->id, $res->json('data.data.0.shop_id'));
    }

    public function test_danh_muc_cha_gom_ca_con_chau(): void
    {
        $root = Category::create(['name' => 'Sách']);
        $child = Category::create(['name' => 'Truyện', 'parent_id' => $root->id]);
        $grand = Category::create(['name' => 'Manga', 'parent_id' => $child->id]);
        $other = Category::create(['name' => 'Khác']);
        $shop = $this->shop();
        $this->product($shop, $child);
        $this->product($shop, $grand);
        $this->product($shop, $other);

        $this->assertSame(2, $this->getJson('/api/v1/advanced-search?category_id=' . $root->id)->json('data.total'));
        $this->assertSame(1, $this->getJson('/api/v1/advanced-search?category_id=' . $grand->id)->json('data.total'));
    }

    public function test_per_page_co_gioi_han(): void
    {
        $shop = $this->shop();
        foreach (range(1, 3) as $_) $this->product($shop);

        $this->assertSame(2, $this->getJson('/api/v1/advanced-search?per_page=2')->json('data.per_page'));
        $this->assertSame(48, $this->getJson('/api/v1/advanced-search?per_page=1000')->json('data.per_page'));
        $this->assertSame(1, $this->getJson('/api/v1/advanced-search?per_page=0')->json('data.per_page'));
        $this->assertSame(6, $this->getJson('/api/v1/advanced-search')->json('data.per_page'));
    }

    /* ===== tên shop trong giỏ + đơn ===== */

    public function test_gio_hang_kem_shop(): void
    {
        $shop = $this->shop();
        $v = $this->product($shop)->variants()->first();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/cart', ['variant_id' => $v->id, 'qty' => 1])
            ->assertJsonPath('data.items.0.product.shop.slug', $shop->slug)
            ->assertJsonPath('data.items.0.product.shop.name', $shop->name);
    }

    public function test_don_hang_kem_shop(): void
    {
        $shop = $this->shop();
        $p = $this->product($shop);
        $buyer = User::factory()->create();
        $order = Order::create(['buyer_id' => $buyer->id, 'receiver_name' => 'A', 'receiver_phone' => '09', 'receiver_address' => 'H', 'grand_total' => 100]);
        $so = ShopOrder::create(['order_id' => $order->id, 'shop_id' => $shop->id, 'subtotal' => 100]);
        OrderItem::create(['shop_order_id' => $so->id, 'product_id' => $p->id, 'variant_id' => $p->variants()->first()->id, 'name' => 'P', 'unit_price' => 100, 'qty' => 1, 'line_total' => 100]);

        Sanctum::actingAs($buyer);
        $this->getJson('/api/v1/orders')->assertJsonPath('data.0.shop_orders.0.shop.name', $shop->name);
        $this->getJson("/api/v1/orders/{$order->id}")->assertJsonPath('data.shop_orders.0.shop.slug', $shop->slug);
    }

    /* ===== blog: comment + rate ===== */

    public function test_comment_lay_danh_tinh_tu_token(): void
    {
        $blog = Blog::create(['title' => 'B']);
        $me = User::factory()->create(['name' => 'Tôi']);
        $victim = User::factory()->create(['name' => 'Người khác']);
        Sanctum::actingAs($me);

        $this->postJson("/api/v1/blog/comment/{$blog->id}", [
            'comment' => 'Hay', 'id_comment' => 0, 'id_user' => $victim->id, 'name_user' => 'Người khác',
        ])->assertStatus(200)
            ->assertJsonPath('data.user_id', $me->id)
            ->assertJsonPath('data.user_name', 'Tôi')
            ->assertJsonPath('data.level', 0);
    }

    public function test_tra_loi_comment(): void
    {
        $blog = Blog::create(['title' => 'B']);
        Sanctum::actingAs(User::factory()->create());
        $parentId = $this->postJson("/api/v1/blog/comment/{$blog->id}", ['comment' => 'A'])->json('data.id');

        $this->postJson("/api/v1/blog/comment/{$blog->id}", ['comment' => 'B', 'id_comment' => $parentId])
            ->assertJsonPath('data.parent_id', $parentId)
            ->assertJsonPath('data.level', 1);
    }

    public function test_comment_loi(): void
    {
        $blog = Blog::create(['title' => 'B']);
        $other = Blog::create(['title' => 'O']);
        $this->postJson("/api/v1/blog/comment/{$blog->id}", ['comment' => 'x'])->assertStatus(401);

        $u = User::factory()->create();
        Sanctum::actingAs($u);
        $this->postJson("/api/v1/blog/comment/{$blog->id}", ['comment' => ''])->assertStatus(422);
        $this->postJson('/api/v1/blog/comment/99999', ['comment' => 'x'])->assertStatus(404);

        $foreign = Comment::create(['blog_id' => $other->id, 'user_id' => $u->id, 'content' => 'c', 'user_name' => 'u']);
        $this->postJson("/api/v1/blog/comment/{$blog->id}", ['comment' => 'x', 'id_comment' => $foreign->id])->assertStatus(422);
    }

    public function test_danh_gia_blog(): void
    {
        $blog = Blog::create(['title' => 'B']);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/blog/rate/{$blog->id}", ['rate' => 6])->assertStatus(422);
        $this->postJson("/api/v1/blog/rate/{$blog->id}", [])->assertStatus(422);
        $this->postJson('/api/v1/blog/rate/99999', ['rate' => 5])->assertStatus(404);

        $this->postJson("/api/v1/blog/rate/{$blog->id}", ['rate' => 4])->assertStatus(200);
        $this->postJson("/api/v1/blog/rate/{$blog->id}", ['rate' => 5])->assertStatus(200);
        $this->assertDatabaseCount('rates', 1);
        $this->assertDatabaseHas('rates', ['blog_id' => $blog->id, 'rate' => 5]);
    }
}
