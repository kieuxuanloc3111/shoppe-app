import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import api, { errorMessage, money, variantLabel } from '../api';
import { useStore } from '../store';
import { Empty, Loading, Notice } from '../components/ui';
import { groupByShop } from './Cart';

export default function Checkout() {
  const { user, cart, cartLoaded, refreshCart } = useStore();
  const navigate = useNavigate();
  const [form, setForm] = useState({
    receiver_name: user?.name || '',
    receiver_phone: user?.phone || '',
    receiver_address: user?.address || '',
    payment_method: 'cod',
  });
  const [error, setError] = useState(null);
  const [busy, setBusy] = useState(false);
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }));

  if (!cartLoaded) return <Loading />;
  if (cart.items.length === 0 && !busy) {
    return (
      <Empty title="Chưa có gì để đặt" action={<Link className="btn" to="/search">Tìm sản phẩm</Link>}>
        Giỏ hàng đang trống. Thêm sản phẩm rồi quay lại đây để đặt hàng.
      </Empty>
    );
  }

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true);
    setError(null);
    try {
      const { data } = await api.post('/checkout', form);
      const order = data.data;
      await refreshCart();
      if (form.payment_method === 'vnpay') {
        try {
          const pay = await api.post(`/orders/${order.id}/pay`);
          window.location.assign(pay.data.pay_url);
          return;
        } catch (err) {
          navigate(`/orders/${order.id}`, { state: { notice: `Đã tạo đơn nhưng chưa mở được VNPay: ${errorMessage(err)} Bạn có thể thanh toán lại ở đây.` } });
          return;
        }
      }
      navigate(`/orders/${order.id}`, { state: { notice: 'Đặt hàng thành công. Người bán sẽ xác nhận đơn sớm.' } });
    } catch (err) {
      setError(errorMessage(err));
      setBusy(false);
    }
  };

  return (
    <>
      <div className="page-head"><h1>Đặt hàng</h1></div>
      <form className="split" onSubmit={submit}>
        <div className="stack">
          <section className="panel form" aria-labelledby="addr">
            <h2 id="addr" style={{ fontSize: 20 }}>Địa chỉ nhận hàng</h2>
            <div className="form-row">
              <label className="field"><span>Họ tên người nhận</span>
                <input required maxLength={255} autoComplete="name" value={form.receiver_name} onChange={set('receiver_name')} />
              </label>
              <label className="field"><span>Số điện thoại</span>
                <input required maxLength={20} type="tel" autoComplete="tel" value={form.receiver_phone} onChange={set('receiver_phone')} />
              </label>
            </div>
            <label className="field"><span>Địa chỉ</span>
              <textarea required maxLength={500} rows={3} style={{ minHeight: 88 }} autoComplete="street-address" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành" value={form.receiver_address} onChange={set('receiver_address')} />
            </label>
          </section>

          <fieldset className="panel form" style={{ margin: 0 }}>
            <legend className="sr-only">Phương thức thanh toán</legend>
            <h2 style={{ fontSize: 20 }} aria-hidden="true">Thanh toán</h2>
            <div className="pay-opts">
              <label className="pay-opt">
                <input type="radio" name="pm" value="cod" checked={form.payment_method === 'cod'} onChange={set('payment_method')} />
                <div><strong>Trả tiền khi nhận hàng</strong><span>Thanh toán tiền mặt cho người giao.</span></div>
              </label>
              <label className="pay-opt">
                <input type="radio" name="pm" value="vnpay" checked={form.payment_method === 'vnpay'} onChange={set('payment_method')} />
                <div><strong>VNPay</strong><span>Thẻ ATM, thẻ quốc tế hoặc QR. Bạn sẽ được chuyển sang VNPay để trả.</span></div>
              </label>
            </div>
          </fieldset>

          <section className="panel" aria-labelledby="items">
            <h2 id="items" style={{ fontSize: 20, marginBottom: 8 }}>Sản phẩm</h2>
            {groupByShop(cart.items).map(({ shop, items }) => (
              <div key={shop.id} style={{ marginTop: 12 }}>
                <strong className="small">{shop.name}</strong>
                {items.map((it) => (
                  <div key={it.id} className="line" style={{ padding: '10px 0' }}>
                    <div className="line__info">
                      <div>{it.product.name}</div>
                      <div className="line__var num">{[variantLabel(it.option_values), `${it.qty} × ${money(it.price)}`].filter(Boolean).join(' — ')}</div>
                    </div>
                    <span className="line__price">{money(it.line_total)}</span>
                  </div>
                ))}
              </div>
            ))}
          </section>
        </div>

        <aside className="panel summary" aria-label="Tổng tiền">
          <h2 style={{ fontSize: 20 }}>Tổng tiền</h2>
          <dl>
            <dt>Tạm tính</dt><dd>{money(cart.total)}</dd>
            <dt>Cần trả</dt><dd className="total">{money(cart.total)}</dd>
          </dl>
          {error && <div style={{ marginBottom: 12 }}><Notice>{error}</Notice></div>}
          <button className="btn btn--block" disabled={busy}>
            {busy ? 'Đang đặt hàng…' : form.payment_method === 'vnpay' ? 'Đặt hàng và thanh toán' : 'Đặt hàng'}
          </button>
          <p className="small muted" style={{ marginTop: 10 }}>Đơn có sản phẩm từ nhiều gian hàng sẽ được tách theo từng gian hàng.</p>
        </aside>
      </form>
    </>
  );
}
