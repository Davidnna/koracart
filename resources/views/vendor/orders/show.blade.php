@extends('layouts.app')

@section('title', 'Order '.$vendorOrder->vendor_order_number)

@section('content')
<section class="dashboard-shell">
    <div class="container dashboard-layout">
        @include('vendor.partials.sidebar', ['active' => 'orders'])

        <div class="dashboard-content narrow-content">
            <div class="dashboard-title">
                <div><span class="eyebrow">Order details</span><h1>{{ $vendorOrder->vendor_order_number }}</h1><span class="status-pill status-{{ $vendorOrder->status }}">{{ str_replace('_', ' ', $vendorOrder->status) }}</span></div>
                <a class="button button-outline" href="{{ route('vendor.orders.index') }}">Back to orders</a>
            </div>

            <div class="order-overview">
                <div class="form-panel">
                    <h2>Customer</h2>
                    <p><strong>{{ $vendorOrder->order->shipping_name }}</strong><br>{{ $vendorOrder->order->shipping_phone }}<br>{{ $vendorOrder->order->customer?->email }}</p>
                </div>
                <div class="form-panel">
                    <h2>Delivery address</h2>
                    <p>{{ $vendorOrder->order->shipping_address }}<br>{{ $vendorOrder->order->shipping_city }}, {{ $vendorOrder->order->shipping_state }}<br>{{ $vendorOrder->order->shipping_country }}</p>
                </div>
            </div>

            <div class="form-panel">
                <h2>Items in this vendor order</h2>
                <div class="order-line-items">
                    @foreach($vendorOrder->items as $item)
                        <div class="order-line">
                            <span>{{ $item->product_name_snapshot }} × {{ $item->quantity }}</span>
                            <strong>₦{{ number_format($item->line_total_kobo / 100, 2) }}</strong>
                        </div>
                    @endforeach
                </div>
                <div class="order-line"><span>Items subtotal</span><strong>₦{{ number_format($vendorOrder->subtotal_kobo / 100, 2) }}</strong></div>
                <div class="order-line"><span>Delivery fee</span><strong>₦{{ number_format($vendorOrder->delivery_fee_kobo / 100, 2) }}</strong></div>
                <div class="order-line"><span>Platform commission ({{ number_format((float) $vendorOrder->commission_rate, 2) }}%)</span><strong>₦{{ number_format($vendorOrder->commission_kobo / 100, 2) }}</strong></div>
                <div class="order-line"><span>Estimated vendor net</span><strong>₦{{ number_format($vendorOrder->vendor_net_kobo / 100, 2) }}</strong></div>
            </div>

            @if($vendorOrder->status === 'paid' || $vendorOrder->status === 'processing')
                <div class="form-panel" style="margin-top:16px">
                    <h2>Update fulfilment status</h2>
                    <p>Move the order to the next available fulfilment stage. Delivery assignment is handled by the platform administrator.</p>
                    <form method="POST" action="{{ route('vendor.orders.status', $vendorOrder) }}">
                        @csrf
                        @method('PATCH')
                        <label>New status
                            <select name="status" required>
                                @if($vendorOrder->status === 'paid')
                                    <option value="processing">Processing</option>
                                @elseif($vendorOrder->status === 'processing')
                                    <option value="ready_for_dispatch">Ready for dispatch</option>
                                @endif
                            </select>
                        </label>
                        <button class="button button-primary" type="submit">Update order</button>
                    </form>
                </div>
            @endif

            @if($vendorOrder->shipment)
                <div class="tracking-panel">
                    <div class="tracking-header">
                        <strong>Delivery tracking: {{ $vendorOrder->shipment->tracking_number }}</strong>
                        <small>Current status: {{ str_replace('_', ' ', $vendorOrder->shipment->status) }}</small>
                    </div>
                    <div class="tracking-timeline">
                        @forelse($vendorOrder->shipment->tracking as $event)
                            <div class="tracking-event">
                                <span class="timeline-dot"></span>
                                <div><strong>{{ str_replace('_', ' ', ucfirst($event->status)) }}</strong><small>{{ $event->occurred_at?->format('d M Y, g:i a') }}</small>@if($event->remarks)<p>{{ $event->remarks }}</p>@endif</div>
                            </div>
                        @empty
                            <p class="tracking-pending">No delivery updates have been recorded yet.</p>
                        @endforelse
                    </div>
                </div>
            @else
                <p class="tracking-pending">A delivery tracking record will appear here after the platform administrator assigns a delivery person.</p>
            @endif
        </div>
    </div>
</section>
@endsection
