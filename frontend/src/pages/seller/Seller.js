import { useState } from 'react';
import { Link, Navigate, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import api, { errorMessage, money, number, ORDER_STATUS, productImage } from '../../api';
import { useStore } from '../../store';
import { Empty, LoadError, Loading, Notice, PriceTag, Status, Thumb, useLoad } from '../../components/ui';
import { Progress } from '../Orders';

/* ===== Mở gian hàng ===== */
export function OpenShop() {
  const { shop, refreshMe } = useStore();
  const navigate = useNavigate();
  const [form, setForm] = useState({ name: '', description: '' });
  const [error, setError] = useState(null);
  const [busy, setBusy] = useState(false);

  if (shop) return <Navigate to="/seller/products" replace />;

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true);
    setError(null);
    try {
      await api.post('/shops', form);
      await refreshMe();
      navigate('/seller/products/new', { replace: true });
    } catch (err) {
      setError(errorMessage(err));
      setBusy(false);
    }
  };

  return (
    <div className="panel panel--narrow" style={{ maxWidth: 560 }}>
      <h1 style={{ fontSize: 28 }}>Mở gian hàng</h1>
      <p className="muted" style={{ marginTop: 6 }}>Bạn vẫn mua hàng bằng tài khoản này như bình thường. Tên gian hàng hiện trên mọi sản phẩm bạn đăng.</p>
      <form className="form" style={{ marginTop: 20 }} onSubmit={submit}>
        <label className="field"><span>Tên gian hàng</span>
          <input required maxLength={255} value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
        </label>
        <label className="field"><span>Giới thiệu</span>
          <textarea value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} placeholder="Bạn bán gì, giao ở đâu, cam kết gì với người mua" />
          <small>Không bắt buộc. Hiện trên trang gian hàng.</small>
        </label>
        <Notice>{error}</Notice>
        <button className="btn btn--block" disabled={busy}>{busy ? 'Đang mở…' : 'Mở gian hàng'}</button>
      </form>
    </div>
  );
}

/* ===== Khung kênh người bán ===== */
export function SellerLayout() {
  const { shop, isSeller } = useStore();
  if (!shop) return <Navigate to="/seller/open" replace />;
  if (!isSeller) {
    return (
      <Empty title={shop.status === 'pending' ? 'Gian hàng đang chờ duyệt' : 'Gian hàng đang bị tạm ngưng'}>
        Bạn chưa thể đăng sản phẩm hay xử lý đơn lúc này. Liên hệ quản trị sàn nếu cần hỗ trợ.
      </Empty>
    );
  }
  return (
    <>
      <div className="page-head">
        <div>
          <h1>{shop.name}</h1>
          <p><Link to={`/shop/${shop.slug}`}>Xem trang gian hàng</Link></p>
        </div>
        <Link className="btn" to="/seller/products/new">Thêm sản phẩm</Link>
      </div>
      <nav className="tabs" aria-label="Kênh người bán">
        <NavLink to="/seller/products" end>Sản phẩm</NavLink>
        <NavLink to="/seller/orders">Đơn hàng</NavLink>
        <NavLink to="/seller/shop">Thông tin gian hàng</NavLink>
      </nav>
      <Outlet />
    </>
  );
}

/* ===== Sản phẩm của tôi ===== */
export function SellerProducts() {
  const { state } = useLocation();
  const { data, error, loading, reload } = useLoad(() => api.get('/user/my-product').then((r) => r.data.data), []);
  const [msg, setMsg] = useState(state?.notice ? { kind: 'ok', text: state.notice } : null);

  const remove = async (p) => {
    if (!window.confirm(`Xóa sản phẩm “${p.name}”? Người mua sẽ không còn thấy sản phẩm này.`)) return;
    try {
      await api.get(`/user/product/delete/${p.id}`);
      setMsg({ kind: 'ok', text: `Đã xóa “${p.name}”.` });
      reload();
    } catch (e) {
      setMsg({ kind: 'error', text: errorMessage(e) });
    }
  };

  if (loading && !data) return <Loading />;
  if (error) return <LoadError error={error} onRetry={reload} />;
  return (
    <div className="stack">
      {msg && <Notice kind={msg.kind}>{msg.text}</Notice>}
      {data.length === 0 ? (
        <Empty title="Gian hàng chưa có sản phẩm" action={<Link className="btn" to="/seller/products/new">Thêm sản phẩm đầu tiên</Link>}>
          Thêm tên, ảnh, phân loại và giá — sản phẩm sẽ lên kệ ngay.
        </Empty>
      ) : (
        <div className="table-wrap">
          <table>
            <thead>
              <tr><th>Sản phẩm</th><th>Giá</th><th className="num">Tồn kho</th><th className="num">Đã bán</th><th><span className="sr-only">Thao tác</span></th></tr>
            </thead>
            <tbody>
              {data.map((p) => {
                const stock = (p.variants || []).reduce((s, v) => s + Number(v.stock), 0);
                return (
                  <tr key={p.id}>
                    <td>
                      <div className="prod-cell">
                        <Thumb className="thumb--sm" src={productImage(p.images?.[0]?.url)} name={p.name} alt="" />
                        <div>
                          <Link to={`/product/${p.id}`} style={{ color: 'var(--ink)', fontWeight: 500 }}>{p.name}</Link>
                          <div className="small muted">{(p.variants || []).length} phân loại</div>
                        </div>
                      </div>
                    </td>
                    <td>{p.variants?.length ? <PriceTag min={p.price_min} max={p.price_max} /> : '—'}</td>
                    <td className="num">{stock === 0 ? <span style={{ color: 'var(--lacquer)' }}>Hết hàng</span> : number(stock)}</td>
                    <td className="num">{number(p.sold_count)}</td>
                    <td>
                      <div className="actions" style={{ justifyContent: 'flex-end', flexWrap: 'nowrap' }}>
                        <Link className="btn btn--ghost btn--sm" to={`/seller/products/${p.id}/edit`}>Sửa</Link>
                        <button className="btn btn--danger btn--sm" onClick={() => remove(p)}>Xóa</button>
                      </div>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}

/* ===== Đơn hàng của gian hàng ===== */
const NEXT = {
  pending: ['confirm', 'Xác nhận đơn'],
  confirmed: ['ship', 'Giao cho vận chuyển'],
  shipping: ['deliver', 'Đã giao tới người mua'],
};

function SellerOrder({ so, onChanged }) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState(null);
  const step = NEXT[so.status];

  const act = async () => {
    setBusy(true);
    setError(null);
    try {
      await api.post(`/seller/orders/${so.id}/${step[0]}`);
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
        <strong>Đơn #{so.order_id}</strong>
        <Status value={so.status} label={ORDER_STATUS[so.status]} />
      </div>
      {so.receiver && (
        <div style={{ padding: '12px 16px', borderBottom: '1px solid var(--line)' }}>
          <dl className="kv small">
            <dt>Người nhận</dt><dd>{so.receiver.name} — {so.receiver.phone}</dd>
            <dt>Địa chỉ</dt><dd>{so.receiver.address}</dd>
          </dl>
        </div>
      )}
      {so.items.map((it) => (
        <div className="line" key={it.id}>
          <div className="line__info"><div className="line__name">{it.name}</div><div className="line__var num">{it.qty} × {money(it.unit_price)}</div></div>
          <span className="line__price">{money(it.line_total)}</span>
        </div>
      ))}
      <div className="group__foot">
        <Progress status={so.status} />
        <div className="actions">
          <span className="num" style={{ fontWeight: 600 }}>{money(so.subtotal)}</span>
          {step && <button className="btn btn--sm" disabled={busy} onClick={act}>{step[1]}</button>}
        </div>
      </div>
      {error && <div style={{ padding: '0 16px 14px' }}><Notice>{error}</Notice></div>}
    </section>
  );
}

export function SellerOrders() {
  const { data, error, loading, reload } = useLoad(() => api.get('/seller/orders').then((r) => r.data.data), []);
  const [filter, setFilter] = useState('');

  if (loading && !data) return <Loading />;
  if (error) return <LoadError error={error} onRetry={reload} />;
  if (data.length === 0) return <Empty title="Chưa có đơn hàng">Khi người mua đặt sản phẩm của bạn, đơn sẽ hiện ở đây để bạn xác nhận và giao.</Empty>;

  const counts = data.reduce((m, so) => ({ ...m, [so.status]: (m[so.status] || 0) + 1 }), {});
  const shown = filter ? data.filter((so) => so.status === filter) : data;

  return (
    <div className="stack">
      <div className="chips" style={{ marginTop: 0 }} role="group" aria-label="Lọc theo trạng thái">
        <button className="chip" aria-pressed={!filter} onClick={() => setFilter('')}>Tất cả ({data.length})</button>
        {Object.keys(ORDER_STATUS).filter((s) => counts[s]).map((s) => (
          <button key={s} className="chip" aria-pressed={filter === s} onClick={() => setFilter(s)}>{ORDER_STATUS[s]} ({counts[s]})</button>
        ))}
      </div>
      {shown.map((so) => <SellerOrder key={so.id} so={so} onChanged={reload} />)}
    </div>
  );
}

/* ===== Thông tin gian hàng ===== */
export function SellerShop() {
  const { shop, setShop } = useStore();
  const [form, setForm] = useState({ name: shop.name, description: shop.description || '' });
  const [msg, setMsg] = useState(null);
  const [busy, setBusy] = useState(false);

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true);
    setMsg(null);
    try {
      const { data } = await api.put('/seller/shop', { ...form, logo: shop.logo });
      setShop(data.data);
      setMsg({ kind: 'ok', text: 'Đã lưu thay đổi.' });
    } catch (err) {
      setMsg({ kind: 'error', text: errorMessage(err) });
    } finally {
      setBusy(false);
    }
  };

  return (
    <form className="panel form" style={{ maxWidth: 640 }} onSubmit={submit}>
      <label className="field"><span>Tên gian hàng</span>
        <input required maxLength={255} value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
        <small>Đường dẫn gian hàng giữ nguyên khi đổi tên.</small>
      </label>
      <label className="field"><span>Giới thiệu</span>
        <textarea value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} />
      </label>
      {msg && <Notice kind={msg.kind}>{msg.text}</Notice>}
      <div><button className="btn" disabled={busy}>{busy ? 'Đang lưu…' : 'Lưu thay đổi'}</button></div>
    </form>
  );
}
