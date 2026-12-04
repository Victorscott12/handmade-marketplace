@php
    $inWishlist = in_array($product->id, $wishlistIds ?? []);
@endphp

<div class="card h-100 shadow-sm border">
    <a href="{{ route('products.show', $product) }}" class="text-decoration-none">
        <img src="{{ $product->image_url }}" class="card-img-top" alt="{{ $product->name }}" style="height: 210px; object-fit: cover;">
    </a>
    <div class="card-body d-flex flex-column">
        @if($product->category)
            <span class="badge bg-body-secondary text-body-emphasis align-self-start mb-2">
                {{ $product->category->name }}
            </span>
        @endif

        <h6 class="card-title mb-1">
            <a href="{{ route('products.show', $product) }}" class="text-decoration-none text-body fw-semibold">
                {{ $product->name }}
            </a>
        </h6>

        @if($product->shop)
            <p class="small text-muted mb-2">
                Artisan:
                <a href="{{ route('shops.show', $product->shop) }}" class="text-decoration-none link-secondary">
                    {{ $product->shop->name }}
                </a>
            </p>
        @endif

        <div class="mt-auto pt-2">
            <span class="fw-bold fs-5 text-body-emphasis">
                {{ number_format($product->price, 0, ',', '.') }} VND
            </span>
        </div>
    </div>

    <div class="card-footer bg-transparent border-top d-flex justify-content-between align-items-center pb-3">
        <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-outline-secondary">
            Details
        </a>

        @auth
            <form action="{{ route('shop.wishlist.toggle', $product) }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm {{ $inWishlist ? 'btn-danger' : 'btn-outline-danger' }}">
                    <i class="bi {{ $inWishlist ? 'bi-heart-fill' : 'bi-heart' }}"></i>
                </button>
            </form>
        @else
            <a href="{{ route('login') }}" class="btn btn-sm btn-outline-danger" title="Sign in to save items">
                <i class="bi bi-heart"></i>
            </a>
        @endauth
    </div>
</div>
