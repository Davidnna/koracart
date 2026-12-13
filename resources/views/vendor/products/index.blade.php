@extends('layouts.app')

@section('title', 'My products')

@section('content')
<section class="dashboard-shell">
    <div class="container dashboard-layout">
        @include('vendor.partials.sidebar', ['active' => 'products'])

        <div class="dashboard-content">
            <div class="dashboard-title">
                <div><span class="eyebrow">Catalogue management</span><h1>My products</h1><p class="muted">Create and maintain the products listed in your shop.</p></div>
                <a class="button button-primary" href="{{ route('vendor.products.create') }}">Add product</a>
            </div>

            <div class="table-card">
                <table class="data-table">
                    <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td><strong>{{ $product->name }}</strong><small>{{ $product->sku ?: 'No SKU' }}</small></td>
                            <td>{{ $product->category?->name ?? 'Uncategorised' }}</td>
                            <td>₦{{ number_format($product->price_kobo / 100, 2) }}</td>
                            <td>{{ number_format($product->stock_quantity) }}</td>
                            <td><span class="status-pill status-{{ $product->status }}">{{ ucfirst($product->status) }}</span></td>
                            <td>
                                <a class="text-link" href="{{ route('vendor.products.edit', $product) }}">Edit</a>
                                @if($product->status !== 'archived')
                                    <form class="inline-form" method="POST" action="{{ route('vendor.products.destroy', $product) }}" onsubmit="return confirm('Archive this product? Existing order records will be retained.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="remove-link">Archive</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty">You have not added any products yet. Select “Add product” to create your first listing.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $products->links() }}</div>
        </div>
    </div>
</section>
@endsection
