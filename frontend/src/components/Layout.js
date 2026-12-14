import { useEffect, useRef, useState } from 'react';
import { Link, Navigate, Outlet, useLocation, useNavigate, useSearchParams } from 'react-router-dom';
import { useStore } from '../store';
import { Loading } from './ui';

const SearchIcon = () => (
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" aria-hidden="true">
    <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
  </svg>
);
const CartIcon = () => (
  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
    <path d="M3 4h2l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.6a1.5 1.5 0 0 0 1.5-1.1L21 8H6.2" /><circle cx="9.5" cy="20" r="1.2" /><circle cx="17.5" cy="20" r="1.2" />
  </svg>
);

function Header() {
  const { user, cart, isSeller, shop, categories, signOut } = useStore();
  const [params] = useSearchParams();
  const location = useLocation();
  const navigate = useNavigate();
  const [q, setQ] = useState(params.get('q') || '');
  const menu = useRef(null);

  // đóng menu tài khoản khi chuyển trang
  useEffect(() => {
    if (menu.current) menu.current.open = false;
  }, [location]);

  useEffect(() => {
    if (location.pathname === '/search') setQ(params.get('q') || '');
  }, [location.pathname, params]);

  const submit = (e) => {
    e.preventDefault();
    navigate(q.trim() ? `/search?q=${encodeURIComponent(q.trim())}` : '/search');
  };

  const activeCat = location.pathname === '/search' ? params.get('category') : null;

  return (
    <header className="hdr">
      <div className="wrap hdr__row">
        <Link to="/" className="wordmark" aria-label="Shoppe — trang chủ">Shoppe</Link>
        <form className="hdr__search" role="search" onSubmit={submit}>
          <label htmlFor="hdr-q" className="sr-only">Tìm sản phẩm</label>
          <input id="hdr-q" type="search" placeholder="Tìm sản phẩm" value={q} onChange={(e) => setQ(e.target.value)} />
          <button type="submit" aria-label="Tìm"><SearchIcon /></button>
        </form>
        <nav className="hdr__nav" aria-label="Tài khoản">
          <Link to="/cart" className="hdr__link" aria-label={`Giỏ hàng, ${cart.count} sản phẩm`}>
            <CartIcon /><span className="lbl">Giỏ hàng</span>
            {cart.count > 0 && <span className="badge">{cart.count}</span>}
          </Link>
          {user ? (
            <details className="menu" ref={menu}>
              <summary className="hdr__link">{user.name.split(' ').slice(-1)[0]}</summary>
              <div className="menu__panel">
                <div className="menu__who"><strong>{user.name}</strong>{user.email}</div>
                <Link to="/orders">Đơn mua</Link>
                <Link to="/account">Tài khoản</Link>
                {isSeller ? (
                  <Link to="/seller/products">Kênh người bán</Link>
                ) : shop ? (
                  <Link to="/seller">Gian hàng của tôi</Link>
                ) : (
                  <Link to="/seller/open">Mở gian hàng</Link>
                )}
                <hr />
                <button type="button" onClick={() => { signOut(); navigate('/'); }}>Đăng xuất</button>
              </div>
            </details>
          ) : (
            <>
              <Link to="/login" className="hdr__link">Đăng nhập</Link>
              <Link to="/register" className="btn btn--sm">Đăng ký</Link>
            </>
          )}
        </nav>
      </div>
      {categories.length > 0 && (
        <nav className="wrap rail" aria-label="Danh mục">
          {categories.map((c) => (
            <Link key={c.id} to={`/search?category=${c.id}`} aria-current={String(c.id) === activeCat ? 'true' : undefined}>
              {c.name}
            </Link>
          ))}
          <Link to="/blog" aria-current={location.pathname.startsWith('/blog') ? 'true' : undefined}>Blog</Link>
        </nav>
      )}
    </header>
  );
}

function Footer() {
  return (
    <footer className="ftr">
      <div className="wrap">
        <div className="ftr__row">
          <Link to="/" className="wordmark">Shoppe</Link>
          <Link to="/search">Tất cả sản phẩm</Link>
          <Link to="/blog">Blog</Link>
          <Link to="/seller/open">Bán hàng trên Shoppe</Link>
          <Link to="/orders">Đơn mua</Link>
        </div>
        <p className="ftr__sign">kieuxuanloc 2026</p>
      </div>
    </footer>
  );
}

export default function Layout() {
  const { pathname } = useLocation();
  useEffect(() => { window.scrollTo(0, 0); }, [pathname]); // có ngoặc: Chrome mới trả Promise, React sẽ tưởng là cleanup
  return (
    <div className="app">
      <a href="#main" className="sr-only skip">Bỏ qua tới nội dung</a>
      <Header />
      <main id="main">
        <div className="wrap"><Outlet /></div>
      </main>
      <Footer />
    </div>
  );
}

// Trang cần đăng nhập → chuyển tới /login?next=...
export function RequireAuth({ children }) {
  const { user, ready } = useStore();
  const location = useLocation();
  if (!ready) return <Loading />;
  if (!user) return <Navigate to={`/login?next=${encodeURIComponent(location.pathname + location.search)}`} replace />;
  return children;
}
