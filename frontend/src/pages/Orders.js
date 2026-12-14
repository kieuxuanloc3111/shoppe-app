import { useState } from 'react';
import { Link, useLocation, useParams } from 'react-router-dom';
import api, { errorMessage, formatDate, money, ORDER_STATUS, PAYMENT_METHOD, PAYMENT_STATUS } from '../api';
import { Empty, LoadError, Loading, Notice, Status, useLoad } from '../components/ui';
import NotFound from './NotFound';

const FLOW = ['pending', 'confirmed', 'shipping', 'delivered', 'completed'];

export function Progress({ status }) {
  if (status === 'cancelled') return null;
  const at = FLOW.indexOf(status);
  return (
    <ol className="progress" aria-label="Tiến trình đơn">
      {FLOW.map((s, i) => <li key={s} className={i <= at ? 'done' : ''}>{ORDER_STATUS[s]}</li>)}
    </ol>
  );
}

// 1 phần đơn của 1 gian hàng + nút thao tác của người mua
function ShopOrderBlock({ so, onChanged }) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState(null);

  const act = async (action, confirmText) => {
    if (confirmText && !window.confirm(confirmText)) return;
    setBusy(true);
    setError(null);
    try {
      await api.post(`/orders/${so.id}/${action}`);
      onChanged();
    } catch (e) {
      setError(errorMessage(e));
    } finally {
      setBusy(false);
    }
  };

  return (
    <section className="group">
      <div className="group__head">
        {so.shop ? <Link to={`/shop/${so.shop.slug}`}>{so.shop.name}</Link> : <strong>Gian hàng #{so.shop_id}</strong>}
        <Status value={so.status} label={ORDER_STATUS[so.status]} />
      </div>
      {so.items.map((it) => (
        <div className="line" key={it.id}>
          <div className="line__info">
            {it.product_id ? <Link className="line__name" to={`/product/${it.product_id}`}>{it.name}</Link> : <span className="line__name">{it.name}</span>}
            <div className="line__var num">{it.qty} × {money(it.unit_price)}</div>
          </div>
          <span className="line__price">{money(it.line_total)}</span>
        </div>
      ))}
      <div className="group__foot">
        <Progress status={so.status} />
        <div className="actions">
          {['pending', 'confirmed'].includes(so.status) && (
            <button className="btn btn--danger btn--sm" disabled={busy} onClick={() => act('cancel', 'Hủy phần đơn của gian hàng này?')}>Hủy đơn</button>
          )}
          {so.status === 'delivered' && (
            <button className="btn btn--sm" disabled={busy} onClick={() => act('received')}>Đã nhận hàng</button>
          )}
          <span className="num" style={{ fontWeight: 600 }}>{money(so.subtotal)}</span>
        </div>
      </div>
      {error && <div style={{ padding: '0 16px 14px' }}><Notice>{error}</Notice></div>}
    </section>
  );
}

function PayButton({ order }) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState(null);
  const live = order.shop_orders.some((s) => s.status !== 'cancelled');
  if (order.payment_method !== 'vnpay' || !['pending', 'failed'].includes(order.payment_status) || !live) return null;

  const pay = async () => {
    setBusy(true);
    setError(null);
    try {
      const { data } = await api.post(`/orders/${order.id}/pay`);
      window.location.assign(data.pay_url);
    } catch (e) {
      setError(errorMessage(e));
      setBusy(false);
    }
  };
  return (
    <div className="stack">
      <button className="btn" disabled={busy} onClick={pay}>{busy ? 'Đang mở VNPay…' : 'Thanh toán bằng VNPay'}</button>
      <Notice>{error}</Notice>
    </div>
  );
}

function OrderHead({ o, link }) {
  return (
    <div className="order-head">
      <h2>{link ? <Link to={`/orders/${o.id}`}>Đơn #{o.id}</Link> : `Đơn #${o.id}`}</h2>
      <span className="muted small">{formatDate(o.placed_at)}</span>
      <span className="small">{PAYMENT_METHOD[o.payment_method] || o.payment_method}</span>
      <Status value={o.payment_status} label={PAYMENT_STATUS[o.payment_status]} />
      <strong className="num" style={{ marginLeft: 'auto' }}>{money(o.grand_total)}</strong>
    </div>
  );
}

export default function Orders() {
  const { data, error, loading, reload } = useLoad(() => api.get('/orders').then((r) => r.data.data), []);

  return (
    <>
      <div className="page-head"><div><h1>Đơn mua</h1><p>Theo dõi, hủy hoặc xác nhận đã nhận từng phần đơn theo gian hàng.</p></div></div>
      {loading && !data ? <Loading /> : error ? <LoadError error={error} onRetry={reload} /> : data.length === 0 ? (
        <Empty title="Bạn chưa có đơn nào" action={<Link className="btn" to="/search">Bắt đầu mua sắm</Link>}>
          Đơn bạn đặt sẽ hiện ở đây cùng trạng thái giao hàng.
        </Empty>
      ) : (
        <div className="stack">
          {data.map((o) => (
            <article key={o.id} className="stack">
              <OrderHead o={o} link />
              {o.shop_orders.map((so) => <ShopOrderBlock key={so.id} so={so} onChanged={reload} />)}
            </article>
          ))}
        </div>
      )}
    </>
  );
}

export function OrderDetail() {
  const { id } = useParams();
  const { state } = useLocation();
  const { data: o, error, loading, reload } = useLoad(() => api.get(`/orders/${id}`).then((r) => r.data.data), [id]);

  if (loading && !o) return <Loading />;
  if (error?.response?.status === 404 || error?.response?.status === 403) return <NotFound what="đơn hàng" />;
  if (error) return <LoadError error={error} onRetry={reload} />;

  return (
    <div className="stack">
      <p><Link to="/orders">Tất cả đơn mua</Link></p>
      {state?.notice && <Notice kind="ok">{state.notice}</Notice>}
      <OrderHead o={o} />
      <div className="panel">
        <dl className="kv">
          <dt>Người nhận</dt><dd>{o.receiver_name}</dd>
          <dt>Điện thoại</dt><dd>{o.receiver_phone}</dd>
          <dt>Địa chỉ</dt><dd>{o.receiver_address}</dd>
        </dl>
      </div>
      <PayButton order={o} />
      {o.shop_orders.map((so) => <ShopOrderBlock key={so.id} so={so} onChanged={reload} />)}
    </div>
  );
}
