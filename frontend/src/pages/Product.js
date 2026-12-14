import { useEffect, useMemo, useState } from 'react';
import { Link, useLocation, useNavigate, useParams } from 'react-router-dom';
import api, { errorMessage, isHtml, number, productImage, safeHtml, variantLabel } from '../api';
import { useStore } from '../store';
import { LoadError, Loading, Notice, PriceTag, Qty, Thumb, useLoad } from '../components/ui';
import NotFound from './NotFound';

const matches = (v, sel) => Object.entries(sel).every(([k, val]) => v.option_values?.[k] === val);

export default function Product() {
  const { id } = useParams();
  const { data: p, error, loading, reload } = useLoad(() => api.get(`/product/detail/${id}`).then((r) => r.data.data), [id]);

  if (loading) return <Loading />;
  if (error?.response?.status === 404) return <NotFound what="sản phẩm" />;
  if (error) return <LoadError error={error} onRetry={reload} />;
  return <ProductView key={p.id} p={p} />;
}

function ProductView({ p }) {
  const { user, setCart } = useStore();
  const navigate = useNavigate();
  const location = useLocation();
  const options = useMemo(() => (p.options || []).filter((o) => o.values?.length), [p.options]);
  const variants = useMemo(() => p.variants || [], [p.variants]);

  // chọn sẵn biến thể đầu tiên còn hàng
  const initial = variants.find((v) => v.stock > 0) || variants[0];
  const [sel, setSel] = useState(() => (options.length ? { ...(initial?.option_values || {}) } : {}));
  const [variantId, setVariantId] = useState(initial?.id);
  const [img, setImg] = useState(0);
  const [qty, setQty] = useState(1);
  const [msg, setMsg] = useState(null);
  const [busy, setBusy] = useState(false);

  const variant = options.length
    ? variants.find((v) => options.every((o) => sel[o.name] && v.option_values?.[o.name] === sel[o.name]))
    : variants.find((v) => v.id === variantId);
  const stock = variant ? Number(variant.stock) : 0;

  useEffect(() => { setQty((q) => Math.max(1, Math.min(q, stock || 1))); }, [stock]);

  const valueInStock = (name, value) =>
    variants.some((v) => v.stock > 0 && matches(v, { ...sel, [name]: value }));

  const add = async (thenGo) => {
    if (!user) return navigate(`/login?next=${encodeURIComponent(location.pathname)}`);
    if (!variant) return setMsg({ kind: 'error', text: 'Chọn đủ phân loại trước khi thêm vào giỏ.' });
    setBusy(true);
    setMsg(null);
    try {
      const { data } = await api.post('/cart', { variant_id: variant.id, qty });
      setCart(data.data);
      if (thenGo) return navigate('/cart');
      setMsg({ kind: 'ok', text: <>Đã thêm {qty} sản phẩm vào giỏ. <Link to="/cart">Xem giỏ hàng</Link></> });
    } catch (e) {
      setMsg({ kind: 'error', text: errorMessage(e) });
    } finally {
      setBusy(false);
    }
  };

  const images = p.images || [];
  const priceMin = variant ? variant.price : p.price_min;
  const priceMax = variant ? variant.price : p.price_max;

  return (
    <>
      <div className="pd">
        <div className="gallery">
          <div className="gallery__main">
            <Thumb src={productImage(images[img]?.url)} name={p.name} />
          </div>
          {images.length > 1 && (
            <div className="gallery__thumbs">
              {images.map((im, i) => (
                <button key={im.id} type="button" aria-label={`Ảnh ${i + 1}`} aria-current={i === img ? 'true' : undefined} onClick={() => setImg(i)}>
                  <img src={productImage(im.url)} alt="" />
                </button>
              ))}
            </div>
          )}
        </div>

        <div>
          {p.shop && <Link className="pd__shop" to={`/shop/${p.shop.slug}`}>{p.shop.name}</Link>}
          <h1>{p.name}</h1>
          <p className="pd__meta num">{p.sold_count > 0 ? `Đã bán ${number(p.sold_count)}` : 'Chưa có lượt bán'}</p>

          <div className="pd__price">
            {variants.length ? <PriceTag min={priceMin} max={priceMax} size="lg" /> : <p className="muted">Người bán chưa niêm yết giá.</p>}
          </div>

          {options.map((o) => (
            <div className="pd__opt" key={o.name} role="group" aria-label={o.name}>
              <div className="pd__opt-name">{o.name}</div>
              <div className="chips">
                {o.values.map((val) => {
                  const on = sel[o.name] === val;
                  const out = !valueInStock(o.name, val);
                  return (
                    <button
                      key={val} type="button" className="chip" aria-pressed={on}
                      style={out && !on ? { opacity: 0.5 } : undefined}
                      title={out ? 'Hết hàng' : undefined}
                      onClick={() => setSel((s) => ({ ...s, [o.name]: val }))}
                    >
                      {val}
                    </button>
                  );
                })}
              </div>
            </div>
          ))}

          {!options.length && variants.length > 1 && (
            <div className="pd__opt" role="group" aria-label="Phân loại">
              <div className="pd__opt-name">Phân loại</div>
              <div className="chips">
                {variants.map((v, i) => (
                  <button key={v.id} type="button" className="chip" aria-pressed={v.id === variantId} onClick={() => setVariantId(v.id)}>
                    {variantLabel(v.option_values) || v.sku || `Loại ${i + 1}`}
                  </button>
                ))}
              </div>
            </div>
          )}

          <div className="pd__buy">
            <Qty value={qty} max={stock} onChange={setQty} disabled={!variant || stock === 0} />
            <span className="muted small num" aria-live="polite">
              {!variant ? 'Chọn phân loại' : stock === 0 ? 'Hết hàng' : `Còn ${number(stock)} sản phẩm`}
            </span>
          </div>
          <div className="pd__buy">
            <button className="btn" disabled={busy || !variant || stock === 0} onClick={() => add(false)}>Thêm vào giỏ</button>
            <button className="btn btn--ghost" disabled={busy || !variant || stock === 0} onClick={() => add(true)}>Mua ngay</button>
          </div>
          {msg && <div style={{ marginTop: 16 }}><Notice kind={msg.kind}>{msg.text}</Notice></div>}
        </div>
      </div>

      <section className="pd__desc">
        <h2>Mô tả sản phẩm</h2>
        {!p.description ? <p className="muted">Người bán chưa viết mô tả cho sản phẩm này.</p>
          : isHtml(p.description) ? <div className="prose" dangerouslySetInnerHTML={safeHtml(p.description)} />
          : <p style={{ whiteSpace: 'pre-line' }}>{p.description}</p>}
      </section>
    </>
  );
}
