@extends('layouts.app')
@section('title', 'Everything you need. One marketplace.')
@section('content')
<section class="hero-section">
    <div class="container hero-panel">
        <div class="hero-copy">
            <span class="eyebrow">A marketplace made for choice</span>
            <h1>Shop from multiple sellers <span>in one place.</span></h1>
            <p>Discover a wide range of products, great deals and trusted independent sellers on KoraCart.</p>
            <div class="hero-actions"><a href="{{ route('storefront.products') }}" class="button button-primary">Explore products <span>→</span></a><a href="{{ route('vendor.apply.form') }}" class="button button-outline">Start selling</a></div>
            <div class="hero-proof"><span>✓ One convenient checkout</span><span>✓ Secure online payments</span></div>
        </div>
        <div class="hero-image"><img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=1200&q=85" onerror="this.src='https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=1200&q=85'" alt="Shopping bags and a customer browsing products"></div>
        <div class="hero-float-card"><span class="float-icon">✦</span><div><strong>More choice, less searching</strong><small>Explore different sellers in one place</small></div></div>
    </div>
</section>
<section class="trust-strip"><div class="container trust-grid"><div><span class="trust-icon">↗</span><div><strong>Multiple sellers</strong><small>One marketplace for more choice</small></div></div><div><span class="trust-icon">▣</span><div><strong>Secure payments</strong><small>Payments processed through Paystack</small></div></div><div><span class="trust-icon">⌖</span><div><strong>Order tracking</strong><small>Follow every delivery update</small></div></div><div><span class="trust-icon">♡</span><div><strong>Customer support</strong><small>Help when you need it</small></div></div></div></section>
<section class="section container">
    <div class="section-heading"><div><span class="eyebrow">Find what you need</span><h2>Shop by category</h2></div><a href="{{ route('storefront.products') }}" class="text-link">View all products →</a></div>
    <div class="category-grid">
        @php($categoryIcons = ['electronics' => '⌁', 'fashion' => '◇', 'home-living' => '⌂', 'beauty-health' => '✿', 'groceries' => '◉', 'sports-fitness' => '↗', 'books-stationery' => '▤'])
        @foreach($categories as $category)
            <a href="{{ route('storefront.products', ['category' => $category->slug]) }}" class="category-card"><span>{{ $categoryIcons[$category->slug] ?? '✦' }}</span><strong>{{ $category->name }}</strong></a>
        @endforeach
    </div>
</section>
@if($featured->isNotEmpty())
<section class="section section-tint"><div class="container"><div class="section-heading"><div><span class="eyebrow">Picked for you</span><h2>Featured finds</h2></div><a href="{{ route('storefront.products') }}" class="text-link">Explore the shop →</a></div><div class="product-grid">@foreach($featured as $product)@include('partials.product-card', ['product' => $product])@endforeach</div></div></section>
@endif
<section class="section container"><div class="section-heading"><div><span class="eyebrow">Discover something good</span><h2>Explore the marketplace</h2></div><a href="{{ route('storefront.products') }}" class="text-link">See everything →</a></div><div class="product-grid">@forelse($products as $product)@include('partials.product-card', ['product' => $product])@empty<div class="empty-state"><h3>Products are on their way</h3><p>New sellers and products will appear here soon.</p></div>@endforelse</div><div class="pagination-wrap">{{ $products->links() }}</div></section>
<section class="seller-cta"><div class="container seller-cta-inner"><div><span class="eyebrow eyebrow-light">Have products to sell?</span><h2>Bring your shop to KoraCart.</h2><p>Reach more customers and manage your orders from one seller dashboard.</p></div><a href="{{ route('vendor.apply.form') }}" class="button button-light">Become a seller <span>→</span></a></div></section>
@endsection
