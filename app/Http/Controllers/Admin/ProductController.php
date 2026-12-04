<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProductStatusRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', '');
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;

        $allowedStatuses = [
            Product::STATUS_PENDING,
            Product::STATUS_ACTIVE,
            Product::STATUS_REJECTED,
            Product::STATUS_HIDDEN,
        ];

        $products = Product::query()
            ->with(['shop.user', 'category', 'primaryImage', 'images'])
            ->when($search !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('shop', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))))
            ->when(
                in_array($status, $allowedStatuses, true),
                fn ($query) => $query->where('status', $status)
            )
            ->when($categoryId !== null, fn ($query) => $query->where('category_id', $categoryId))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [Product::STATUS_PENDING])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        $statusCounts = Product::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('admin.products.index', compact(
            'products',
            'categories',
            'search',
            'status',
            'categoryId',
            'statusCounts'
        ));
    }

    public function updateStatus(UpdateProductStatusRequest $request, Product $product): RedirectResponse
    {
        $newStatus = $request->validated('status');
        $reason = $request->validated('reject_reason');

        $product->forceFill([
            'status' => $newStatus,
            'reject_reason' => $newStatus === Product::STATUS_ACTIVE ? null : $reason,
        ])->save();

        $message = match ($newStatus) {
            Product::STATUS_ACTIVE => "Đã duyệt sản phẩm \"{$product->name}\".",
            Product::STATUS_REJECTED => "Đã từ chối sản phẩm \"{$product->name}\".",
            Product::STATUS_HIDDEN => "Đã ẩn sản phẩm \"{$product->name}\".",
            default => "Đã cập nhật trạng thái sản phẩm \"{$product->name}\".",
        };

        return back()->with('success', $message);
    }
}
