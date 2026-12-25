import axios from 'axios';
import DOMPurify from 'dompurify';

// Địa chỉ backend — chỉ khai báo ở đây.
export const API_ORIGIN = process.env.REACT_APP_API_ORIGIN || 'http://127.0.0.1:9000';

const api = axios.create({
  baseURL: `${API_ORIGIN}/api/v1`,
  headers: { Accept: 'application/json' },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token');
  if (token) config.headers.Authorization = `Bearer ${token}`;
  return config;
});

// Token hết hạn / bị thu hồi → báo cho store đăng xuất.
api.interceptors.response.use(
  (res) => res,
  (err) => {
    if (err.response?.status === 401 && localStorage.getItem('token')) {
      localStorage.removeItem('token');
      window.dispatchEvent(new Event('auth:expired'));
    }
    return Promise.reject(err);
  }
);

export default api;

/* ===== helpers dùng chung ===== */

const vnd = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 });
export const money = (n) => `${vnd.format(Math.round(Number(n) || 0))}₫`;
export const number = (n) => vnd.format(Math.round(Number(n) || 0));

export const productImage = (url) => (url ? `${API_ORIGIN}/upload/product/${url}` : null);
export const avatarImage = (name) => (name ? `${API_ORIGIN}/uploads/avatars/${name}` : null);
export const assetUrl = (path) =>
  !path ? null : /^https?:\/\//.test(path) ? path : `${API_ORIGIN}/${String(path).replace(/^\/+/, '')}`;

// Thông báo lỗi dễ hiểu từ mọi kiểu response của backend.
export function errorMessage(err, fallback = 'Có lỗi xảy ra. Thử lại sau ít phút.') {
  if (!err?.response) return 'Không kết nối được máy chủ. Kiểm tra mạng hoặc backend rồi thử lại.';
  const d = err.response.data || {};
  if (d.errors) {
    const first = Object.values(d.errors).flat()[0];
    if (first) return first;
  }
  if (err.response.status === 403) return d.message || 'Bạn không có quyền làm việc này.';
  if (err.response.status === 404) return 'Không tìm thấy nội dung này.';
  // backend giới hạn số lần thử (VD đăng nhập 5 lần/phút)
  if (err.response.status === 429) return 'Bạn thử quá nhiều lần. Đợi khoảng 1 phút rồi thử lại.';
  return d.message || fallback;
}

export const formatDate = (s) =>
  s ? new Date(s).toLocaleString('vi-VN', { dateStyle: 'medium', timeStyle: 'short' }) : '';

export const ORDER_STATUS = {
  pending: 'Chờ xác nhận',
  confirmed: 'Đã xác nhận',
  shipping: 'Đang giao',
  delivered: 'Đã giao',
  completed: 'Hoàn tất',
  cancelled: 'Đã hủy',
};

export const PAYMENT_STATUS = {
  pending: 'Chưa thanh toán',
  paid: 'Đã thanh toán',
  failed: 'Thanh toán lỗi',
  refunded: 'Đã hoàn tiền',
};

export const PAYMENT_METHOD = { cod: 'Trả tiền khi nhận hàng', vnpay: 'VNPay' };

// "Màu: Đỏ, Size: M"
export const variantLabel = (optionValues) =>
  optionValues && typeof optionValues === 'object'
    ? Object.entries(optionValues).map(([k, v]) => `${k}: ${v}`).join(', ')
    : '';

// HTML từ trình soạn thảo (mô tả của seller, bài blog) → lọc XSS trước khi render
export const safeHtml = (html) => ({ __html: DOMPurify.sanitize(html || '') });
// mô tả cũ dạng text thuần vẫn hiển thị được (giữ xuống dòng)
export const isHtml = (s) => /<[a-z][\s\S]*>/i.test(s || '');
