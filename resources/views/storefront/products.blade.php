@extends('layouts.app')
@section('title', 'Shop products')
@section('content')
<section class="page-banner"><div class="container"><span class="eyebrow">The KoraCart marketplace</span><h1>Explore products</h1><p>Browse great finds from independent sellers.</p></div></section>
<section class="section container shop-layout">
    <aside class="filter-panel"><h3>Categories</h3><a href="{{ route('storefront.products') }}" class="filter-link">All products</a>@foreach($categories as $category)<a href="{{ route('storefront.products', ['category' => $category->slug]) }}" class="filter-link {{ request('category') === $category->slug ? 'selected' : '' }}">{{ $category->name }}</a>@endforeach
        <form method="GET" action="{{ route('storefront.products') }}" class="filter-form"><input type="hidden" name="q" value="{{ request('q') }}"><input type="hidden" name="category" value="{{ request('category') }}"><h3>Price range (₦)</h3><label>Minimum<input type="number" name="min_price" min="0" value="{{ request('min_price') }}"></label><label>Maximum<input type="number" name="max_price" min="0" value="{{ request('max_price') }}"></label><button class="button button-primary button-block">Apply filters</button></form>
    </aside>
    <div class="shop-results"><div class="results-toolbar"><span>{{ $products->total() }} products found</span><form method="GET" action="{{ route('storefront.products') }}">@foreach(request()->except('sort','page') as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach<select name="sort" onchange="this.form.submit()"><option value="latest">Newest first</option><option value="price_asc" @selected(request('sort') === 'price_asc')>Price: low to high</option><option value="price_desc" @selected(request('sort') === 'price_desc')>Price: high to low</option></select></form></div><div class="product-grid">@forelse($products as $product)@include('partials.product-card', ['product' => $product])@empty<div class="empty-state"><h3>No products found</h3><p>Try changing your search or filters.</p></div>@endforelse</div><div class="pagination-wrap">{{ $products->links() }}</div></div>
</section>
@endsection
