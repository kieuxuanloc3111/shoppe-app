import { useState } from 'react';
import { Link, useLocation, useParams, useSearchParams } from 'react-router-dom';
import api, { assetUrl, avatarImage, errorMessage, formatDate, safeHtml } from '../api';
import { useStore } from '../store';
import { Empty, LoadError, Loading, Notice, Pager, useLoad } from '../components/ui';
import NotFound from './NotFound';

// nội dung blog do admin soạn bằng trình soạn thảo (HTML) → bỏ thẻ khi cần bản tóm tắt
const plain = (html) => (html || '').replace(/<[^>]*>/g, ' ').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim();

export default function Blog() {
  const [params, setParams] = useSearchParams();
  const page = Number(params.get('page') || 1);
  const { data, error, loading, reload } = useLoad(() => api.get('/blog', { params: { page } }).then((r) => r.data.blog), [page]);

  return (
    <>
      <div className="page-head"><div><h1>Blog</h1><p>Tin tức và hướng dẫn từ Shoppe.</p></div></div>
      {loading && !data ? <Loading /> : error ? <LoadError error={error} onRetry={reload} /> : data.data.length === 0 ? (
        <Empty title="Chưa có bài viết">Bài viết mới sẽ hiện ở đây.</Empty>
      ) : (
        <>
          <div className="posts">
            {data.data.map((b) => (
              <Link key={b.id} to={`/blog/${b.id}`} className="post-item">
                {b.image ? <img src={assetUrl(b.image)} alt="" loading="lazy" /> : null}
                <div style={b.image ? undefined : { gridColumn: '1 / -1' }}>
                  <h2>{b.title}</h2>
                  <p className="small muted" style={{ WebkitLineClamp: 'unset' }}>{formatDate(b.created_at)}</p>
                  {plain(b.description) && <p>{plain(b.description)}</p>}
                </div>
              </Link>
            ))}
          </div>
          <Pager page={data.current_page} last={data.last_page} onChange={(p) => setParams({ page: String(p) })} />
        </>
      )}
    </>
  );
}

function Stars({ value, onPick, disabled }) {
  return (
    <div className="stars" role="radiogroup" aria-label="Chấm điểm bài viết">
      {[1, 2, 3, 4, 5].map((n) => (
        <button key={n} type="button" role="radio" aria-checked={value === n} aria-label={`${n} sao`}
          className={n <= value ? 'on' : ''} disabled={disabled} onClick={() => onPick(n)}>★</button>
      ))}
    </div>
  );
}

function Rating({ blogId }) {
  const { user } = useStore();
  const { data, reload } = useLoad(() => api.get(`/blog/rate/${blogId}`).then((r) => r.data.data), [blogId]);
  const [error, setError] = useState(null);
  const rates = data || [];
  const mine = user && rates.find((r) => r.user_id === user.id)?.rate;
  const avg = rates.length ? rates.reduce((s, r) => s + Number(r.rate), 0) / rates.length : 0;

  const pick = async (n) => {
    setError(null);
    try {
      await api.post(`/blog/rate/${blogId}`, { rate: n });
      reload();
    } catch (e) {
      setError(errorMessage(e));
    }
  };

  return (
    <section className="panel stack" aria-labelledby="rate-h" style={{ marginTop: 32 }}>
      <h2 id="rate-h" style={{ fontSize: 20 }}>Bài viết có hữu ích không?</h2>
      <p className="muted small num">
        {rates.length ? `${avg.toLocaleString('vi-VN', { maximumFractionDigits: 1 })} / 5 từ ${rates.length} lượt chấm` : 'Chưa có ai chấm điểm.'}
      </p>
      {user ? (
        <>
          <Stars value={mine || 0} onPick={pick} />
          {mine && <p className="small muted">Bạn đã chấm {mine} sao. Chọn lại để đổi.</p>}
        </>
      ) : (
        <p className="small"><Link to={`/login?next=/blog/${blogId}`}>Đăng nhập</Link> để chấm điểm.</p>
      )}
      <Notice>{error}</Notice>
    </section>
  );
}

function CommentItem({ c, replies, onReply }) {
  const av = avatarImage(c.user_avatar);
  return (
    <div className="comment">
      {av ? <img className="avatar" src={av} alt="" /> : <span className="avatar" aria-hidden="true">{(c.user_name || '?').charAt(0).toUpperCase()}</span>}
      <div className="comment__body">
        <header><strong>{c.user_name}</strong><span className="muted">{formatDate(c.created_at)}</span></header>
        <p>{c.content}</p>
        {onReply && <button className="linkbtn small" onClick={() => onReply(c)}>Trả lời</button>}
        {replies?.length > 0 && (
          <div className="comment__replies">{replies.map((r) => <CommentItem key={r.id} c={r} />)}</div>
        )}
      </div>
    </div>
  );
}

function Comments({ blogId }) {
  const { user } = useStore();
  const location = useLocation();
  const { data, error, reload } = useLoad(() => api.get(`/blog/comment/${blogId}`).then((r) => r.data.data), [blogId]);
  const [text, setText] = useState('');
  const [replyTo, setReplyTo] = useState(null);
  const [busy, setBusy] = useState(false);
  const [postError, setPostError] = useState(null);

  const list = data || [];
  const roots = list.filter((c) => !c.parent_id);

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true);
    setPostError(null);
    try {
      await api.post(`/blog/comment/${blogId}`, { comment: text, id_comment: replyTo?.id || 0 });
      setText('');
      setReplyTo(null);
      reload();
    } catch (err) {
      setPostError(errorMessage(err));
    } finally {
      setBusy(false);
    }
  };

  return (
    <section aria-labelledby="cmt-h" style={{ marginTop: 32 }}>
      <h2 id="cmt-h" style={{ fontSize: 20 }}>Bình luận ({list.length})</h2>
      {error && <Notice>{errorMessage(error)}</Notice>}
      <div className="comments">
        {roots.map((c) => (
          <CommentItem key={c.id} c={c} replies={list.filter((r) => r.parent_id === c.id)} onReply={user ? setReplyTo : null} />
        ))}
        {!error && list.length === 0 && <p className="muted">Chưa có bình luận. Hãy là người đầu tiên.</p>}
      </div>
      {user ? (
        <form className="form" onSubmit={submit} style={{ marginTop: 20 }}>
          <label className="field">
            <span>{replyTo ? `Trả lời ${replyTo.user_name}` : 'Viết bình luận'}</span>
            <textarea required maxLength={2000} value={text} onChange={(e) => setText(e.target.value)} />
          </label>
          <Notice>{postError}</Notice>
          <div className="actions">
            <button className="btn" disabled={busy || !text.trim()}>Gửi bình luận</button>
            {replyTo && <button type="button" className="btn btn--ghost" onClick={() => setReplyTo(null)}>Hủy trả lời</button>}
          </div>
        </form>
      ) : (
        <p style={{ marginTop: 16 }}><Link to={`/login?next=${encodeURIComponent(location.pathname)}`}>Đăng nhập</Link> để bình luận.</p>
      )}
    </section>
  );
}

export function BlogDetail() {
  const { id } = useParams();
  const { data, error, loading, reload } = useLoad(() => api.get(`/blog/detail/${id}`).then((r) => r.data), [id]);

  if (loading) return <Loading />;
  if (error?.response?.status === 404) return <NotFound what="bài viết" />;
  if (error) return <LoadError error={error} onRetry={reload} />;

  const b = data.data;
  return (
    <article className="article">
      <p className="small"><Link to="/blog">Tất cả bài viết</Link></p>
      <h1 style={{ marginTop: 10 }}>{b.title}</h1>
      <p className="muted small" style={{ marginTop: 8 }}>{formatDate(b.created_at)}</p>
      {b.image && <img className="article__cover" src={assetUrl(b.image)} alt="" />}
      {/* HTML do admin soạn — vẫn lọc qua DOMPurify */}
      <div className="prose" dangerouslySetInnerHTML={safeHtml(b.description)} />
      <Rating blogId={b.id} />
      <Comments blogId={b.id} />
      <nav className="post-nav" aria-label="Bài khác">
        {data.prev ? <Link to={`/blog/${data.prev.id}`}>Bài trước: {data.prev.title}</Link> : <span />}
        {data.next && <Link to={`/blog/${data.next.id}`}>Bài sau: {data.next.title}</Link>}
      </nav>
    </article>
  );
}
