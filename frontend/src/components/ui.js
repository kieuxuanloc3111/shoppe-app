import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { money, number, productImage, errorMessage } from '../api';

// Tải dữ liệu khi mount / khi deps đổi. fn nhận không tham số, trả Promise dữ liệu.
export function useLoad(fn, deps) {
  const [state, setState] = useState({ data: null, error: null, loading: true });
  // eslint-disable-next-line react-hooks/exhaustive-deps
  const run = useCallback(fn, deps);
  const load = useCallback(() => {
    let alive = true;
    setState((s) => ({ ...s, loading: true, error: null }));
    run()
      .then((data) => alive && setState({ data, error: null, loading: false }))
      .catch((e) => alive && setState({ data: null, error: e, loading: false }));
    return () => { alive = false; };
  }, [run]);
  useEffect(load, [load]);
  return { ...state, reload: load };
}

export function PriceTag({ min, max, size, from }) {
  const lo = Number(min);
  const hi = Number(max ?? min);
  const range = hi > lo;
  return (
    <span className={`tag${size === 'lg' ? ' tag--lg' : ''}`}>
      {range && from && <span className="tag__from">từ</span>}
      {number(lo)}<span className="tag__cur">₫</span>
      {range && !from && <> – {number(hi)}<span className="tag__cur">₫</span></>}
    </span>
  );
}

export function Thumb({ src, name, className = '', alt }) {
  if (!src) {
    const a11y = alt === '' ? { 'aria-hidden': true } : { role: 'img', 'aria-label': alt ?? `Chưa có ảnh: ${name}` };
    return (
      <div className={`thumb thumb--ph ${className}`} {...a11y}>
        {(name || '?').trim().charAt(0).toUpperCase()}
      </div>
    );
  }
  return <img className={`thumb ${className}`} src={src} alt={alt ?? name} loading="lazy" />;
}

export function ProductCard({ p }) {
  const stock = (p.variants || []).reduce((s, v) => s + Number(v.stock || 0), 0);
  const hasVariants = (p.variants || []).length > 0;
  return (
    <Link to={`/product/${p.id}`} className="card">
      <div className="card__media">
        <Thumb src={productImage(p.images?.[0]?.url)} name={p.name} alt="" />
        {hasVariants && <PriceTag min={p.price_min} max={p.price_max} from />}
      </div>
      <div className="card__body">
        <span className="card__name">{p.name}</span>
        <span className="card__meta">
          {hasVariants && stock === 0 ? (
            <span className="card__out">Hết hàng</span>
          ) : p.sold_count > 0 ? (
            `Đã bán ${number(p.sold_count)}`
          ) : (
            'Chưa có lượt bán'
          )}
        </span>
      </div>
    </Link>
  );
}

export function ProductGrid({ items, loading, count = 10 }) {
  if (loading) {
    return (
      <div className="grid" aria-busy="true" aria-label="Đang tải sản phẩm">
        {Array.from({ length: count }, (_, i) => <div key={i} className="skeleton" />)}
      </div>
    );
  }
  return (
    <div className="grid">
      {items.map((p) => <ProductCard key={p.id} p={p} />)}
    </div>
  );
}

export function Empty({ title, children, action }) {
  return (
    <div className="empty">
      <h2>{title}</h2>
      {children && <p>{children}</p>}
      {action}
    </div>
  );
}

export function LoadError({ error, onRetry }) {
  return (
    <Empty
      title="Chưa tải được nội dung"
      action={onRetry && <button className="btn btn--ghost btn--sm" onClick={onRetry}>Tải lại</button>}
    >
      {errorMessage(error)}
    </Empty>
  );
}

export function Notice({ kind = 'error', children }) {
  if (!children) return null;
  return (
    <div className={`notice notice--${kind}`} role={kind === 'error' ? 'alert' : 'status'}>
      {children}
    </div>
  );
}

export const Loading = ({ children = 'Đang tải…' }) => <p className="loading" role="status">{children}</p>;

export function Pager({ page, last, onChange }) {
  if (!last || last <= 1) return null;
  return (
    <nav className="pager" aria-label="Phân trang">
      <button className="btn btn--ghost btn--sm" disabled={page <= 1} onClick={() => onChange(page - 1)}>Trang trước</button>
      <span className="num muted small">Trang {page} / {last}</span>
      <button className="btn btn--ghost btn--sm" disabled={page >= last} onClick={() => onChange(page + 1)}>Trang sau</button>
    </nav>
  );
}

export function Qty({ value, max, onChange, disabled, label = 'Số lượng' }) {
  const clamp = (n) => Math.max(1, Math.min(max || 1, n || 1));
  return (
    <div className="qty" role="group" aria-label={label}>
      <button type="button" aria-label="Giảm" disabled={disabled || value <= 1} onClick={() => onChange(clamp(value - 1))}>−</button>
      <input
        type="number" inputMode="numeric" min="1" max={max} value={value} disabled={disabled} aria-label={label}
        onChange={(e) => onChange(clamp(parseInt(e.target.value, 10)))}
      />
      <button type="button" aria-label="Tăng" disabled={disabled || value >= max} onClick={() => onChange(clamp(value + 1))}>+</button>
    </div>
  );
}

export const Status = ({ value, label }) => <span className={`status status--${value}`}>{label}</span>;

export { money };
