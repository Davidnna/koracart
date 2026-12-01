@extends('layouts.app')
@section('title', $product->name)
@section('content')
<section class="section container"><div class="breadcrumbs"><a href="{{ route('storefront.home') }}">Home</a> / <a href="{{ route('storefront.products') }}">Shop</a> / {{ $product->name }}</div><div class="product-detail"><div class="detail-image">@php($image = $product->images->first()?->image_path)<img src="{{ $image ? (str_starts_with($image, 'http') ? $image : Storage::url($image)) : 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=900&q=85' }}" alt="{{ $product->name }}"></div><div class="detail-copy"><span class="eyebrow">{{ $product->category?->name ?? 'Marketplace find' }}</span><h1>{{ $product->name }}</h1><div class="detail-price">₦{{ number_format($product->price_kobo / 100, 2) }}</div><p>{{ $product->description }}</p><div class="seller-line">Sold by <a href="{{ route('storefront.shop', $product->shop->slug) }}">{{ $product->shop->name }}</a></div><p class="stock-line">{{ $product->stock_quantity > 0 ? $product->stock_quantity.' available' : 'Currently unavailable' }}</p>
    @auth
        @if(auth()->user()->hasRole('customer') && $product->stock_quantity > 0)
            <form action="{{ route('cart.add', $product) }}" method="POST" class="add-cart-form">@csrf<label>Quantity<input type="number" name="quantity" value="1" min="1" max="{{ min(50, $product->stock_quantity) }}"></label><button class="button button-primary">Add to cart <span>→</span></button></form>
        @elseif($product->stock_quantity <= 0)<button class="button button-disabled" disabled>Out of stock</button>
        @endif
    @else<a href="{{ route('login') }}" class="button button-primary">Sign in to shop</a>@endauth
    <div class="detail-assurance"><span>✓ Secure checkout</span><span>✓ Delivery updates</span><span>✓ Seller-managed orders</span></div></div></div></section>
@if($product->reviews->isNotEmpty())<section class="section section-tint"><div class="container"><h2>Customer reviews</h2><div class="review-list">@foreach($product->reviews as $review)<article class="review-card"><strong>{{ $review->customer->name }}</strong><span class="stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span><p>{{ $review->comment }}</p></article>@endforeach</div></div></section>@endif
@if($related->isNotEmpty())<section class="section container"><div class="section-heading"><h2>You may also like</h2></div><div class="product-grid">@foreach($related as $product)@include('partials.product-card', ['product' => $product])@endforeach</div></section>@endif
@endsection
