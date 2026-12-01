<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAssignment;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function dashboard(Request $request)
    {
        $assignments = DeliveryAssignment::where('delivery_person_id', $request->user()->id)->whereNull('ended_at')
            ->with('shipment.vendorOrder.order')->latest()->paginate(15);
        return view('delivery.dashboard', compact('assignments'));
    }

    public function show(Request $request, Shipment $shipment)
    {
        abort_unless($shipment->assignments()->where('delivery_person_id', $request->user()->id)->whereNull('ended_at')->exists(), 403);
        $shipment->load('vendorOrder.order', 'tracking.updater', 'activeAssignment');
        return view('delivery.show', compact('shipment'));
    }

    public function updateStatus(Request $request, Shipment $shipment, ShipmentService $service)
    {
        abort_unless($shipment->assignments()->where('delivery_person_id', $request->user()->id)->whereNull('ended_at')->exists(), 403);
        $data = $request->validate(['status' => ['required', 'in:picked_up,in_transit,out_for_delivery,delivered,delivery_failed,returned'], 'remarks' => ['nullable', 'string', 'max:1000']]);
        $service->updateStatus($shipment, $request->user(), $data['status'], $data['remarks'] ?? null);
        return back()->with('success', 'Delivery status updated.');
    }
}
