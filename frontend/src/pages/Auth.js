import { useState } from 'react';
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router-dom';
import api, { avatarImage, errorMessage } from '../api';
import { useStore } from '../store';
import { Notice } from '../components/ui';

// trạng thái form chung: giá trị, lỗi, đang gửi
function useForm(initial) {
  const [values, setValues] = useState(initial);
  const [error, setError] = useState(null);
  const [ok, setOk] = useState(null);
  const [busy, setBusy] = useState(false);
  const bind = (k) => ({ value: values[k], onChange: (e) => setValues((v) => ({ ...v, [k]: e.target.value })) });
  const submit = (fn) => async (e) => {
    e.preventDefault();
    setBusy(true);
    setError(null);
    setOk(null);
    try {
      await fn(values);
    } catch (err) {
      setError(errorMessage(err));
    } finally {
      setBusy(false);
    }
  };
  return { values, setValues, bind, submit, error, setError, ok, setOk, busy };
}

// lỗi tự tạo, cùng dạng lỗi axios để errorMessage() đọc được
const fail = (message) => Object.assign(new Error(message), { response: { data: { message } } });

const safeNext = (n) => (n && n.startsWith('/') && !n.startsWith('//') ? n : '/');

export function Login() {
  const { user, signIn } = useStore();
  const [params] = useSearchParams();
  const navigate = useNavigate();
  const f = useForm({ email: '', password: '' });
  const next = safeNext(params.get('next'));

  if (user) return <Navigate to={next} replace />;

  const onSubmit = f.submit(async (v) => {
    const { data } = await api.post('/login', v);
    if (!data.token) throw fail('Email hoặc mật khẩu không đúng.');
    await signIn(data.token);
    navigate(next, { replace: true });
  });

  return (
    <div className="panel panel--narrow">
      <h1 style={{ fontSize: 28 }}>Đăng nhập</h1>
      <form className="form" style={{ marginTop: 20 }} onSubmit={onSubmit}>
        <label className="field"><span>Email</span><input type="email" required autoComplete="email" {...f.bind('email')} /></label>
        <label className="field"><span>Mật khẩu</span><input type="password" required minLength={6} autoComplete="current-password" {...f.bind('password')} /></label>
        <Notice>{f.error}</Notice>
        <button className="btn btn--block" disabled={f.busy}>{f.busy ? 'Đang đăng nhập…' : 'Đăng nhập'}</button>
        <div className="actions small" style={{ justifyContent: 'space-between' }}>
          <Link to="/forgot-password">Quên mật khẩu?</Link>
          <span>Chưa có tài khoản? <Link to={`/register${params.get('next') ? `?next=${encodeURIComponent(next)}` : ''}`}>Đăng ký</Link></span>
        </div>
      </form>
    </div>
  );
}

export function Register() {
  const { user, signIn } = useStore();
  const [params] = useSearchParams();
  const navigate = useNavigate();
  const f = useForm({ name: '', email: '', phone: '', address: '', password: '' });
  const next = safeNext(params.get('next'));

  if (user) return <Navigate to={next} replace />;

  const onSubmit = f.submit(async (v) => {
    await api.post('/register', v);
    const { data } = await api.post('/login', { email: v.email, password: v.password });
    if (data.token) await signIn(data.token);
    navigate(data.token ? next : '/login', { replace: true });
  });

  return (
    <div className="panel panel--narrow" style={{ maxWidth: 560 }}>
      <h1 style={{ fontSize: 28 }}>Tạo tài khoản</h1>
      <p className="muted" style={{ marginTop: 6 }}>Một tài khoản để vừa mua vừa mở gian hàng.</p>
      <form className="form" style={{ marginTop: 20 }} onSubmit={onSubmit}>
        <label className="field"><span>Họ tên</span><input required maxLength={191} autoComplete="name" {...f.bind('name')} /></label>
        <div className="form-row">
          <label className="field"><span>Email</span><input type="email" required autoComplete="email" {...f.bind('email')} /></label>
          <label className="field"><span>Số điện thoại</span><input type="tel" required autoComplete="tel" {...f.bind('phone')} /></label>
        </div>
        <label className="field"><span>Địa chỉ</span><input required autoComplete="street-address" {...f.bind('address')} /><small>Dùng làm địa chỉ nhận hàng mặc định.</small></label>
        <label className="field"><span>Mật khẩu</span><input type="password" required minLength={6} autoComplete="new-password" {...f.bind('password')} /><small>Tối thiểu 6 ký tự.</small></label>
        <Notice>{f.error}</Notice>
        <button className="btn btn--block" disabled={f.busy}>{f.busy ? 'Đang tạo tài khoản…' : 'Tạo tài khoản'}</button>
        <p className="small">Đã có tài khoản? <Link to="/login">Đăng nhập</Link></p>
      </form>
    </div>
  );
}

export function ForgotPassword() {
  const f = useForm({ email: '' });
  const onSubmit = f.submit(async (v) => {
    await api.post('/forgot-password', v);
    f.setOk('Nếu email này đã đăng ký, bạn sẽ nhận được thư có liên kết đặt lại mật khẩu. Kiểm tra cả hộp thư rác.');
  });
  return (
    <div className="panel panel--narrow">
      <h1 style={{ fontSize: 28 }}>Quên mật khẩu</h1>
      <p className="muted" style={{ marginTop: 6 }}>Nhập email tài khoản, chúng tôi sẽ gửi liên kết đặt lại mật khẩu.</p>
      <form className="form" style={{ marginTop: 20 }} onSubmit={onSubmit}>
        <label className="field"><span>Email</span><input type="email" required autoComplete="email" {...f.bind('email')} /></label>
        <Notice>{f.error}</Notice>
        <Notice kind="ok">{f.ok}</Notice>
        <button className="btn btn--block" disabled={f.busy}>{f.busy ? 'Đang gửi…' : 'Gửi liên kết'}</button>
        <p className="small"><Link to="/login">Quay lại đăng nhập</Link></p>
      </form>
    </div>
  );
}

export function ResetPassword() {
  const [params] = useSearchParams();
  const token = params.get('token');
  const f = useForm({ email: params.get('email') || '', password: '', password_confirmation: '' });
  const onSubmit = f.submit(async (v) => {
    if (v.password !== v.password_confirmation) throw fail('Hai mật khẩu chưa khớp.');
    const { data } = await api.post('/reset-password', { ...v, token });
    if (data.response !== 'success') throw fail('Liên kết đã hết hạn hoặc không hợp lệ. Gửi lại yêu cầu quên mật khẩu.');
    f.setOk('Đã đặt lại mật khẩu. Bạn có thể đăng nhập bằng mật khẩu mới.');
  });

  if (!token) {
    return (
      <div className="panel panel--narrow stack">
        <h1 style={{ fontSize: 28 }}>Liên kết không hợp lệ</h1>
        <p className="muted">Mở đúng liên kết trong email, hoặc gửi lại yêu cầu.</p>
        <Link className="btn" to="/forgot-password">Gửi lại yêu cầu</Link>
      </div>
    );
  }

  return (
    <div className="panel panel--narrow">
      <h1 style={{ fontSize: 28 }}>Đặt lại mật khẩu</h1>
      <form className="form" style={{ marginTop: 20 }} onSubmit={onSubmit}>
        <label className="field"><span>Email</span><input type="email" required autoComplete="email" {...f.bind('email')} /></label>
        <label className="field"><span>Mật khẩu mới</span><input type="password" required minLength={6} autoComplete="new-password" {...f.bind('password')} /></label>
        <label className="field"><span>Nhập lại mật khẩu mới</span><input type="password" required minLength={6} autoComplete="new-password" {...f.bind('password_confirmation')} /></label>
        <Notice>{f.error}</Notice>
        <Notice kind="ok">{f.ok}</Notice>
        {f.ok ? <Link className="btn btn--block" to="/login">Đăng nhập</Link> : <button className="btn btn--block" disabled={f.busy}>Lưu mật khẩu mới</button>}
      </form>
    </div>
  );
}

const readAsDataUrl = (file) =>
  new Promise((resolve, reject) => {
    const r = new FileReader();
    r.onload = () => resolve(r.result);
    r.onerror = reject;
    r.readAsDataURL(file);
  });

export function Account() {
  const { user, refreshMe } = useStore();
  const f = useForm({ name: user.name || '', email: user.email || '', phone: user.phone || '', address: user.address || '', password: '' });
  const [avatar, setAvatar] = useState(null);

  const onSubmit = f.submit(async (v) => {
    const body = { ...v };
    if (!body.password) delete body.password;
    if (avatar) body.avatar = avatar;
    const { data } = await api.post(`/user/update/${user.id}`, body);
    if (data.token) localStorage.setItem('token', data.token);
    await refreshMe();
    setAvatar(null);
    f.setValues((x) => ({ ...x, password: '' }));
    f.setOk('Đã lưu thay đổi.');
  });

  const pickAvatar = async (e) => {
    const file = e.target.files[0];
    if (!file) return setAvatar(null);
    if (file.size > 2 * 1024 * 1024) return f.setError('Ảnh đại diện tối đa 2 MB.');
    setAvatar(await readAsDataUrl(file));
  };

  const shown = avatar || avatarImage(user.avatar);

  return (
    <div className="panel" style={{ maxWidth: 640 }}>
      <h1 style={{ fontSize: 28 }}>Tài khoản</h1>
      <form className="form" style={{ marginTop: 20 }} onSubmit={onSubmit}>
        <div className="actions">
          {shown ? <img src={shown} alt="Ảnh đại diện" width="64" height="64" style={{ borderRadius: '50%', objectFit: 'cover', width: 64, height: 64 }} />
            : <div className="shop-logo" style={{ width: 64, height: 64, borderRadius: '50%', fontSize: 26 }} aria-hidden="true">{user.name.charAt(0).toUpperCase()}</div>}
          <label className="field"><span>Ảnh đại diện</span><input type="file" accept="image/png,image/jpeg,image/gif,image/webp" onChange={pickAvatar} /></label>
        </div>
        <label className="field"><span>Họ tên</span><input required maxLength={255} {...f.bind('name')} /></label>
        <div className="form-row">
          <label className="field"><span>Email</span><input type="email" required {...f.bind('email')} /></label>
          <label className="field"><span>Số điện thoại</span><input type="tel" maxLength={20} {...f.bind('phone')} /></label>
        </div>
        <label className="field"><span>Địa chỉ</span><input maxLength={500} {...f.bind('address')} /></label>
        <label className="field"><span>Mật khẩu mới</span><input type="password" minLength={6} autoComplete="new-password" {...f.bind('password')} /><small>Để trống nếu không đổi.</small></label>
        <Notice>{f.error}</Notice>
        <Notice kind="ok">{f.ok}</Notice>
        <div><button className="btn" disabled={f.busy}>{f.busy ? 'Đang lưu…' : 'Lưu thay đổi'}</button></div>
      </form>
    </div>
  );
}
