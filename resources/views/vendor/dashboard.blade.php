@extends('layouts.app')

@section('title', 'Seller dashboard')

@section('content')
<section class="dashboard-shell">
    <div class="container dashboard-layout">
        @include('vendor.partials.sidebar', ['active' => 'dashboard'])

        <div class="dashboard-content">
            <div class="dashboard-title">
                <div>
                    <span class="eyebrow">Seller overview</span>
                    <h1>Welcome, {{ auth()->user()->name }}</h1>
                    <p class="muted">Manage your shop and monitor your marketplace activity.</p>
                </div>
                <a class="button button-primary" href="{{ route('vendor.products.create') }}">Add a product</a>
            </div>

            <div class="stats-grid">
                <article class="stat-card"><span>Products</span><strong>{{ number_format($stats['products']) }}</strong><small>Products in your shop</small></article>
                <article class="stat-card"><span>Vendor orders</span><strong>{{ number_format($stats['orders']) }}</strong><small>Orders received</small></article>
                <article class="stat-card"><span>Sales value</span><strong>₦{{ number_format($stats['sales'] / 100, 2) }}</strong><small>Orders in active fulfilment stages</small></article>
                <article class="stat-card"><span>Wallet balance</span><strong>₦{{ number_format($stats['balance'] / 100, 2) }}</strong><small>Ledger balance before pending withdrawals</small></article>
            </div>

            <div class="dashboard-title">
                <div><h2>Recent orders</h2><p class="muted">The latest orders placed with your shop.</p></div>
                <a class="text-link" href="{{ route('vendor.orders.index') }}">View all orders →</a>
            </div>

            <div class="table-card">
                <table class="data-table">
                    <thead><tr><th>Vendor order</th><th>Marketplace order</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse($orders as $vendorOrder)
                        <tr>
                            <td><strong>{{ $vendorOrder->vendor_order_number }}</strong></td>
                            <td>{{ $vendorOrder->order?->order_number ?? '—' }}</td>
                            <td>{{ $vendorOrder->created_at?->format('d M Y') }}</td>
                            <td>₦{{ number_format($vendorOrder->subtotal_kobo / 100, 2) }}</td>
                            <td><span class="status-pill status-{{ $vendorOrder->status }}">{{ str_replace('_', ' ', $vendorOrder->status) }}</span></td>
                            <td><a class="text-link" href="{{ route('vendor.orders.show', $vendorOrder) }}">Details</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty">You have not received any orders yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
