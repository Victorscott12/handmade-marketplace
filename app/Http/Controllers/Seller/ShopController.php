<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $shop = $request->user()->shop;

        if ($shop) {
            return $shop->isApproved()
                ? redirect()->route('seller.dashboard')
                : redirect()->route('seller.shop.pending');
        }

        return view('seller.shop.create');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user()->shop()->exists(), 403, 'You already have a shop.');

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255', 'unique:shops,name'],
            'description' => ['nullable', 'string', 'max:2000'],
            'story'       => ['nullable', 'string', 'max:5000'],
            'phone'       => ['nullable', 'string', 'regex:/^0\d{9,10}$/'],
            'address'     => ['nullable', 'string', 'max:255'],
        ], [
            'phone.regex' => 'Phone number must start with 0 and contain 10 to 11 digits.',
        ]);

        $request->user()->shop()->create($data + [
            'slug' => $this->uniqueSlug($data['name']),
        ]);

        return redirect()->route('seller.shop.pending')
            ->with('success', 'Your shop application has been submitted. Please wait for admin approval.');
    }

    public function pending(Request $request): View|RedirectResponse
    {
        $shop = $request->user()->shop;

        if (! $shop) {
            return redirect()->route('seller.shop.create');
        }
        if ($shop->isApproved()) {
            return redirect()->route('seller.dashboard');
        }

        return view('seller.shop.pending', compact('shop'));
    }

    public function edit(Request $request): View
    {
        $shop = $request->user()->shop;

        return view('seller.shop.edit', compact('shop'));
    }

    public function update(Request $request): RedirectResponse
    {
        $shop = $request->user()->shop;

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255', Rule::unique('shops', 'name')->ignore($shop->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'story'       => ['nullable', 'string', 'max:5000'],
            'phone'       => ['nullable', 'string', 'regex:/^0\d{9,10}$/'],
            'address'     => ['nullable', 'string', 'max:255'],
            'logo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'banner'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'phone.regex' => 'Phone number must start with 0 and contain 10 to 11 digits.',
        ]);

        if ($request->hasFile('logo')) {
            if ($shop->logo) {
                Storage::disk('public')->delete($shop->logo);
            }
            $data['logo'] = $request->file('logo')->store('shops/logos', 'public');
        }

        if ($request->hasFile('banner')) {
            if ($shop->banner) {
                Storage::disk('public')->delete($shop->banner);
            }
            $data['banner'] = $request->file('banner')->store('shops/banners', 'public');
        }

        $shop->update($data);

        return redirect()->route('seller.shop.edit')
            ->with('success', 'Shop information updated successfully.');
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name) ?: 'shop';
        $original = $slug;
        $i = 2;

        while (Shop::where('slug', $slug)->exists()) {
            $slug = $original . '-' . $i++;
        }

        return $slug;
    }
}