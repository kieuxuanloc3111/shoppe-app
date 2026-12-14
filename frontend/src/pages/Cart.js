import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api, { errorMessage, money, productImage, variantLabel } from '../api';
import { useStore } from '../store';
import { Empty, Loading, Notice, Qty, Thumb } from '../components/ui';

// gom dòng giỏ theo gian hàng (dùng chung cho checkout)
export function groupByShop(items) {
  const groups = new Map();
  for (const it of items) {
    const shop = it.product?.shop || { id: 0, name: 'Gian hàng', slug: null };
    if (!groups.has(shop.id)) groups.set(shop.id, { shop, items: [] });
    groups.get(shop.id).items.push(it);
  }
  return [...groups.values()];
}

export default function Cart() {
  const { cart, cartLoaded, setCart, refreshCart } = useStore();
  const [error, setError] = useState(null);
  const [busy, setBusy] = useState(null);

  useEffect(() => { refreshCart(); }, [refreshCart]);

  const run = async (id, req) => {
    setBusy(id);
    setError(null);
    try {
      const { data } = await req();
      setCart(data.data);
    } catch (e) {
      setError(errorMessage(e));
    } finally {
      setBusy(null);
    }
  };

  if (!cartLoaded) return <Loading />;
  if (cart.items.length === 0) {
    return (
      <>
        <div className="page-head"><h1>Giỏ hàng</h1></div>
        <Empty title="Giỏ hàng đang trống" action={<Link className="btn" to="/search">Tìm sản phẩm</Link>}>
          Thêm sản phẩm từ trang chi tiết, chúng sẽ được giữ ở đây cho tới khi bạn đặt hàng.
        </Empty>
      </>
    );
  }

  const overStock = cart.items.some((i) => i.qty > i.stock);

  return (
    <>
      <div className="page-head"><h1>Giỏ hàng</h1></div>
      <div className="split">
        <div>
          {error && <div style={{ marginBottom: 16 }}><Notice>{error}</Notice></div>}
          {groupByShop(cart.items).map(({ shop, items }) => (
            <section className="group" key={shop.id} aria-label={shop.name}>
              <div className="group__head">
                {shop.slug ? <Link to={`/shop/${shop.slug}`}>{shop.name}</Link> : <strong>{shop.name}</strong>}
              </div>
              {items.map((it) => (
                <div className="line" key={it.id}>
                  <Thumb className="thumb--sm" src={productImage(it.product.image)} name={it.product.name || '?'} alt="" />
                  <div className="line__info">
                    <Link className="line__name" to={`/product/${it.product.id}`}>{it.product.name}</Link>
                    {it.option_values && <div className="line__var">{variantLabel(it.option_values)}</div>}
                    <div className="line__var num">{money(it.price)} / sản phẩm</div>
                    {it.qty > it.stock && (
                      <div className="small" style={{ color: 'var(--lacquer)' }}>
                        {it.stock === 0 ? 'Đã hết hàng — xóa khỏi giỏ để đặt hàng.' : `Chỉ còn ${it.stock} — giảm số lượng để đặt hàng.`}
                      </div>
                    )}
                  </div>
                  <div className="line__ctrl">
                    <Qty
                      value={it.qty} max={Math.max(it.stock, 1)} disabled={busy === it.id}
                      onChange={(qty) => qty !== it.qty && run(it.id, () => api.put(`/cart/${it.id}`, { qty }))}
                    />
                    <span className="line__price">{money(it.line_total)}</span>
                    <button className="linkbtn linkbtn--danger" disabled={busy === it.id} onClick={() => run(it.id, () => api.delete(`/cart/${it.id}`))}>
                      Xóa
                    </button>
                  </div>
                </div>
              ))}
            </section>
          ))}
        </div>

        <aside className="panel summary" aria-label="Tóm tắt">
          <h2 style={{ fontSize: 20 }}>Tóm tắt</h2>
          <dl>
            <dt>Số dòng sản phẩm</dt><dd>{cart.count}</dd>
            <dt>Tạm tính</dt><dd className="total">{money(cart.total)}</dd>
          </dl>
          {overStock ? (
            <p className="small" style={{ color: 'var(--lacquer)' }}>Sửa các dòng vượt tồn kho trước khi đặt hàng.</p>
          ) : (
            <Link className="btn btn--block" to="/checkout">Tiếp tục đặt hàng</Link>
          )}
        </aside>
      </div>
    </>
  );
}
