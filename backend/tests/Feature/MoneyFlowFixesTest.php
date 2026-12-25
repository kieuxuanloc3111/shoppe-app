<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\OrderController;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Products;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\HttpResponseException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Lỗi dòng tiền (audit 2026-12-14, mục 1–5):
 * 1 trang VNPay trả về báo sai · 2 xử lý trùng khi request đồng thời · 3 hủy 1 shop làm hỏng cả đơn
 * · 4 trả tiền cho đơn đã hủy / trả trùng · 5 seller né hoa hồng bằng cách xóa sản phẩm.
 *
 * Mỗi gói hàng 500k, hoa hồng 4% → seller_earning 427k (xem FeeCalculatorTest).
 */
class MoneyFlowFixesTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['vnpay.hash_secret' => 'testsecret', 'vnpay.tmn_code' => 'TESTCODE', 'vnpay.url' => 'https://sandbox.test/pay', 'vnpay.return_url' => 'https://shop.test/return']);
        $this->buyer = User::factory()->create();
    }

    /* ===== fixture ===== */

    // 1 shop + 1 sản phẩm (ngành 4%) + 1 variant 250k. trả [shop, sellerUser, product, variant]
    private function seller(int $stock = 10): array
    {
        $u = User::factory()->create();
        $shop = Shop::create(['user_id' => $u->id, 'name' => 'S', 'slug' => 's' . uniqid(), 'status' => 'active']);
        $cat = Category::create(['name' => 'Áo' . uniqid(), 'commission_rate' => 4]);
        $product = Products::create(['shop_id' => $shop->id, 'category_id' => $cat->id, 'brand_id' => Brand::create(['name' => 'B' . uniqid()])->id, 'name' => 'Áo']);
        $variant = ProductVariant::create(['product_id' => $product->id, 'price' => 250000, 'stock' => $stock]);
        return [$shop, $u, $product, $variant];
    }

    // đơn có $shops gói hàng, mỗi gói 2 x 250k = 500k. trả [order, shopOrders[], variants[], sellers[]]
    private function order(string $method = 'vnpay', int $shops = 1, string $status = 'confirmed'): array
    {
        $order = Order::create(['buyer_id' => $this->buyer->id, 'receiver_name' => 'A', 'receiver_phone' => '09', 'receiver_address' => 'H', 'grand_total' => 500000 * $shops, 'payment_method' => $method]);
        $sos = $variants = $sellers = [];
        for ($i = 0; $i < $shops; $i++) {
            [$shop, $seller, $product, $variant] = $this->seller(8);
            $so = ShopOrder::create(['order_id' => $order->id, 'shop_id' => $shop->id, 'subtotal' => 500000, 'status' => $status]);
            OrderItem::create(['shop_order_id' => $so->id, 'product_id' => $product->id, 'variant_id' => $variant->id, 'name' => 'Áo', 'unit_price' => 250000, 'qty' => 2, 'line_total' => 500000, 'commission_rate' => 4]);
            $sos[] = $so;
            $variants[] = $variant;
            $sellers[] = $seller;
        }
        return [$order, $sos, $variants, $sellers];
    }

    private function payment(Order $order, float $amount): Payment
    {
        return Payment::create(['order_id' => $order->id, 'gateway' => 'vnpay', 'amount' => $amount, 'status' => 'pending']);
    }

    private function vnpParams(Payment $p, string $code = '00'): array
    {
        $data = ['vnp_TmnCode' => 'TESTCODE', 'vnp_TxnRef' => (string) $p->id, 'vnp_Amount' => (string) ((int) round((float) $p->amount * 100)), 'vnp_ResponseCode' => $code, 'vnp_TransactionNo' => '123'];
        ksort($data);
        $parts = [];
        foreach ($data as $k => $v) {
            $parts[] = urlencode($k) . '=' . urlencode($v);
        }
        $data['vnp_SecureHash'] = hash_hmac('sha512', implode('&', $parts), 'testsecret');
        return $data;
    }

    private function ipn(Payment $p, string $code = '00')
    {
        return $this->getJson('/api/v1/payment/vnpay/ipn?' . http_build_query($this->vnpParams($p, $code)));
    }

    private function vnpReturn(array $params)
    {
        return $this->getJson('/api/v1/payment/vnpay/return?' . http_build_query($params));
    }

    private function pending(Shop|int $shop): float
    {
        $id = $shop instanceof Shop ? $shop->id : $shop;
        return (float) \App\Models\SellerWallet::where('shop_id', $id)->value('pending');
    }

    /* ===== 1. trang VNPay trả về ===== */

    public function test_khach_huy_tren_vnpay_trang_tra_ve_bao_chua_thanh_toan(): void
    {
        [$order] = $this->order();
        $p = $this->payment($order, 500000);

        // mã 24 = khách bấm Hủy. Trước đây RspCode 00 → báo "thành công"
        $this->vnpReturn($this->vnpParams($p, '24'))->assertOk()->assertJson(['paid' => false, 'response' => 'error']);
        $this->assertSame('failed', $p->fresh()->status);
    }

    public function test_ipn_ve_truoc_trang_tra_ve_van_bao_thanh_cong(): void
    {
        [$order] = $this->order();
        $p = $this->payment($order, 500000);

        $this->ipn($p)->assertJsonPath('RspCode', '00');
        // Return về sau nhận 02. Trước đây → báo "chưa hoàn tất" dù đã trả
        $this->vnpReturn($this->vnpParams($p))->assertJson(['paid' => true, 'response' => 'success', 'refund_due' => false]);
    }

    public function test_tra_ve_chu_ky_sai_khong_bao_thanh_cong(): void
    {
        [$order] = $this->order();
        $p = $this->payment($order, 500000);
        $params = $this->vnpParams($p);
        $params['vnp_ResponseCode'] = '00';
        $params['vnp_TransactionNo'] = '999'; // sửa sau khi ký

        $this->vnpReturn($params)->assertJson(['paid' => false]);
        $this->assertSame('pending', $p->fresh()->status);
    }

    /* ===== 2. xử lý trùng khi đồng thời =====
     * SQLite trong test không chạy 2 request song song thật → giả lập bằng 2 bản ghi đọc từ trước
     * (đúng thứ request thứ 2 cầm khi request 1 chưa xong). Code cũ tin bản cũ → xử lý 2 lần. */

    public function test_settle_tu_hai_ban_cu_chi_giu_tien_mot_lan(): void
    {
        [$order, [$so]] = $this->order();
        $a = Order::find($order->id);
        $b = Order::find($order->id); // cả hai đều thấy 'pending'

        (new PaymentService())->settleOrderPaid($a);
        (new PaymentService())->settleOrderPaid($b);

        $this->assertSame(427000.0, $this->pending($so->shop_id));
        $this->assertDatabaseCount('wallet_ledger', 1);
    }

    public function test_huy_hai_lan_tu_ban_cu_chi_hoan_kho_va_hoan_tien_mot_lan(): void
    {
        [$order, [$so], [$variant]] = $this->order('vnpay');
        (new PaymentService())->settleOrderPaid($order);
        Sanctum::actingAs($this->buyer);

        $first = ShopOrder::find($so->id);
        $second = ShopOrder::find($so->id); // đọc khi lần 1 chưa xong: vẫn 'confirmed'
        $controller = app(OrderController::class);

        $controller->cancel($first);
        try {
            $controller->cancel($second);
            $this->fail('Hủy lần 2 phải bị từ chối');
        } catch (HttpResponseException $e) {
            $this->assertSame(422, $e->getResponse()->getStatusCode());
        }

        $this->assertSame(10, $variant->fresh()->stock);                  // 8 + 2, không phải 12
        $this->assertSame(0.0, $this->pending($so->shop_id));             // không âm
        $this->assertDatabaseCount('wallet_ledger', 2);                   // hold + 1 refund
    }

    public function test_da_nhan_hai_lan_tu_ban_cu_chi_nha_tien_mot_lan(): void
    {
        [$order, [$so]] = $this->order('cod', 1, 'delivered');
        (new PaymentService())->holdShopOrder($so);
        Sanctum::actingAs($this->buyer);

        $first = ShopOrder::find($so->id);
        $second = ShopOrder::find($so->id);
        $controller = app(OrderController::class);

        $controller->received($first);
        $this->expectException(HttpResponseException::class);
        try {
            $controller->received($second);
        } finally {
            $wallet = \App\Models\SellerWallet::where('shop_id', $so->shop_id)->first();
            $this->assertSame(427000.0, (float) $wallet->available);
            $this->assertSame(0.0, (float) $wallet->pending);
        }
    }

    public function test_ipn_ban_lai_sau_that_bai_khong_xu_ly_lai(): void
    {
        [$order] = $this->order();
        $p = $this->payment($order, 500000);
        $this->ipn($p, '24')->assertJsonPath('RspCode', '00');
        $this->ipn($p, '24')->assertJsonPath('RspCode', '02');
    }

    /* ===== 3. hủy 1 shop trong đơn nhiều shop ===== */

    public function test_huy_mot_shop_don_da_tra_shop_con_lai_van_giao_duoc(): void
    {
        [$order, [$soA, $soB], , [, $sellerB]] = $this->order('vnpay', 2);
        $p = $this->payment($order, 1000000);
        $this->ipn($p)->assertJsonPath('RspCode', '00');

        Sanctum::actingAs($this->buyer);
        $this->postJson("/api/v1/orders/{$soA->id}/cancel")->assertOk();

        $this->assertSame('paid', $order->fresh()->payment_status);   // trước đây thành 'refunded'
        $this->assertSame(0.0, $this->pending($soA->shop_id));         // tiền shop A đảo lại
        $this->assertSame(427000.0, $this->pending($soB->shop_id));    // shop B giữ nguyên
        $this->assertTrue($p->fresh()->refund_due);                    // admin cần hoàn phần shop A

        Sanctum::actingAs($sellerB);
        $this->postJson("/api/v1/seller/orders/{$soB->id}/ship")->assertOk(); // trước đây 422
    }

    public function test_huy_het_moi_shop_thi_ca_don_moi_thanh_hoan_tien(): void
    {
        [$order, [$soA, $soB]] = $this->order('vnpay', 2);
        (new PaymentService())->settleOrderPaid($order);
        Sanctum::actingAs($this->buyer);

        $this->postJson("/api/v1/orders/{$soA->id}/cancel")->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->postJson("/api/v1/orders/{$soB->id}/cancel")->assertOk();
        $this->assertSame('refunded', $order->fresh()->payment_status);
    }

    public function test_huy_mot_shop_don_cod_khong_doi_trang_thai_thanh_toan(): void
    {
        [$order, [$soA]] = $this->order('cod', 2);
        Sanctum::actingAs($this->buyer);
        $this->postJson("/api/v1/orders/{$soA->id}/cancel")->assertOk();
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    /* ===== 4. trả tiền cho đơn đã hủy / trả trùng ===== */

    public function test_khong_tra_lai_don_da_hoan_tien(): void
    {
        [$order] = $this->order();
        $order->update(['payment_status' => 'refunded']);
        Sanctum::actingAs($this->buyer);
        $this->postJson("/api/v1/orders/{$order->id}/pay")->assertStatus(422);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_khong_tra_don_da_huy_het(): void
    {
        [$order] = $this->order('vnpay', 1, 'cancelled');
        Sanctum::actingAs($this->buyer);
        $this->postJson("/api/v1/orders/{$order->id}/pay")->assertStatus(422);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_huy_bot_truoc_khi_tra_chi_thu_phan_con_lai(): void
    {
        [$order, [$soA]] = $this->order('vnpay', 2);
        Sanctum::actingAs($this->buyer);
        $this->postJson("/api/v1/orders/{$soA->id}/cancel")->assertOk();

        $this->postJson("/api/v1/orders/{$order->id}/pay")->assertOk();
        $this->assertEquals(500000, Payment::first()->amount); // không phải 1.000.000
    }

    public function test_tien_ve_sau_khi_huy_het_khong_giu_cho_shop(): void
    {
        [$order, [$so]] = $this->order();
        $p = $this->payment($order, 500000);       // khách mở link VNPay...
        $so->update(['status' => 'cancelled']);    // ...rồi hủy ở tab khác trước khi trả xong

        $this->ipn($p)->assertJsonPath('RspCode', '00');

        $p->refresh();
        $this->assertSame('success', $p->status);  // tiền đã về thật, phải ghi nhận
        $this->assertTrue($p->refund_due);         // nhưng cần hoàn cho khách
        $this->assertSame(0.0, $this->pending($so->shop_id)); // trước đây shop vẫn được giữ 427k
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_tra_trung_hai_giao_dich_chi_giu_tien_mot_lan(): void
    {
        [$order, [$so]] = $this->order();
        $p1 = $this->payment($order, 500000);
        $p2 = $this->payment($order, 500000);      // 2 tab thanh toán

        $this->ipn($p1)->assertJsonPath('RspCode', '00');
        $this->ipn($p2)->assertJsonPath('RspCode', '00');

        $this->assertFalse($p1->fresh()->refund_due);
        $this->assertTrue($p2->fresh()->refund_due);
        $this->assertSame(427000.0, $this->pending($so->shop_id)); // không phải 854k

        // trang trả về của giao dịch trùng báo cho khách biết sẽ được hoàn
        $this->vnpReturn($this->vnpParams($p2))->assertJson(['paid' => true, 'refund_due' => true]);
    }

    public function test_tra_thua_sau_khi_huy_bot_thi_giu_phan_con_lai_va_danh_dau_hoan(): void
    {
        [$order, [$soA, $soB]] = $this->order('vnpay', 2);
        $p = $this->payment($order, 1000000);      // link tạo khi còn 2 shop
        $soA->update(['status' => 'cancelled']);   // hủy 1 shop trong lúc đang trả

        $this->ipn($p)->assertJsonPath('RspCode', '00');

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertTrue($p->fresh()->refund_due);
        $this->assertSame(0.0, $this->pending($soA->shop_id));
        $this->assertSame(427000.0, $this->pending($soB->shop_id));
    }

    /* ===== 5. hoa hồng chốt lúc đặt hàng ===== */

    public function test_dat_hang_chot_hoa_hong_xoa_san_pham_truoc_khi_giao_van_tinh_phi(): void
    {
        [, $seller, $product, $variant] = $this->seller(10);
        $cart = Cart::create(['user_id' => $this->buyer->id]);
        CartItem::create(['cart_id' => $cart->id, 'variant_id' => $variant->id, 'qty' => 2]);

        Sanctum::actingAs($this->buyer);
        $this->postJson('/api/v1/checkout', ['receiver_name' => 'A', 'receiver_phone' => '09', 'receiver_address' => 'H', 'payment_method' => 'cod'])->assertCreated();
        $item = OrderItem::first();
        $this->assertEquals(4, $item->commission_rate);

        // seller né phí: hạ hoa hồng danh mục về 0 + xóa sản phẩm, rồi mới giao
        $product->category->update(['commission_rate' => 0]);
        $product->delete();

        $so = ShopOrder::first();
        Sanctum::actingAs($seller);
        foreach (['confirm', 'ship', 'deliver'] as $step) {
            $this->postJson("/api/v1/seller/orders/{$so->id}/{$step}")->assertOk();
        }

        $this->assertEquals(20000, $so->fresh()->fee->commission);       // 4% x 500k, trước đây 0
        $this->assertEquals(427000, $so->fresh()->fee->seller_earning);
    }

    public function test_don_cu_chua_co_snapshot_van_tinh_theo_danh_muc_ke_ca_san_pham_da_xoa(): void
    {
        [$order, [$so]] = $this->order('cod', 1, 'delivered');
        OrderItem::query()->update(['commission_rate' => null]); // đơn tạo trước khi có cột
        $so->items->first()->product->delete();

        (new PaymentService())->holdShopOrder($so);

        $this->assertEquals(20000, $so->fresh()->fee->commission);
    }
}
