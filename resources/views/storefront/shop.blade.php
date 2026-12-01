@extends('layouts.app')
@section('title', $shop->name)
@section('content')
<section class="page-banner"><div class="container"><span class="eyebrow">KoraCart seller</span><h1>{{ $shop->name }}</h1><p>{{ $shop->description }}</p></div></section>
<section class="section container"><div class="section-heading"><div><h2>Shop products</h2><p class="muted">{{ $products->total() }} products listed</p></div></div><div class="product-grid">@forelse($products as $product)@include('partials.product-card', ['product' => $product])@empty<div class="empty-state">This shop has no active products yet.</div>@endforelse</div><div class="pagination-wrap">{{ $products->links() }}</div></section>
@endsection
