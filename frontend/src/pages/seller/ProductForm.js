import { lazy, Suspense, useEffect, useMemo, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import api, { errorMessage, productImage } from '../../api';
import { useStore } from '../../store';
import { LoadError, Loading, Notice, useLoad } from '../../components/ui';
// Quill nặng (~70 KB gzip) → chỉ tải khi người bán mở form
const RichEditor = lazy(() => import('../../components/RichEditor'));

const flatten = (nodes, depth = 0) =>
  nodes.flatMap((n) => [{ ...n, depth }, ...flatten(n.children || [], depth + 1)]);

const splitValues = (text) => [...new Set(text.split(',').map((s) => s.trim()).filter(Boolean))];

// tổ hợp mọi giá trị của các nhóm phân loại → [{Màu:'Đỏ', Size:'M'}, ...]
const combos = (opts) =>
  opts.reduce((acc, o) => acc.flatMap((c) => o.values.map((v) => ({ ...c, [o.name]: v }))), [{}]);

const keyOf = (opts, ov) => JSON.stringify(opts.map((o) => ov?.[o.name] ?? null));

export default function ProductForm() {
  const { id } = useParams();
  const meta = useLoad(() => api.get('/category-brand').then((r) => r.data), []);
  const product = useLoad(() => (id ? api.get(`/user/product/${id}`).then((r) => r.data.data) : Promise.resolve(null)), [id]);

  if (meta.loading || product.loading) return <Loading />;
  if (meta.error) return <LoadError error={meta.error} onRetry={meta.reload} />;
  if (product.error) return <LoadError error={product.error} onRetry={product.reload} />;
  return <Form key={id || 'new'} product={product.data} brands={meta.data.brand || []} />;
}

function Form({ product, brands }) {
  const { categories } = useStore();
  const navigate = useNavigate();
  const [f, setF] = useState({
    name: product?.name || '',
    category_id: product?.category_id ? String(product.category_id) : '',
    brand_id: product?.brand_id ? String(product.brand_id) : '',
    description: product?.description || '',
  });
  const [options, setOptions] = useState(
    (product?.options || []).map((o) => ({ name: o.name, text: (o.values || []).join(', ') }))
  );
  // giá/tồn kho theo từng tổ hợp, giữ lại khi đổi nhóm phân loại
  const [rows, setRows] = useState(() => {
    const opts = (product?.options || []).map((o) => ({ name: o.name }));
    const m = {};
    for (const v of product?.variants || []) {
      m[keyOf(opts, v.option_values)] = { price: String(Math.round(Number(v.price))), stock: String(v.stock), sku: v.sku || '' };
    }
    return m;
  });
  const [removed, setRemoved] = useState([]);
  const [files, setFiles] = useState([]);
  const [error, setError] = useState(null);
  const [busy, setBusy] = useState(false);

  const cleanOptions = useMemo(
    () => options.map((o) => ({ name: o.name.trim(), values: splitValues(o.text) })).filter((o) => o.name && o.values.length),
    [options]
  );
  const variantList = useMemo(() => combos(cleanOptions), [cleanOptions]);
  const previews = useMemo(() => files.map((file) => URL.createObjectURL(file)), [files]);
  useEffect(() => () => previews.forEach(URL.revokeObjectURL), [previews]);

  const setRow = (key, field, value) => setRows((r) => ({ ...r, [key]: { price: '', stock: '', sku: '', ...r[key], [field]: value } }));
  const setOpt = (i, field, value) => setOptions((os) => os.map((o, j) => (j === i ? { ...o, [field]: value } : o)));

  const submit = async (e) => {
    e.preventDefault();
    const names = cleanOptions.map((o) => o.name);
    if (new Set(names).size !== names.length) return setError('Tên các nhóm phân loại phải khác nhau.');

    const variants = variantList.map((ov) => {
      const r = rows[keyOf(cleanOptions, ov)] || {};
      return { price: r.price, stock: r.stock, sku: r.sku || null, option_values: cleanOptions.length ? ov : null };
    });

    const body = new FormData();
    Object.entries(f).forEach(([k, v]) => body.append(k, v));
    body.append('options', JSON.stringify(cleanOptions));
    body.append('variants', JSON.stringify(variants));
    files.forEach((file) => body.append('file[]', file));
    removed.forEach((rid) => body.append('remove_images[]', rid));

    setBusy(true);
    setError(null);
    try {
      await api.post(product ? `/user/product/update/${product.id}` : '/user/product/add', body);
      navigate('/seller/products', { state: { notice: product ? `Đã lưu “${f.name}”.` : `Đã đăng “${f.name}”.` } });
    } catch (err) {
      setError(errorMessage(err));
      setBusy(false);
    }
  };

  const bind = (k) => ({ value: f[k], onChange: (e) => setF({ ...f, [k]: e.target.value }) });

  return (
    <form className="stack" onSubmit={submit} style={{ maxWidth: 880 }}>
      <h2>{product ? 'Sửa sản phẩm' : 'Thêm sản phẩm'}</h2>

      <section className="panel form">
        <label className="field"><span>Tên sản phẩm</span><input required maxLength={255} {...bind('name')} /></label>
        <div className="form-row">
          <label className="field"><span>Danh mục</span>
            <select required {...bind('category_id')}>
              <option value="">Chọn danh mục</option>
              {flatten(categories).map((c) => <option key={c.id} value={c.id}>{'  '.repeat(c.depth * 2)}{c.name}</option>)}
            </select>
          </label>
          <label className="field"><span>Thương hiệu</span>
            <select required {...bind('brand_id')}>
              <option value="">Chọn thương hiệu</option>
              {brands.map((b) => <option key={b.id} value={b.id}>{b.brand}</option>)}
            </select>
            {brands.length === 0 && <small>Sàn chưa có thương hiệu nào — nhờ quản trị sàn thêm trước.</small>}
          </label>
        </div>
        <div className="field">
          <span id="desc-label">Mô tả</span>
          <Suspense fallback={<Loading />}><RichEditor
            labelledBy="desc-label"
            value={f.description}
            onChange={(html) => setF((s) => ({ ...s, description: html }))}
            placeholder="Chất liệu, kích thước, tình trạng, điều người mua cần biết"
          /></Suspense>
        </div>
      </section>

      <section className="panel form" aria-labelledby="img-h">
        <h3 id="img-h">Ảnh</h3>
        {(product?.images?.length > 0 || previews.length > 0) && (
          <div className="img-list">
            {(product?.images || []).map((im) => {
              const off = removed.includes(im.id);
              return (
                <div key={im.id} className={`img-item${off ? ' is-removed' : ''}`}>
                  <img src={productImage(im.url)} alt="" />
                  <button type="button" className={`linkbtn${off ? '' : ' linkbtn--danger'}`}
                    onClick={() => setRemoved((r) => (off ? r.filter((x) => x !== im.id) : [...r, im.id]))}>
                    {off ? 'Giữ lại' : 'Bỏ ảnh'}
                  </button>
                </div>
              );
            })}
            {previews.map((src, i) => (
              <div key={src} className="img-item">
                <img src={src} alt="" />
                <button type="button" className="linkbtn linkbtn--danger" onClick={() => setFiles((fs) => fs.filter((_, j) => j !== i))}>Bỏ ảnh</button>
              </div>
            ))}
          </div>
        )}
        <label className="field"><span>Thêm ảnh</span>
          <input type="file" accept="image/*" multiple onChange={(e) => { setFiles((fs) => [...fs, ...e.target.files]); e.target.value = ''; }} />
          <small>Ảnh đầu tiên là ảnh bìa trên trang danh sách.</small>
        </label>
      </section>

      <section className="panel form" aria-labelledby="opt-h">
        <div>
          <h3 id="opt-h">Phân loại</h3>
          <p className="muted small" style={{ marginTop: 4 }}>Ví dụ nhóm “Màu” với giá trị “Đỏ, Xanh”. Bỏ trống nếu sản phẩm chỉ có một loại.</p>
        </div>
        {options.length > 0 && (
          <div className="opt-editor">
            {options.map((o, i) => (
              <div className="opt-row" key={i}>
                <label className="field"><span>Tên nhóm</span><input value={o.name} placeholder="Màu" onChange={(e) => setOpt(i, 'name', e.target.value)} /></label>
                <label className="field"><span>Các giá trị, cách nhau bởi dấu phẩy</span><input value={o.text} placeholder="Đỏ, Xanh, Trắng" onChange={(e) => setOpt(i, 'text', e.target.value)} /></label>
                <button type="button" className="btn btn--danger btn--sm" onClick={() => setOptions((os) => os.filter((_, j) => j !== i))}>Xóa nhóm</button>
              </div>
            ))}
          </div>
        )}
        {options.length < 3 && (
          <div><button type="button" className="btn btn--ghost btn--sm" onClick={() => setOptions((os) => [...os, { name: '', text: '' }])}>Thêm nhóm phân loại</button></div>
        )}

        <div className="table-wrap variant-table">
          <table>
            <thead>
              <tr>
                {cleanOptions.length > 0 && <th>Phân loại</th>}
                <th>Giá (₫)</th><th>Tồn kho</th><th>Mã SKU</th>
              </tr>
            </thead>
            <tbody>
              {variantList.map((ov) => {
                const key = keyOf(cleanOptions, ov);
                const r = rows[key] || {};
                const label = Object.values(ov).join(' / ');
                return (
                  <tr key={key}>
                    {cleanOptions.length > 0 && <td>{label}</td>}
                    <td><input type="number" required min="0" step="1" inputMode="numeric" aria-label={`Giá ${label}`} value={r.price ?? ''} onChange={(e) => setRow(key, 'price', e.target.value)} /></td>
                    <td><input type="number" required min="0" step="1" inputMode="numeric" aria-label={`Tồn kho ${label}`} value={r.stock ?? ''} onChange={(e) => setRow(key, 'stock', e.target.value)} /></td>
                    <td><input aria-label={`SKU ${label}`} value={r.sku ?? ''} onChange={(e) => setRow(key, 'sku', e.target.value)} placeholder="Không bắt buộc" /></td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      </section>

      <Notice>{error}</Notice>
      <div className="actions">
        <button className="btn" disabled={busy}>{busy ? 'Đang lưu…' : product ? 'Lưu thay đổi' : 'Đăng sản phẩm'}</button>
        <Link className="btn btn--ghost" to="/seller/products">Hủy</Link>
      </div>
    </form>
  );
}
