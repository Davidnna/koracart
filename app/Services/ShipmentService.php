<?php

namespace App\Services;

use App\Models\DeliveryAssignment;
use App\Models\Shipment;
use App\Models\ShipmentTracking;
use App\Models\User;
use App\Models\VendorOrder;
use App\Models\VendorWalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(private readonly NotificationService $notifications, private readonly AuditService $audit) {}

    public function assign(VendorOrder $vendorOrder, User $deliveryPerson, User $admin): Shipment
    {
        if (!$deliveryPerson->is_active || !$deliveryPerson->hasRole('delivery')) {
            throw ValidationException::withMessages([
                'delivery_person_id' => 'Only active delivery personnel can be assigned to a shipment.',
            ]);
        }

        return DB::transaction(function () use ($vendorOrder, $deliveryPerson, $admin) {
            $vendorOrder = VendorOrder::with('order')->lockForUpdate()->findOrFail($vendorOrder->id);
            if (!in_array($vendorOrder->status, ['ready_for_dispatch', 'dispatched'], true)) {
                throw ValidationException::withMessages(['shipment' => 'Only orders marked Ready for Dispatch can be assigned.']);
            }

            $shipment = Shipment::firstOrCreate(['vendor_order_id' => $vendorOrder->id], [
                'tracking_number' => 'VMT-'.Str::upper(Str::random(10)),
                'status' => 'assigned',
                'recipient_name' => $vendorOrder->order->shipping_name,
                'recipient_phone' => $vendorOrder->order->shipping_phone,
                'delivery_address' => $vendorOrder->order->shipping_address,
                'delivery_city' => $vendorOrder->order->shipping_city,
                'delivery_state' => $vendorOrder->order->shipping_state,
            ]);

            $active = $shipment->assignments()->whereNull('ended_at')->first();
            if ($active) {
                $active->update(['ended_at' => now()]);
            }

            $shipment->assignments()->create([
                'delivery_person_id' => $deliveryPerson->id,
                'assigned_by' => $admin->id,
                'assigned_at' => now(),
            ]);
            $shipment->update(['status' => 'assigned']);
            $vendorOrder->update(['status' => 'dispatched']);

            ShipmentTracking::create([
                'shipment_id' => $shipment->id,
                'updated_by' => $admin->id,
                'status' => 'assigned',
                'remarks' => 'Delivery personnel assigned.',
                'occurred_at' => now(),
            ]);

            $this->notifications->send($deliveryPerson, 'delivery_assigned', 'New delivery assigned', 'A shipment has been assigned to you.', ['shipment_id' => $shipment->id]);
            $this->notifications->send($vendorOrder->order->customer_id, 'shipment_assigned', 'Delivery arranged', 'Your order has been assigned for delivery.', ['shipment_id' => $shipment->id]);
            $this->audit->record('shipment.assigned', $shipment, ['delivery_person_id' => $deliveryPerson->id]);

            return $shipment->fresh();
        }, 3);
    }

    public function updateStatus(Shipment $shipment, User $actor, string $status, ?string $remarks = null): Shipment
    {
        $allowed = ['picked_up', 'in_transit', 'out_for_delivery', 'delivered', 'delivery_failed', 'returned'];

        return DB::transaction(function () use ($shipment, $actor, $status, $remarks, $allowed) {
            $shipment = Shipment::with('vendorOrder.order', 'activeAssignment')->lockForUpdate()->findOrFail($shipment->id);
            if (!in_array($status, $allowed, true)) {
                throw ValidationException::withMessages(['status' => 'This delivery status is not permitted.']);
            }
            if ($actor->hasRole('delivery') && $shipment->activeAssignment?->delivery_person_id !== $actor->id) {
                abort(403, 'This shipment is not assigned to you.');
            }

            $transitions = [
                'assigned' => ['picked_up', 'delivery_failed'],
                'picked_up' => ['in_transit', 'delivery_failed'],
                'in_transit' => ['out_for_delivery', 'delivery_failed'],
                'out_for_delivery' => ['delivered', 'delivery_failed'],
                'delivery_failed' => ['out_for_delivery', 'returned'],
            ];
            if (!in_array($status, $transitions[$shipment->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'The requested status transition is not valid.']);
            }

            $shipment->update([
                'status' => $status,
                'delivered_at' => $status === 'delivered' ? now() : $shipment->delivered_at,
            ]);
            ShipmentTracking::create([
                'shipment_id' => $shipment->id,
                'updated_by' => $actor->id,
                'status' => $status,
                'remarks' => $remarks,
                'occurred_at' => now(),
            ]);

            $vendorOrder = $shipment->vendorOrder;
            if ($status === 'delivered') {
                $vendorOrder->update(['status' => 'delivered']);
                VendorWalletTransaction::firstOrCreate([
                    'reference' => 'SALE-'.$vendorOrder->vendor_order_number,
                ], [
                    'vendor_id' => $vendorOrder->vendor_id,
                    'vendor_order_id' => $vendorOrder->id,
                    'type' => 'credit',
                    'amount_kobo' => $vendorOrder->vendor_net_kobo,
                    'description' => 'Net earnings released after delivery for '.$vendorOrder->vendor_order_number,
                ]);
                $remaining = $vendorOrder->order->vendorOrders()->where('id', '!=', $vendorOrder->id)->where('status', '!=', 'delivered')->exists();
                $anyDelivered = $vendorOrder->order->vendorOrders()->where('status', 'delivered')->exists();
                $vendorOrder->order->update(['fulfilment_status' => $remaining ? 'partially_delivered' : ($anyDelivered ? 'delivered' : 'processing')]);
            } elseif ($status === 'delivery_failed') {
                $vendorOrder->update(['status' => 'delivery_failed']);
            } elseif ($status === 'returned') {
                $vendorOrder->update(['status' => 'returned']);
            }

            $this->notifications->send($vendorOrder->order->customer_id, 'delivery_update', 'Delivery update: '.str_replace('_', ' ', ucfirst($status)), $remarks ?: 'Your shipment status has been updated.', ['shipment_id' => $shipment->id]);
            $this->notifications->send($vendorOrder->vendor->user_id, 'delivery_update', 'Shipment status updated', 'A shipment status has changed to '.str_replace('_', ' ', $status).'.', ['shipment_id' => $shipment->id]);
            $this->audit->record('shipment.status_updated', $shipment, ['status' => $status, 'remarks' => $remarks]);

            return $shipment->fresh();
        }, 3);
    }
}
