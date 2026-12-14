import { useParams, useSearchParams } from 'react-router-dom';
import api, { assetUrl, number } from '../api';
import { Empty, LoadError, Loading, Pager, ProductGrid, useLoad } from '../components/ui';
import NotFound from './NotFound';

export default function Shop() {
  const { slug } = useParams();
  const [params, setParams] = useSearchParams();
  const page = Number(params.get('page') || 1);

  const shop = useLoad(() => api.get(`/shops/${slug}`).then((r) => r.data.data), [slug]);
  const shopId = shop.data?.id;
  const products = useLoad(
    () => (shopId ? api.get('/advanced-search', { params: { shop_id: shopId, page, per_page: 20 } }).then((r) => r.data.data) : Promise.resolve(null)),
    [shopId, page]
  );

  if (shop.loading) return <Loading />;
  if (shop.error?.response?.status === 404) return <NotFound what="gian hàng" />;
  if (shop.error) return <LoadError error={shop.error} onRetry={shop.reload} />;

  const s = shop.data;
  const list = products.data;
  return (
    <>
      <div className="shop-head">
        {s.logo ? <img className="shop-logo" src={assetUrl(s.logo)} alt="" /> : <div className="shop-logo" aria-hidden="true">{s.name.charAt(0).toUpperCase()}</div>}
        <div>
          <h1>{s.name}</h1>
          {s.description && <p>{s.description}</p>}
          {list && <p className="small num">{number(list.total)} sản phẩm đang bán</p>}
        </div>
      </div>
      {s.status !== 'active' && <Empty title="Gian hàng đang tạm ngưng">Bạn vẫn xem được thông tin, nhưng gian hàng chưa nhận đơn lúc này.</Empty>}
      {products.error ? (
        <LoadError error={products.error} onRetry={products.reload} />
      ) : list && list.data.length === 0 ? (
        <Empty title="Gian hàng chưa có sản phẩm">Quay lại sau khi người bán đăng sản phẩm.</Empty>
      ) : (
        <>
          <ProductGrid items={list?.data || []} loading={products.loading || !list} />
          {list && <Pager page={list.current_page} last={list.last_page} onChange={(p) => setParams({ page: String(p) })} />}
        </>
      )}
    </>
  );
}
