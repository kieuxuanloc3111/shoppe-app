<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ShopOrder;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ShopOrderResource;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /* ===== XEM ĐƠN ===== */

    // buyer: đơn của mình
    public function myOrders()
    {
        $orders = Order::where('buyer_id', auth()->id())
            ->with(['shopOrders.items', 'shopOrders.fee', 'shopOrders.shop'])
            ->latest('id')
            ->get();

        return response()->json(['response' => 'success', 'data' => OrderResource::collection($orders)]);
    }

    // buyer: chi tiết 1 đơn của mình
    public function show(Order $order)
    {
        if ($order->buyer_id !== auth()->id()) {
            abort(403, 'Không phải đơn của bạn');
        }
        $order->load(['shopOrders.items', 'shopOrders.fee', 'shopOrders.shop']);

        return response()->json(['response' => 'success', 'data' => new OrderResource($order)]);
    }

    // seller: đơn của shop mình (nhiều buyer)
    public function sellerOrders()
    {
        $shop = auth()->user()->shop;

        $orders = ShopOrder::where('shop_id', $shop->id)
            ->with(['items', 'fee', 'order'])
            ->latest('id')
            ->get();

        return response()->json(['response' => 'success', 'data' => ShopOrderResource::collection($orders)]);
    }

    /* ===== NGƯỜI BÁN ===== */

    public function confirm(ShopOrder $shopOrder)
    {
        $this->authorizeSeller($shopOrder);
        return $this->ok($this->transition($shopOrder, ['pending'], 'confirmed'));
    }

    public function ship(ShopOrder $shopOrder)
    {
        $this->authorizeSeller($shopOrder);

        $so = $this->transition($shopOrder, ['confirmed'], 'shipping', function (ShopOrder $so, Order $order) {
            // VNPay: phải thanh toán trước mới cho giao (COD giao trước, trả khi nhận).
            // Kiểm trên bản đơn ĐÃ KHÓA → không lệch với callback thanh toán đang chạy song song.
            if ($order->payment_method === 'vnpay' && $order->payment_status !== 'paid') {
                abort(response()->json([
                    'response' => 'error', 'message' => 'Đơn VNPay chưa thanh toán, không thể giao',
                ], 422));
            }
        });

        return $this->ok($so);
    }

    // seller/shipper xác nhận đã giao. COD: thu tiền lúc này → giữ tiền (escrow hold).
    public function deliver(ShopOrder $shopOrder)
    {
        $this->authorizeSeller($shopOrder);

        $so = $this->transition($shopOrder, ['shipping'], 'delivered', function (ShopOrder $so, Order $order) {
            // COD thu tiền khi giao; VNPay đã hold từ callback
            if ($order->payment_method === 'cod') {
                (new PaymentService())->holdShopOrder($so);
            }
        });

        return $this->ok($so);
    }

    /* ===== NGƯỜI MUA ===== */

    // xác nhận đã nhận → completed → nhả tiền pending → available (escrow release)
    public function received(ShopOrder $shopOrder)
    {
        $this->authorizeBuyer($shopOrder);

        $so = $this->transition(
            $shopOrder, ['delivered'], 'completed',
            fn (ShopOrder $so) => (new PaymentService())->releaseShopOrder($so),
            fn (string $now) => "Chưa thể xác nhận nhận hàng khi đơn đang '{$now}'"
        );

        return $this->ok($so);
    }

    // hủy khi chưa giao → hoàn kho (+ hoàn tiền nếu đã trả trước)
    public function cancel(ShopOrder $shopOrder)
    {
        $this->authorizeBuyer($shopOrder);

        $so = $this->transition($shopOrder, ['pending', 'confirmed'], 'cancelled', function (ShopOrder $so, Order $order) {
            // đã giữ tiền (VNPay trả trước) → đảo pending của shop này + đánh dấu giao dịch cần hoàn cho khách
            if ($so->fee) {
                (new PaymentService())->refundShopOrder($so);
                $order->payments()->where('status', 'success')->update(['refund_due' => true]);
            }

            // Chỉ ghi cả đơn 'refunded' khi MỌI gói hàng đều đã hủy. Trước đây hủy 1 shop là cả đơn
            // 'refunded' → shop còn lại bị chặn giao (ship đòi 'paid') và khách lại bấm trả tiền được lần nữa.
            $allCancelled = !$order->shopOrders()->where('status', '!=', 'cancelled')->exists();
            if ($allCancelled && $order->payment_status === 'paid') {
                $order->update(['payment_status' => 'refunded']);
            }

            foreach ($so->items as $item) {
                if ($item->variant_id) {
                    ProductVariant::where('id', $item->variant_id)->increment('stock', $item->qty);
                }
            }
        }, fn () => 'Không thể hủy đơn đã giao/hoàn tất');

        return $this->ok($so);
    }

    /* ===== helper ===== */

    /**
     * Chuyển trạng thái 1 shop_order an toàn khi có request đồng thời.
     *
     * Trước đây kiểm trạng thái trên bản đọc từ đầu request rồi mới ghi → bấm "Hủy" 2 lần liên tiếp
     * (hoặc 2 tab) thì cả hai cùng thấy 'confirmed' → hoàn kho 2 lần, hoàn tiền 2 lần; "Đã nhận" 2 lần
     * → nhả tiền cho seller 2 lần.
     *
     * Giờ: trong 1 transaction, khóa đơn cha rồi khóa shop_order (thứ tự order → shop_order giống
     * PaymentService, tránh deadlock), ĐỌC LẠI trạng thái mới nhất, kiểm, ghi, chạy việc kèm theo ($then).
     * Request tới sau phải chờ, đọc lại thấy trạng thái đã đổi → 422.
     * $then abort (VD ship đơn VNPay chưa trả) thì rollback luôn việc đổi trạng thái.
     */
    private function transition(ShopOrder $so, array $from, string $to, ?callable $then = null, ?callable $error = null): ShopOrder
    {
        return DB::transaction(function () use ($so, $from, $to, $then, $error) {
            $order  = Order::whereKey($so->order_id)->lockForUpdate()->first();
            $locked = ShopOrder::whereKey($so->id)->lockForUpdate()->first();

            if (!in_array($locked->status, $from, true)) {
                abort(response()->json([
                    'response' => 'error',
                    'message'  => $error ? $error($locked->status) : "Không thể chuyển từ '{$locked->status}' sang '{$to}'",
                ], 422));
            }

            $locked->update(['status' => $to]);

            if ($then) {
                $then($locked, $order);
            }

            return $locked;
        });
    }

    private function authorizeSeller(ShopOrder $so): void
    {
        if ($so->shop->user_id !== auth()->id()) {
            abort(403, 'Không phải đơn của shop bạn');
        }
    }

    private function authorizeBuyer(ShopOrder $so): void
    {
        if ($so->order->buyer_id !== auth()->id()) {
            abort(403, 'Không phải đơn của bạn');
        }
    }

    private function ok(ShopOrder $so)
    {
        return response()->json([
            'response' => 'success',
            'data'     => $so->fresh()->load('items', 'fee'),
        ]);
    }
}
