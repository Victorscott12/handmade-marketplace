<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateShopStatusRequest;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', '');

        $allowedStatuses = [
            Shop::STATUS_PENDING,
            Shop::STATUS_APPROVED,
            Shop::STATUS_REJECTED,
            Shop::STATUS_SUSPENDED,
        ];

        $shops = Shop::query()
            ->with('user')
            ->withCount('products')
            ->when($search !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($uq) => $uq
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))))
            ->when(
                in_array($status, $allowedStatuses, true),
                fn ($query) => $query->where('status', $status)
            )
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [Shop::STATUS_PENDING])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statusCounts = Shop::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('admin.shops.index', compact('shops', 'search', 'status', 'statusCounts'));
    }

    public function updateStatus(UpdateShopStatusRequest $request, Shop $shop): RedirectResponse
    {
        $newStatus = $request->validated('status');
        $reason = $request->validated('reject_reason');

        DB::transaction(function () use ($shop, $newStatus, $reason): void {
            $shop->forceFill([
                'status' => $newStatus,
                'reject_reason' => $newStatus === Shop::STATUS_APPROVED ? null : $reason,
            ])->save();

            if ($newStatus === Shop::STATUS_APPROVED) {
                $owner = $shop->user;
                if ($owner && $owner->isBuyer()) {
                    $owner->forceFill(['role' => User::ROLE_SELLER])->save();
                }
            }
        });

        $message = match ($newStatus) {
            Shop::STATUS_APPROVED => "Đã duyệt cửa hàng \"{$shop->name}\".",
            Shop::STATUS_REJECTED => "Đã từ chối cửa hàng \"{$shop->name}\".",
            Shop::STATUS_SUSPENDED => "Đã tạm khóa cửa hàng \"{$shop->name}\".",
            default => "Đã cập nhật trạng thái cửa hàng \"{$shop->name}\".",
        };

        return back()->with('success', $message);
    }
}
