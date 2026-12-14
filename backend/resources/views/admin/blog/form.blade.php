@extends('admin.layouts.app')

@section('title', $blog ? 'Sửa bài viết' : 'Viết bài mới')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
<style>
    .editor { border: 1px solid var(--line); border-radius: 8px; background: var(--surface); }
    .editor .ql-toolbar.ql-snow { border: 0; border-bottom: 1px solid var(--line); border-radius: 8px 8px 0 0; font-family: inherit; }
    .editor .ql-container.ql-snow { border: 0; font-family: inherit; font-size: 15px; }
    .editor .ql-editor { min-height: 320px; line-height: 1.7; color: var(--ink); }
    .editor .ql-editor img { max-width: 100%; border-radius: 8px; }
    .editor.is-busy { opacity: .6; pointer-events: none; }
    .cover-picker { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
</style>
@endpush

@section('content')
<div class="page-head">
    <div>
        <a class="back" href="{{ route('admin.blog.index') }}">Bài viết</a>
        <h1>{{ $blog ? 'Sửa bài viết' : 'Viết bài mới' }}</h1>
    </div>
</div>

<section class="panel">
    <form id="blog-form" method="POST" action="{{ $blog ? route('admin.blog.update', $blog->id) : route('admin.blog.store') }}" class="panel-body">
        @csrf
        @if ($blog) @method('PUT') @endif

        <div class="form">
            @include('admin.partials.input', ['name' => 'title', 'label' => 'Tiêu đề', 'value' => $blog?->title, 'required' => true])

            @php $img = old('image', $blog?->image); @endphp
            <div class="field">
                <label for="cover-file">Ảnh bìa</label>
                <input type="hidden" id="image" name="image" value="{{ $img }}">
                <div class="cover-picker">
                    <input id="cover-file" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="input">
                    <button type="button" class="btn btn-sm" id="cover-clear" {{ $img ? '' : 'hidden' }}>Bỏ ảnh bìa</button>
                </div>
                <p class="muted small" id="cover-status">JPG, PNG, WebP hoặc GIF, tối đa 5 MB.</p>
                <img id="preview-image" class="cover-preview" {{ $img ? '' : 'hidden' }} src="{{ $img ? asset($img) : '' }}" alt="Xem trước ảnh bìa">
            </div>
        </div>

        <div class="field">
            <label id="description-label">Nội dung</label>
            <input type="hidden" name="description" id="description" value="{{ old('description', $blog?->description) }}">
            <div class="editor" id="editor-wrap">
                <div id="editor" aria-labelledby="description-label"></div>
            </div>
            <p class="muted small">Kéo thả hoặc dán ảnh thẳng vào nội dung để chèn.</p>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary">{{ $blog ? 'Lưu thay đổi' : 'Đăng bài' }}</button>
            <a class="btn" href="{{ route('admin.blog.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
(function () {
    var uploadUrl = @json(route('admin.upload.image'));
    var csrf = @json(csrf_token());

    // upload 1 ảnh → {path, url}; lỗi → throw message tiếng Việt từ server
    function upload(file) {
        var body = new FormData();
        body.append('image', file);
        return fetch(uploadUrl, {
            method: 'POST',
            body: body,
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                if (!res.ok) throw new Error((data.errors && data.errors.image && data.errors.image[0]) || data.message || 'Không tải được ảnh lên.');
                return data;
            });
        });
    }

    var wrap = document.getElementById('editor-wrap');
    function insertImages(quill, range, files) {
        wrap.classList.add('is-busy');
        var at = range ? range.index : quill.getLength();
        return files.reduce(function (p, file) {
            return p.then(function () {
                return upload(file).then(function (data) {
                    quill.insertEmbed(at, 'image', data.url, 'user');
                    at += 1;
                });
            });
        }, Promise.resolve())
            .then(function () { quill.setSelection(at, 0, 'silent'); })
            .catch(function (e) { alert(e.message); })
            .finally(function () { wrap.classList.remove('is-busy'); });
    }

    var quill = new Quill('#editor', {
        theme: 'snow',
        placeholder: 'Viết nội dung bài…',
        modules: {
            toolbar: {
                container: [
                    [{ header: [2, 3, false] }],
                    ['bold', 'italic', 'underline', 'link'],
                    [{ list: 'ordered' }, { list: 'bullet' }, 'blockquote'],
                    ['image', 'clean']
                ],
                handlers: {
                    image: function () {
                        var input = document.createElement('input');
                        input.type = 'file';
                        input.accept = 'image/jpeg,image/png,image/webp,image/gif';
                        input.multiple = true;
                        input.onchange = function () { insertImages(quill, quill.getSelection(true), Array.from(input.files)); };
                        input.click();
                    }
                }
            },
            // kéo thả / dán ảnh: upload lên server thay vì nhét base64 vào DB
            uploader: { handler: function (range, files) { insertImages(this.quill, range, Array.from(files)); } }
        }
    });

    var hidden = document.getElementById('description');
    if (hidden.value) quill.clipboard.dangerouslyPasteHTML(hidden.value, 'silent');
    document.getElementById('blog-form').addEventListener('submit', function () {
        hidden.value = (quill.getText().trim() || quill.root.querySelector('img')) ? quill.root.innerHTML : '';
    });

    // ảnh bìa
    var coverInput = document.getElementById('image');
    var preview = document.getElementById('preview-image');
    var status = document.getElementById('cover-status');
    var clear = document.getElementById('cover-clear');
    document.getElementById('cover-file').addEventListener('change', function (e) {
        var file = e.target.files[0];
        if (!file) return;
        status.textContent = 'Đang tải ảnh lên…';
        upload(file).then(function (data) {
            coverInput.value = data.path;
            preview.src = data.url;
            preview.hidden = false;
            clear.hidden = false;
            status.textContent = 'Đã tải ảnh bìa lên.';
        }).catch(function (err) {
            status.textContent = err.message;
        }).finally(function () { e.target.value = ''; });
    });
    clear.addEventListener('click', function () {
        coverInput.value = '';
        preview.hidden = true;
        clear.hidden = true;
        status.textContent = 'Đã bỏ ảnh bìa. Lưu để áp dụng.';
    });
})();
</script>
@endpush
