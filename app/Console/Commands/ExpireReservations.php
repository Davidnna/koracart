<?php

namespace App\Console\Commands;

use App\Models\InventoryReservation;
use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireReservations extends Command
{
    protected $signature = 'koracart:expire-reservations';
    protected $description = 'Expire unpaid orders and release reserved inventory.';

    public function handle(NotificationService $notifications): int
    {
        $orderIds = InventoryReservation::where('status', 'reserved')
            ->where('expires_at', '<=', now())->pluck('order_id')->unique();

        foreach ($orderIds as $orderId) {
            DB::transaction(function () use ($orderId, $notifications) {
                $order = Order::whereKey($orderId)->lockForUpdate()->first();
                if (!$order || $order->payment_status === 'paid' || $order->fulfilment_status !== 'pending') {
                    return;
                }
                $reservations = InventoryReservation::where('order_id', $order->id)->where('status', 'reserved')->lockForUpdate()->get();
                if ($reservations->isEmpty() || $reservations->contains(fn ($reservation) => $reservation->expires_at->isFuture())) {
                    return;
                }
                foreach ($reservations as $reservation) {
                    $reservation->update(['status' => 'expired']);
                }
                $order->update(['payment_status' => 'expired', 'fulfilment_status' => 'expired']);
                $order->payments()->whereIn('status', ['pending', 'initialising'])->update(['status' => 'expired']);
                $notifications->send($order->customer_id, 'order_expired', 'Order reservation expired', 'Your unpaid order expired because the payment window elapsed. You can place a new order.', ['order_id' => $order->id]);
            }, 3);
        }

        $this->info('Expired unpaid reservations processed.');
        return self::SUCCESS;
    }
}
