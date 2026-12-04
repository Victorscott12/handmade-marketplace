@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Edit Product: {{ $product->name }}</h3>
        <a href="{{ route('seller.products.index') }}" class="btn btn-secondary">Back</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('seller.products.update', $product) }}" method="POST" enctype="multipart/form-data" class="card p-4" id="edit-product-form">
        @csrf
        @method('PUT')

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label">Product Name *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Category *</label>
                <select name="category_id" class="form-select" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" {{ (int) old('category_id', $product->category_id) === (int) $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Price (VND) *</label>
                <input type="number" name="price" class="form-control" min="1000" value="{{ old('price', $product->price) }}" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">Stock *</label>
                <input type="number" name="stock" class="form-control" min="0" value="{{ old('stock', $product->stock) }}" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">Processing Time (Days)</label>
                <input type="number" name="processing_days" class="form-control" min="1" max="60" value="{{ old('processing_days', $product->processing_days ?? 3) }}">
            </div>

            <div class="col-md-6">
                <label class="form-label">Material</label>
                <input type="text" name="material" class="form-control" value="{{ old('material', $product->material) }}">
            </div>

            <div class="col-md-6">
                <label class="form-label">Dimensions</label>
                <input type="text" name="dimensions" class="form-control" value="{{ old('dimensions', $product->dimensions) }}">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Product Description</label>
            <textarea name="description" rows="4" class="form-control">{{ old('description', $product->description) }}</textarea>
        </div>

        @if (in_array($product->status, [\App\Models\Product::STATUS_ACTIVE, \App\Models\Product::STATUS_HIDDEN], true))
            <div class="form-check mb-4">
                <input
                    class="form-check-input"
                    type="checkbox"
                    name="toggle_hidden"
                    id="toggle_hidden"
                    value="1"
                    {{ old('toggle_hidden', $product->status === \App\Models\Product::STATUS_HIDDEN) ? 'checked' : '' }}
                >
                <label class="form-check-label" for="toggle_hidden">
                    Hide product from store
                </label>
            </div>
        @endif

        {{-- Current Images with top-right X delete button & live replace preview --}}
        <div class="mb-4">
            <label class="form-label fw-semibold d-block">Current Images</label>
            <div class="row g-3">
                @foreach ($product->images as $img)
                    @php $originalUrl = \Illuminate\Support\Facades\Storage::url($img->path); @endphp
                    <div class="col-6 col-md-4 col-lg-3" id="image-card-{{ $img->id }}">
                        <div class="border rounded p-2 h-100 d-flex flex-column justify-content-between position-relative">
                            {{-- Top-right X button --}}
                            <button
                                type="button"
                                class="btn btn-sm btn-danger rounded-circle position-absolute top-0 end-0 m-1 d-flex align-items-center justify-content-center"
                                style="width: 26px; height: 26px; z-index: 5; line-height: 1;"
                                title="Delete / Undo"
                                onclick="toggleDeleteImage({{ $img->id }})"
                                id="x-btn-{{ $img->id }}"
                            >&times;</button>

                            <input
                                type="checkbox"
                                class="d-none"
                                name="delete_images[]"
                                id="delete_{{ $img->id }}"
                                value="{{ $img->id }}"
                                {{ in_array($img->id, old('delete_images', [])) ? 'checked' : '' }}
                            >

                            <div>
                                <div class="position-relative mb-2">
                                    <img
                                        src="{{ $originalUrl }}"
                                        data-original-src="{{ $originalUrl }}"
                                        alt="Product Image"
                                        class="img-thumbnail w-100"
                                        style="height: 120px; object-fit: cover;"
                                        id="preview-img-{{ $img->id }}"
                                    >
                                    <span
                                        class="badge bg-info text-dark position-absolute bottom-0 start-0 m-1 d-none"
                                        id="replaced-badge-{{ $img->id }}"
                                    >Replaced</span>
                                    <span
                                        class="badge bg-danger position-absolute bottom-0 start-0 m-1 d-none"
                                        id="deleted-badge-{{ $img->id }}"
                                    >Will be deleted</span>
                                </div>

                                <div class="form-check small mb-2">
                                    <input
                                        class="form-check-input"
                                        type="radio"
                                        name="primary_image_id"
                                        id="primary_{{ $img->id }}"
                                        value="{{ $img->id }}"
                                        {{ (int) old('primary_image_id', $img->is_primary ? $img->id : 0) === (int) $img->id ? 'checked' : '' }}
                                    >
                                    <label class="form-check-label" for="primary_{{ $img->id }}">Primary Image</label>
                                </div>

                                <div>
                                    <label for="replace_{{ $img->id }}" class="form-label small mb-1">Replace Image:</label>
                                    <input
                                        type="file"
                                        name="replace_images[{{ $img->id }}]"
                                        id="replace_{{ $img->id }}"
                                        class="form-control form-control-sm"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        onchange="previewReplaceImage({{ $img->id }}, this)"
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Add Unlimited New Images + Instant Live Preview --}}
        <div class="mb-4">
            <label for="images-input" class="form-label fw-semibold">
                Add New Images (unlimited, multiple selection supported)
            </label>
            <input
                type="file"
                name="images[]"
                id="images-input"
                class="form-control"
                accept=".jpg,.jpeg,.png,.webp"
                multiple
            >
            <div class="row g-3 mt-2" id="new-images-preview"></div>
        </div>

        <button type="submit" class="btn btn-primary">Update Product</button>
    </form>
</div>

<script>
function toggleDeleteImage(id) {
    const checkbox = document.getElementById('delete_' + id);
    const card = document.querySelector('#image-card-' + id + ' > div');
    const xBtn = document.getElementById('x-btn-' + id);
    const delBadge = document.getElementById('deleted-badge-' + id);
    const repBadge = document.getElementById('replaced-badge-' + id);
    const replaceInput = document.getElementById('replace_' + id);
    const imgEl = document.getElementById('preview-img-' + id);

    if (!checkbox || !card || !xBtn) return;

    const nextState = !checkbox.checked;
    checkbox.checked = nextState;

    if (nextState) {
        card.style.opacity = '0.45';
        xBtn.classList.remove('btn-danger');
        xBtn.classList.add('btn-secondary');
        xBtn.innerHTML = '&#8634;';
        if (delBadge) delBadge.classList.remove('d-none');
        if (repBadge) repBadge.classList.add('d-none');
        if (replaceInput) {
            replaceInput.value = '';
            replaceInput.disabled = true;
        }
        if (imgEl && imgEl.dataset.originalSrc) {
            imgEl.src = imgEl.dataset.originalSrc;
        }
    } else {
        card.style.opacity = '1';
        xBtn.classList.remove('btn-secondary');
        xBtn.classList.add('btn-danger');
        xBtn.innerHTML = '&times;';
        if (delBadge) delBadge.classList.add('d-none');
        if (replaceInput) {
            replaceInput.disabled = false;
        }
    }
}

function previewReplaceImage(id, input) {
    const imgEl = document.getElementById('preview-img-' + id);
    const badge = document.getElementById('replaced-badge-' + id);
    if (!imgEl) return;

    const file = input.files && input.files[0];
    if (!file) {
        if (imgEl.dataset.originalSrc) imgEl.src = imgEl.dataset.originalSrc;
        if (badge) badge.classList.add('d-none');
        return;
    }

    const reader = new FileReader();
    reader.onload = function (e) {
        imgEl.src = e.target.result;
        if (badge) badge.classList.remove('d-none');
    };
    reader.readAsDataURL(file);
}

// Quản lý danh sách file thêm mới nhiều ảnh + preview trực tiếp + nút X bỏ từng ảnh
(function () {
    const fileInput = document.getElementById('images-input');
    const previewContainer = document.getElementById('new-images-preview');
    if (!fileInput || !previewContainer) return;

    let selectedFiles = [];

    function syncInputFiles() {
        const dt = new DataTransfer();
        selectedFiles.forEach(file => dt.items.add(file));
        fileInput.files = dt.files;
    }

    function renderPreviews() {
        previewContainer.innerHTML = '';

        selectedFiles.forEach((file, index) => {
            const col = document.createElement('div');
            col.className = 'col-6 col-md-4 col-lg-3';

            const box = document.createElement('div');
            box.className = 'border rounded p-2 position-relative bg-light';

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-sm btn-danger rounded-circle position-absolute top-0 end-0 m-1 d-flex align-items-center justify-content-center';
            removeBtn.style.width = '24px';
            removeBtn.style.height = '24px';
            removeBtn.style.lineHeight = '1';
            removeBtn.innerHTML = '&times;';
            removeBtn.title = 'Remove new image';
            removeBtn.onclick = function () {
                selectedFiles.splice(index, 1);
                syncInputFiles();
                renderPreviews();
            };

            const img = document.createElement('img');
            img.className = 'img-thumbnail w-100 mb-1';
            img.style.height = '110px';
            img.style.objectFit = 'cover';

            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);

            const badge = document.createElement('div');
            badge.className = 'small text-success fw-semibold text-truncate';
            badge.textContent = 'New: ' + file.name;

            box.appendChild(removeBtn);
            box.appendChild(img);
            box.appendChild(badge);
            col.appendChild(box);
            previewContainer.appendChild(col);
        });
    }

    fileInput.addEventListener('change', function () {
        if (!this.files || this.files.length === 0) return;

        for (let i = 0; i < this.files.length; i++) {
            selectedFiles.push(this.files[i]);
        }

        syncInputFiles();
        renderPreviews();
    });
})();
</script>
@endsection