<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ShopOrder;
use Illuminate\Support\Facades\DB;

/**
 * Xử lý kết quả thanh toán VNPay (return + IPN dùng chung).
 * Trả về mã RspCode theo chuẩn VNPay để IPN phản hồi.
 *
 * Thứ tự khóa dòng trong cả hệ thống: payment → order → shop_order. OrderController cũng khóa
 * order trước shop_order, nên callback thanh toán và thao tác đơn chạy cùng lúc không deadlock.
 */
class PaymentService
{
    public function __construct(private VnpayService $vnpay = new VnpayService()) {}

    public function handleVnpayCallback(array $params): array
    {
        if (!$this->vnpay->validSignature($params)) {
            return ['RspCode' => '97', 'Message' => 'Invalid signature'];
        }

        // Return (trình duyệt khách) và IPN (server VNPay) thường về GẦN NHƯ CÙNG LÚC. Không khóa thì
        // cả hai cùng đọc thấy payment 'pending' → cùng giữ tiền → seller được cộng 2 lần.
        // Khóa dòng payment: request sau phải chờ request trước commit, đọc lại thấy đã xử lý → 02.
        return DB::transaction(function () use ($params) {
            $payment = Payment::whereKey($params['vnp_TxnRef'] ?? 0)->lockForUpdate()->first();
            if (!$payment) {
                return ['RspCode' => '01', 'Message' => 'Order not found'];
            }

            // đối chiếu số tiền (VNPay nhân 100)
            if ((int) ($params['vnp_Amount'] ?? 0) !== (int) round((float) $payment->amount * 100)) {
                return ['RspCode' => '04', 'Message' => 'Invalid amount'];
            }

            // idempotent: giao dịch này đã có kết quả (thành công hoặc thất bại) thì không xử lý lại
            if ($payment->status !== 'pending') {
                return ['RspCode' => '02', 'Message' => 'Order already confirmed'];
            }

            if (($params['vnp_ResponseCode'] ?? '') === '00') {
                $this->markPaid($payment, $params);
            } else {
                $payment->update(['status' => 'failed', 'raw' => $params]);
            }

            return ['RspCode' => '00', 'Message' => 'Confirm Success'];
        });
    }

    // Số tiền đơn còn phải thu = tổng các gói hàng (shop_order) chưa bị hủy.
    // Khách hủy bớt 1 shop trước khi trả thì chỉ trả phần còn lại.
    public function payableAmount(Order $order): float
    {
        return (float) $order->shopOrders()->where('status', '!=', 'cancelled')->sum('subtotal');
    }

    // chạy bên trong transaction của handleVnpayCallback (payment đã bị khóa)
    private function markPaid(Payment $payment, array $params): void
    {
        $payment->update([
            'status'         => 'success',
            'gateway_txn_id' => $params['vnp_TransactionNo'] ?? null,
            'raw'            => $params,
        ]);

        $order = Order::whereKey($payment->order_id)->lockForUpdate()->first();
        $payable = $this->payableAmount($order);

        // Tiền đã về nhưng đơn không cần thu nữa: đã trả bằng giao dịch khác (khách mở 2 tab thanh toán),
        // đã hoàn tiền, hoặc khách hủy hết trong lúc đang trả. KHÔNG giữ tiền cho shop (trước đây vẫn giữ
        // → shop được tiền của đơn đã hủy), chỉ đánh dấu để admin hoàn lại cho khách.
        if (!in_array($order->payment_status, ['pending', 'failed'], true) || $payable <= 0) {
            $payment->update(['refund_due' => true]);
            return;
        }

        // Trả theo link tạo TRƯỚC khi hủy bớt 1 shop → trả thừa phần của shop đã hủy: vẫn ghi nhận
        // thanh toán cho phần còn lại, phần thừa đánh dấu để admin hoàn.
        if ((float) $payment->amount > $payable) {
            $payment->update(['refund_due' => true]);
        }

        $this->settleOrderPaid($order);
    }

    /**
     * Sự kiện "đơn đã thanh toán" (VNPay). Escrow: set paid → mỗi shop_order còn hiệu lực tính phí +
     * giữ seller_earning vào `pending`. Idempotent: đơn đã paid thì bỏ qua (không hold 2 lần).
     */
    public function settleOrderPaid(Order $order): void
    {
        DB::transaction(function () use ($order) {
            // Đọc lại + khóa đơn, KHÔNG tin object truyền vào: 2 nơi cầm 2 bản cũ cùng thấy 'pending'
            // thì cả hai sẽ hold. Sau khi khóa, bên tới sau thấy 'paid' và dừng.
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($order->payment_status === 'paid') {
                return;
            }

            $order->update(['payment_status' => 'paid']);

            // gói hàng đã hủy trước khi khách trả thì không giữ tiền cho shop đó
            foreach ($order->shopOrders()->where('status', '!=', 'cancelled')->get() as $shopOrder) {
                $this->holdShopOrder($shopOrder);
            }
        });
    }

    // giữ tiền 1 shop_order vào pending (tính phí trước). Idempotency do caller/state machine chốt.
    public function holdShopOrder(ShopOrder $shopOrder): void
    {
        $fee = (new FeeCalculator())->calculate($shopOrder);
        (new WalletService())->hold($shopOrder->shop_id, (float) $fee->seller_earning, 'shop_order', $shopOrder->id);
    }

    // nhả tiền 1 shop_order pending → available (khi buyer nhận)
    public function releaseShopOrder(ShopOrder $shopOrder): void
    {
        $fee = $shopOrder->fee ?: (new FeeCalculator())->calculate($shopOrder);
        (new WalletService())->release($shopOrder->shop_id, (float) $fee->seller_earning, 'shop_order', $shopOrder->id);
    }

    // hoàn tiền 1 shop_order — đảo pending (khi hủy đơn đã giữ tiền). Buyer nhận lại tiền
    // qua cổng = admin/VNPay tay (ngoài phạm vi). Chỉ khi đã hold (có fee).
    public function refundShopOrder(ShopOrder $shopOrder): void
    {
        if (!$shopOrder->fee) {
            return;
        }
        (new WalletService())->refundHold($shopOrder->shop_id, (float) $shopOrder->fee->seller_earning, 'shop_order', $shopOrder->id);
    }
}
