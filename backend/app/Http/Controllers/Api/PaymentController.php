<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\VnpayService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    // Buyer bấm thanh toán VNPay → trả URL redirect
    public function pay(Request $request, Order $order)
    {
        if ($order->buyer_id !== auth()->id()) {
            abort(403, 'Không phải đơn của bạn');
        }
        // 'refunded' = đã trả rồi được hoàn → không cho trả lại (trước đây chỉ chặn 'paid')
        if (in_array($order->payment_status, ['paid', 'refunded'], true)) {
            return response()->json(['response' => 'error', 'message' => 'Đơn đã thanh toán'], 422);
        }
        if ($order->payment_method !== 'vnpay') {
            return response()->json(['response' => 'error', 'message' => 'Đơn này không thanh toán online'], 422);
        }

        // chỉ thu phần chưa hủy; hủy hết thì không còn gì để trả (trước đây vẫn tạo link trả cả đơn)
        $amount = (new PaymentService())->payableAmount($order);
        if ($amount <= 0) {
            return response()->json(['response' => 'error', 'message' => 'Đơn đã hủy, không cần thanh toán'], 422);
        }

        $payment = Payment::create([
            'order_id' => $order->id,
            'gateway'  => 'vnpay',
            'amount'   => $amount,
            'status'   => 'pending',
        ]);

        $url = (new VnpayService())->createPaymentUrl($payment, $request->ip());

        return response()->json(['response' => 'success', 'pay_url' => $url]);
    }

    // VNPay redirect trình duyệt buyer về đây sau khi trả
    public function vnpayReturn(Request $request)
    {
        $result = (new PaymentService())->handleVnpayCallback($request->query());

        // RspCode chỉ nói "server đã xử lý callback hợp lệ", KHÔNG nói "khách đã trả tiền":
        // khách bấm Hủy trên VNPay vẫn ra 00 (ghi nhận thất bại xong), còn IPN về trước thì Return
        // nhận 02 dù đã trả. Trước đây lấy RspCode làm kết quả → báo ngược. Giờ hỏi thẳng giao dịch.
        $payment = in_array($result['RspCode'], ['00', '02'], true)
            ? Payment::find($request->query('vnp_TxnRef'))
            : null;
        $paid = $payment?->status === 'success';

        return response()->json([
            'response'   => $paid ? 'success' : 'error',
            'paid'       => $paid,
            // đã trả nhưng đơn đổi trong lúc trả (hủy / trả trùng) → sàn sẽ hoàn phần thừa
            'refund_due' => (bool) $payment?->refund_due,
            'message'    => $paid ? 'Thanh toán thành công'
                : ($payment ? 'Giao dịch không thành công hoặc đã bị hủy.' : $result['Message']),
        ]);
    }

    // VNPay server gọi server (nguồn sự thật) — phải trả đúng format RspCode
    public function vnpayIpn(Request $request)
    {
        return response()->json((new PaymentService())->handleVnpayCallback($request->query()));
    }
}
