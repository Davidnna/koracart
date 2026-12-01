@php
    $image = $product->images->first()?->image_path;
    $imageUrl = $image ? (str_starts_with($image, 'http') ? $image : Storage::url($image)) : 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=700&q=80';
@endphp
<article class="product-card">
    <a class="product-image" href="{{ route('storefront.product', $product->slug) }}">
        <img src="{{ $imageUrl }}" alt="{{ $product->name }}" loading="lazy">
        @if($product->is_featured)<span class="product-badge">Featured</span>@endif
    </a>
    <div class="product-info">
        <p class="product-category">{{ $product->category?->name ?? 'Everyday finds' }}</p>
        <a href="{{ route('storefront.product', $product->slug) }}" class="product-name">{{ $product->name }}</a>
        <div class="product-price">₦{{ number_format($product->price_kobo / 100, 2) }}</div>
        <div class="product-meta"><span>{{ $product->shop->name }}</span><span>{{ $product->stock_quantity > 0 ? 'In stock' : 'Sold out' }}</span></div>
    </div>
</article>
