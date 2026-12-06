<div class="mb-3">
    <label for="categoryName" class="form-label fw-semibold">Category name <span class="text-danger">*</span></label>
    <input type="text" id="categoryName" name="name"
           value="{{ old('name', $category->name ?? '') }}"
           class="form-control @error('name') is-invalid @enderror" required>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="categorySlug" class="form-label fw-semibold">Slug</label>
    <input type="text" id="categorySlug" name="slug"
           value="{{ old('slug', $category->slug ?? '') }}"
           class="form-control @error('slug') is-invalid @enderror"
           placeholder="Leave blank to generate it from the category name">
    @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row g-3 mb-3">
    <div class="col-md-8">
        <label for="categoryParent" class="form-label fw-semibold">Parent category (optional)</label>
        <select id="categoryParent" name="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
            <option value="">— Top-level category —</option>
            @foreach ($parentCategories as $parent)
                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id ?? '') === (string) $parent->id)>
                    {{ $parent->name }}
                </option>
            @endforeach
        </select>
        @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="categorySortOrder" class="form-label fw-semibold">Sort order</label>
        <input type="number" id="categorySortOrder" name="sort_order" min="0" max="9999"
               value="{{ old('sort_order', $category->sort_order ?? 0) }}"
               class="form-control @error('sort_order') is-invalid @enderror">
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mb-3">
    <label for="categoryDescription" class="form-label fw-semibold">Description</label>
    <textarea id="categoryDescription" name="description" rows="3"
              class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description ?? '') }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="form-check form-switch mb-4">
    <input type="hidden" name="is_active" value="0">
    <input class="form-check-input" type="checkbox" role="switch" id="categoryActive" name="is_active" value="1"
           @checked((bool) old('is_active', $category->is_active ?? true))>
    <label class="form-check-label" for="categoryActive">Show this category on the marketplace</label>
</div>
