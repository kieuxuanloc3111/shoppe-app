import { useSearchParams } from 'react-router-dom';
import api, { number } from '../api';
import { useStore } from '../store';
import { Empty, LoadError, Pager, ProductGrid, useLoad } from '../components/ui';

const PRICES = [
  ['0-100000', `Dưới ${number(100000)}₫`],
  ['100000-300000', `${number(100000)}₫ – ${number(300000)}₫`],
  ['300000-1000000', `${number(300000)}₫ – ${number(1000000)}₫`],
  ['1000000-999999999999', `Trên ${number(1000000)}₫`],
];

// cây → danh sách phẳng kèm độ sâu
const flatten = (nodes, depth = 0) =>
  nodes.flatMap((n) => [{ ...n, depth }, ...flatten(n.children || [], depth + 1)]);

function findName(nodes, id) {
  return flatten(nodes).find((c) => String(c.id) === String(id))?.name;
}

export default function Search() {
  const { categories } = useStore();
  const [params, setParams] = useSearchParams();
  const q = params.get('q') || '';
  const category = params.get('category') || '';
  const price = params.get('price') || '';
  const brand = params.get('brand') || '';
  const page = Number(params.get('page') || 1);

  const { data, error, loading, reload } = useLoad(
    () =>
      api
        .get('/advanced-search', {
          params: { name: q || undefined, category_id: category || undefined, price_range: price || undefined, brand_id: brand || undefined, page, per_page: 20 },
        })
        .then((r) => r.data),
    [q, category, price, brand, page]
  );

  const set = (key, value) => {
    const next = new URLSearchParams(params);
    value ? next.set(key, value) : next.delete(key);
    if (key !== 'page') next.delete('page');
    setParams(next);
  };

  const result = data?.data;
  const catName = category && findName(categories, category);
  const title = q ? `Kết quả cho “${q}”` : catName || 'Tất cả sản phẩm';
  const hasFilter = category || price || brand;

  const filters = (
    <div className="filters">
      <fieldset>
        <legend>Danh mục</legend>
        <label className="opt"><input type="radio" name="cat" checked={!category} onChange={() => set('category', '')} />Tất cả</label>
        {flatten(categories).map((c) => (
          <label key={c.id} className={`opt${c.depth ? ' opt--child' : ''}`} style={{ paddingLeft: c.depth * 22 }}>
            <input type="radio" name="cat" checked={String(c.id) === category} onChange={() => set('category', String(c.id))} />
            {c.name}
          </label>
        ))}
      </fieldset>
      <fieldset>
        <legend>Khoảng giá</legend>
        <label className="opt"><input type="radio" name="price" checked={!price} onChange={() => set('price', '')} />Mọi mức giá</label>
        {PRICES.map(([v, l]) => (
          <label key={v} className="opt"><input type="radio" name="price" checked={price === v} onChange={() => set('price', v)} />{l}</label>
        ))}
      </fieldset>
      {data?.brands?.length > 0 && (
        <fieldset>
          <legend>Thương hiệu</legend>
          <label className="opt"><input type="radio" name="brand" checked={!brand} onChange={() => set('brand', '')} />Tất cả</label>
          {data.brands.map((b) => (
            <label key={b.id} className="opt"><input type="radio" name="brand" checked={String(b.id) === brand} onChange={() => set('brand', String(b.id))} />{b.name}</label>
          ))}
        </fieldset>
      )}
      {hasFilter && (
        <button className="linkbtn" style={{ justifySelf: 'start' }} onClick={() => setParams(q ? { q } : {})}>Bỏ tất cả bộ lọc</button>
      )}
    </div>
  );

  return (
    <>
      <div className="page-head">
        <div>
          <h1>{title}</h1>
          {result && <p className="num">{number(result.total)} sản phẩm</p>}
        </div>
      </div>
      <div className="listing">
        <aside aria-label="Bộ lọc">{filters}</aside>
        <section aria-live="polite">
          {error ? (
            <LoadError error={error} onRetry={reload} />
          ) : !loading && result.data.length === 0 ? (
            <Empty
              title="Không có sản phẩm phù hợp"
              action={hasFilter || q ? <button className="btn btn--ghost btn--sm" onClick={() => setParams({})}>Xem tất cả sản phẩm</button> : null}
            >
              {q ? 'Thử từ khóa ngắn hơn hoặc bỏ bớt bộ lọc.' : 'Thử bỏ bớt bộ lọc để thấy thêm sản phẩm.'}
            </Empty>
          ) : (
            <>
              <ProductGrid items={result?.data || []} loading={loading} count={8} />
              {result && <Pager page={result.current_page} last={result.last_page} onChange={(p) => set('page', String(p))} />}
            </>
          )}
        </section>
      </div>
    </>
  );
}
