import { useEffect, useRef, useState } from 'react';
import Quill from 'quill';
import 'quill/dist/quill.snow.css';
import api, { errorMessage } from '../api';

const ACCEPT = 'image/jpeg,image/png,image/webp,image/gif';

// Quill rỗng vẫn trả "<p><br></p>" → quy về ''
const htmlOf = (q) => (q.getText().trim() || q.root.querySelector('img') ? q.root.innerHTML : '');

/**
 * Trình soạn thảo mô tả (Quill 2). Ảnh chọn / kéo thả / dán đều upload lên server
 * (POST /uploads/image, chỉ seller) rồi chèn URL — không nhét base64 vào DB.
 */
export default function RichEditor({ value, onChange, placeholder, labelledBy }) {
  const host = useRef(null);
  const quill = useRef(null);
  const emit = useRef(onChange);
  emit.current = onChange;
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    const insertImages = async (q, range, files) => {
      setBusy(true);
      setError('');
      let at = range ? range.index : q.getLength();
      try {
        for (const file of files) {
          const body = new FormData();
          body.append('image', file);
          const { data } = await api.post('/uploads/image', body);
          q.insertEmbed(at, 'image', data.url, 'user');
          at += 1;
        }
        q.setSelection(at, 0, 'silent');
      } catch (e) {
        setError(errorMessage(e, 'Không tải được ảnh lên.'));
      } finally {
        setBusy(false);
      }
    };

    const el = document.createElement('div');
    host.current.appendChild(el);
    const q = new Quill(el, {
      theme: 'snow',
      placeholder,
      modules: {
        toolbar: {
          container: [
            [{ header: [2, 3, false] }],
            ['bold', 'italic', 'underline', 'link'],
            [{ list: 'ordered' }, { list: 'bullet' }, 'blockquote'],
            ['image', 'clean'],
          ],
          handlers: {
            image() {
              const input = document.createElement('input');
              input.type = 'file';
              input.accept = ACCEPT;
              input.multiple = true;
              input.onchange = () => insertImages(q, q.getSelection(true), [...input.files]);
              input.click();
            },
          },
        },
        uploader: { handler: (range, files) => insertImages(q, range, [...files]) },
      },
    });
    if (labelledBy) q.root.setAttribute('aria-labelledby', labelledBy);
    q.on('text-change', () => emit.current(htmlOf(q)));
    quill.current = q;

    const node = host.current;
    return () => { quill.current = null; node.innerHTML = ''; };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  // giá trị từ ngoài (VD sản phẩm tải xong) → đổ vào editor; giá trị do chính editor phát ra thì bỏ qua
  useEffect(() => {
    const q = quill.current;
    if (q && (value || '') !== htmlOf(q)) q.clipboard.dangerouslyPasteHTML(value || '', 'silent');
  }, [value]);

  return (
    <div className={`rte${busy ? ' rte--busy' : ''}`} aria-busy={busy}>
      <div ref={host} />
      <small>{busy ? 'Đang tải ảnh lên…' : 'Kéo thả hoặc dán ảnh vào để chèn. JPG, PNG, WebP, GIF tối đa 5 MB.'}</small>
      {error && <small className="rte__error" role="alert">{error}</small>}
    </div>
  );
}
