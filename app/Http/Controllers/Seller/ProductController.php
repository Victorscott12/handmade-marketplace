<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $shop = $request->user()->shop;

        $products = $shop->products()
            ->with(['category', 'primaryImage', 'images'])
            ->when(is_string($request->q) ? trim($request->q) : '', fn ($q, $kw) => $q->search($kw))
            ->when($request->status, fn ($q, $st) => $q->where('status', $st))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('seller.products.index', compact('products'));
    }

    public function create(): View
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return view('seller.products.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $shop = $request->user()->shop;

        $data = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'category_id'     => ['required', 'exists:categories,id'],
            'price'           => ['required', 'integer', 'min:1000'],
            'stock'           => ['required', 'integer', 'min:0'],
            'description'     => ['nullable', 'string', 'max:5000'],
            'material'        => ['nullable', 'string', 'max:255'],
            'dimensions'      => ['nullable', 'string', 'max:255'],
            'processing_days' => ['nullable', 'integer', 'min:1', 'max:60'],
            'images'          => ['required', 'array', 'min:1'],
            'images.*'        => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        DB::transaction(function () use ($shop, $data, $request) {
            $product = $shop->products()->create([
                'category_id'     => $data['category_id'],
                'name'            => $data['name'],
                'slug'            => $this->uniqueSlug($data['name']),
                'description'     => $data['description'] ?? null,
                'price'           => $data['price'],
                'stock'           => $data['stock'],
                'material'        => $data['material'] ?? null,
                'dimensions'      => $data['dimensions'] ?? null,
                'processing_days' => $data['processing_days'] ?? 3,
            ]);

            foreach ($request->file('images') as $index => $file) {
                $path = $file->store('products', 'public');
                $product->images()->create([
                    'path'       => $path,
                    'is_primary' => $index === 0,
                    'sort_order' => $index,
                ]);
            }
        });

        return redirect()->route('seller.products.index')
            ->with('success', 'Product created successfully. Waiting for admin approval.');
    }

    public function show(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeOwner($request, $product);

        return redirect()->route('seller.products.edit', $product);
    }

    public function edit(Request $request, Product $product): View
    {
        $this->authorizeOwner($request, $product);

        $product->load('images');
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return view('seller.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeOwner($request, $product);

        $data = $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'category_id'      => ['required', 'exists:categories,id'],
            'price'            => ['required', 'integer', 'min:1000'],
            'stock'            => ['required', 'integer', 'min:0'],
            'description'      => ['nullable', 'string', 'max:5000'],
            'material'         => ['nullable', 'string', 'max:255'],
            'dimensions'       => ['nullable', 'string', 'max:255'],
            'processing_days'  => ['nullable', 'integer', 'min:1', 'max:60'],
            'toggle_hidden'    => ['nullable', 'boolean'],
            'images'           => ['nullable', 'array'],
            'images.*'         => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'replace_images'   => ['nullable', 'array'],
            'replace_images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'delete_images'    => ['nullable', 'array'],
            'delete_images.*'  => ['integer'],
            'primary_image_id' => ['nullable', 'integer'],
        ]);

        $productImages = $product->images()->orderBy('sort_order')->get();
        $validIds      = $productImages->pluck('id')->all();

        $deleteIds = array_values(array_intersect(
            array_map('intval', $data['delete_images'] ?? []),
            $validIds
        ));

        $replaceFiles = [];
        foreach (($request->file('replace_images') ?? []) as $imageId => $file) {
            $id = (int) $imageId;
            if (in_array($id, $validIds, true) && ! in_array($id, $deleteIds, true) && $file) {
                $replaceFiles[$id] = $file;
            }
        }

        $newFiles = $request->hasFile('images') ? $request->file('images') : [];

        $remainingCount = count($validIds) - count($deleteIds);
        $finalCount     = $remainingCount + count($newFiles);

        if ($finalCount < 1) {
            return back()
                ->withInput()
                ->withErrors(['images' => 'Product must have at least 1 image. Keep an existing image or upload new ones.']);
        }

        DB::transaction(function () use ($product, $data, $request, $productImages, $deleteIds, $replaceFiles, $newFiles) {
            $product->update([
                'category_id'     => $data['category_id'],
                'name'            => $data['name'],
                'description'     => $data['description'] ?? null,
                'price'           => $data['price'],
                'stock'           => $data['stock'],
                'material'        => $data['material'] ?? null,
                'dimensions'      => $data['dimensions'] ?? null,
                'processing_days' => $data['processing_days'] ?? $product->processing_days,
            ]);

            if (in_array($product->status, [Product::STATUS_ACTIVE, Product::STATUS_HIDDEN], true)) {
                $product->status = $request->boolean('toggle_hidden')
                    ? Product::STATUS_HIDDEN
                    : Product::STATUS_ACTIVE;
                $product->save();
            }

            if (! empty($deleteIds)) {
                $toDelete = $productImages->whereIn('id', $deleteIds);
                foreach ($toDelete as $img) {
                    if ($img->path && Storage::disk('public')->exists($img->path)) {
                        Storage::disk('public')->delete($img->path);
                    }
                    $product->images()->whereKey($img->id)->delete();
                }
            }

            foreach ($replaceFiles as $imageId => $file) {
                $img = $productImages->firstWhere('id', $imageId);
                if ($img) {
                    if ($img->path && Storage::disk('public')->exists($img->path)) {
                        Storage::disk('public')->delete($img->path);
                    }
                    $product->images()->whereKey($img->id)->update([
                        'path' => $file->store('products', 'public'),
                    ]);
                }
            }

            if (! empty($newFiles)) {
                $maxSort = (int) $product->images()->max('sort_order');
                foreach ($newFiles as $file) {
                    $product->images()->create([
                        'path'       => $file->store('products', 'public'),
                        'is_primary' => false,
                        'sort_order' => ++$maxSort,
                    ]);
                }
            }

            $product->images()->update(['is_primary' => false]);
            $primaryId = isset($data['primary_image_id']) ? (int) $data['primary_image_id'] : null;

            $primary = ($primaryId && ! in_array($primaryId, $deleteIds, true))
                ? $product->images()->whereKey($primaryId)->first()
                : null;

            $primary = $primary ?? $product->images()->orderBy('sort_order')->first();

            if ($primary) {
                $primary->update(['is_primary' => true]);
            }
        });

        return redirect()->route('seller.products.edit', $product)
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeOwner($request, $product);

        $product->delete();

        return redirect()->route('seller.products.index')
            ->with('success', 'Product deleted successfully.');
    }

    private function authorizeOwner(Request $request, Product $product): void
    {
        abort_if($product->shop_id !== $request->user()->shop->id, 403, 'Unauthorized action.');
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name) ?: 'san-pham';
        $original = $slug;
        $i = 2;

        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $original . '-' . $i++;
        }

        return $slug;
    }
}