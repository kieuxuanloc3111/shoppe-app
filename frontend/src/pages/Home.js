import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import api from '../api';
import { useStore } from '../store';
import { Empty, LoadError, ProductGrid, useLoad } from '../components/ui';

export default function Home() {
  const { categories, isSeller } = useStore();
  const navigate = useNavigate();
  const [q, setQ] = useState('');
  const { data, error, loading, reload } = useLoad(
    () => api.get('/advanced-search', { params: { per_page: 20 } }).then((r) => r.data.data),
    []
  );

  const submit = (e) => {
    e.preventDefault();
    navigate(q.trim() ? `/search?q=${encodeURIComponent(q.trim())}` : '/search');
  };

  return (
    <>
      <section className="hero reveal" aria-labelledby="hero-title">
        <h1 id="hero-title" style={{ '--i': 0 }}>Hôm nay bạn cần mua gì?</h1>
        <p className="hero__lede" style={{ '--i': 1 }}>
          Mỗi món trên Shoppe do một gian hàng đăng bán, tự niêm yết giá và tự giao tới bạn.
        </p>
        <form className="hero__search" role="search" onSubmit={submit} style={{ '--i': 2 }}>
          <label htmlFor="hero-q" className="sr-only">Tìm sản phẩm</label>
          <input id="hero-q" type="search" placeholder="Tên sản phẩm, tác giả, thương hiệu…" value={q} onChange={(e) => setQ(e.target.value)} />
          <button className="btn" type="submit">Tìm kiếm</button>
        </form>
        {categories.length > 0 && (
          <div className="chips" style={{ '--i': 3 }}>
            {categories.map((c) => (
              <Link key={c.id} className="chip" to={`/search?category=${c.id}`}>{c.name}</Link>
            ))}
          </div>
        )}
      </section>

      <section aria-labelledby="new-title">
        <div className="section-head">
          <h2 id="new-title">Mới lên kệ</h2>
          {data?.total > 0 && <Link to="/search">Xem tất cả</Link>}
        </div>
        {error ? (
          <LoadError error={error} onRetry={reload} />
        ) : !loading && data.data.length === 0 ? (
          <Empty
            title="Chưa có sản phẩm nào được bày bán"
            action={<Link className="btn" to={isSeller ? '/seller/products/new' : '/seller/open'}>{isSeller ? 'Đăng sản phẩm đầu tiên' : 'Mở gian hàng'}</Link>}
          >
            Khi người bán đăng sản phẩm, chúng sẽ hiện ở đây.
          </Empty>
        ) : (
          <ProductGrid items={data?.data || []} loading={loading} />
        )}
      </section>
    </>
  );
}
