<?php

namespace App\Http\Controllers;

use App\Models\Order;

class CustomerOrderController extends Controller
{
    public function index()
    {
        $orders = Order::where('customer_id', auth()->id())->with('vendorOrders.shipment')->latest()->paginate(12);
        return view('orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        abort_unless($order->customer_id === auth()->id() || auth()->user()->hasRole('admin'), 403);
        $order->load(['vendorOrders.shop', 'vendorOrders.items.product', 'vendorOrders.shipment.tracking.updater', 'payments']);
        return view('orders.show', compact('order'));
    }
}
