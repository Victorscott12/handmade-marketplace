<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\StoreAddressRequest;
use App\Http\Requests\Buyer\UpdateAddressRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** TV4: sổ địa chỉ giao hàng của người mua (thêm / sửa / xóa / đặt mặc định). */
class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->latest('id')->get();

        return view('buyer.addresses.index', compact('addresses'));
    }

    public function store(StoreAddressRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user) {
            $isFirst   = ! $user->addresses()->exists();
            $isDefault = $isFirst || $request->boolean('is_default');

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create($this->payload($request) + ['is_default' => $isDefault]);
        });

        return redirect()->route('shop.addresses.index')->with('success', 'Đã thêm địa chỉ mới.');
    }

    public function edit(Request $request, Address $address): View
    {
        $this->authorizeOwner($request, $address);

        return view('buyer.addresses.edit', compact('address'));
    }

    public function update(UpdateAddressRequest $request, Address $address): RedirectResponse
    {
        $this->authorizeOwner($request, $address);

        DB::transaction(function () use ($request, $address) {
            if ($request->boolean('is_default')) {
                $request->user()->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
                $address->is_default = true;
            }

            $address->fill($this->payload($request))->save();
        });

        return redirect()->route('shop.addresses.index')->with('success', 'Đã cập nhật địa chỉ.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeOwner($request, $address);

        DB::transaction(function () use ($request, $address) {
            $wasDefault = $address->is_default;
            $address->delete();

            // Xóa địa chỉ mặc định thì chuyển mặc định sang địa chỉ mới nhất còn lại.
            if ($wasDefault) {
                $request->user()->addresses()->latest('id')->first()?->update(['is_default' => true]);
            }
        });

        return redirect()->route('shop.addresses.index')->with('success', 'Đã xóa địa chỉ.');
    }

    public function setDefault(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeOwner($request, $address);

        DB::transaction(function () use ($request, $address) {
            $request->user()->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return back()->with('success', 'Đã đặt làm địa chỉ mặc định.');
    }

    private function payload(Request $request): array
    {
        return [
            'receiver_name'  => trim($request->input('receiver_name')),
            'receiver_phone' => trim($request->input('receiver_phone')),
            'province'       => trim($request->input('province')),
            'district'       => trim((string) $request->input('district')),
            'ward'           => trim($request->input('ward')),
            'address_line'   => trim($request->input('address_line')),
        ];
    }

    private function authorizeOwner(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 403);
    }
}
