@extends('layouts.app')

@section('title', 'Vendor orders')

@section('content')
<section class="dashboard-shell">
    <div class="container dashboard-layout">
        @include('vendor.partials.sidebar', ['active' => 'orders'])

        <div class="dashboard-content">
            <div class="dashboard-title">
                <div><span class="eyebrow">Order fulfilment</span><h1>Customer orders</h1><p class="muted">Review orders assigned to your shop and progress them through fulfilment.</p></div>
            </div>

            <div class="table-card">
                <table class="data-table">
                    <thead><tr><th>Vendor order</th><th>Customer</th><th>Order date</th><th>Subtotal</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse($orders as $vendorOrder)
                        <tr>
                            <td><strong>{{ $vendorOrder->vendor_order_number }}</strong><small>{{ $vendorOrder->order?->order_number }}</small></td>
                            <td>{{ $vendorOrder->order?->customer?->name ?? $vendorOrder->order?->shipping_name ?? 'Customer' }}</td>
                            <td>{{ $vendorOrder->created_at?->format('d M Y') }}</td>
                            <td>₦{{ number_format($vendorOrder->subtotal_kobo / 100, 2) }}</td>
                            <td><span class="status-pill status-{{ $vendorOrder->status }}">{{ str_replace('_', ' ', $vendorOrder->status) }}</span></td>
                            <td><a class="text-link" href="{{ route('vendor.orders.show', $vendorOrder) }}">View order</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty">No customer orders have been received by your shop.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $orders->links() }}</div>
        </div>
    </div>
</section>
@endsection
