<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorOrder;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VendorOrderController extends Controller
{
    public function index()
    {
        $vendorId = auth()->user()->vendorProfile->id;
        $orders = VendorOrder::where('vendor_id', $vendorId)->with(['order.customer', 'items'])->latest()->paginate(15);
        return view('vendor.orders.index', compact('orders'));
    }

    public function show(VendorOrder $vendorOrder)
    {
        abort_unless($vendorOrder->vendor_id === auth()->user()->vendorProfile->id, 403);
        $vendorOrder->load(['order.customer', 'items.product', 'shipment.tracking']);
        return view('vendor.orders.show', compact('vendorOrder'));
    }

    public function updateStatus(Request $request, VendorOrder $vendorOrder, NotificationService $notifications)
    {
        abort_unless($vendorOrder->vendor_id === auth()->user()->vendorProfile->id, 403);
        $data = $request->validate(['status' => ['required', 'in:processing,ready_for_dispatch']]);
        $transitions = ['paid' => ['processing'], 'processing' => ['ready_for_dispatch']];
        if (!in_array($data['status'], $transitions[$vendorOrder->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => 'This order status transition is not permitted.']);
        }
        $vendorOrder->update(['status' => $data['status']]);
        $notifications->send($vendorOrder->order->customer_id, 'order_update', 'Order status updated', 'Your order '.$vendorOrder->vendor_order_number.' is now '.str_replace('_', ' ', $data['status']).'.', ['vendor_order_id' => $vendorOrder->id]);
        return back()->with('success', 'Order status updated.');
    }
}
