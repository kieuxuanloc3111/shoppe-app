import { Link, useLocation } from 'react-router-dom';
import api, { money } from '../api';
import { LoadError, Loading, useLoad } from '../components/ui';

// VNPay chuyển trình duyệt về đây (cấu hình VNP_RETURN_URL) → gửi nguyên query cho backend kiểm chữ ký.
export default function VnpayReturn() {
  const { search } = useLocation();
  const { data, error, loading, reload } = useLoad(
    () => (search ? api.get(`/payment/vnpay/return${search}`).then((r) => r.data) : Promise.resolve(null)),
    [search]
  );
  const amount = Number(new URLSearchParams(search).get('vnp_Amount') || 0) / 100;

  if (!search) {
    return <LoadError error={{ response: { data: { message: 'Không có thông tin thanh toán từ VNPay. Mở lại đơn và thanh toán lại.' } } }} />;
  }
  if (loading) return <Loading>Đang xác nhận thanh toán với VNPay…</Loading>;
  if (error) return <LoadError error={error} onRetry={reload} />;

  return (
    <div className="panel panel--narrow stack" role="status">
      {data.paid ? (
        <>
          <h1 style={{ fontSize: 28 }}>Thanh toán thành công</h1>
          <p>VNPay đã xác nhận bạn trả <strong className="num">{money(amount)}</strong>. Người bán sẽ chuẩn bị và giao hàng.</p>
          {/* đơn đổi trong lúc đang trả (hủy bớt / trả trùng) → backend đánh dấu cần hoàn phần thừa */}
          {data.refund_due && <p>Đơn đã thay đổi trong lúc bạn thanh toán. Sàn sẽ hoàn lại phần tiền không dùng tới.</p>}
        </>
      ) : (
        <>
          <h1 style={{ fontSize: 28 }}>Thanh toán chưa hoàn tất</h1>
          <p>{data.message || 'VNPay không xác nhận giao dịch.'} Đơn vẫn được giữ — mở đơn để thanh toán lại hoặc hủy.</p>
        </>
      )}
      <div className="actions">
        <Link className="btn" to="/orders">Xem đơn mua</Link>
        <Link className="btn btn--ghost" to="/">Về trang chủ</Link>
      </div>
    </div>
  );
}
