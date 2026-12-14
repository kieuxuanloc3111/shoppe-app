import { Link } from 'react-router-dom';

export default function NotFound({ what = 'trang' }) {
  return (
    <section className="nf">
      <span className="tag tag--lg" aria-hidden="true">404</span>
      <h1>Không tìm thấy {what} bạn cần</h1>
      <p>Có thể đường dẫn bị gõ sai, hoặc {what} đã bị gỡ. Thử tìm lại từ trang chủ.</p>
      <div className="actions">
        <Link className="btn" to="/">Về trang chủ</Link>
        <Link className="btn btn--ghost" to="/search">Xem tất cả sản phẩm</Link>
      </div>
    </section>
  );
}
