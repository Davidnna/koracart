<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $fillable = ['vendor_order_id', 'tracking_number', 'status', 'recipient_name', 'recipient_phone', 'delivery_address', 'delivery_city', 'delivery_state', 'delivered_at'];
    protected function casts(): array { return ['delivered_at' => 'datetime']; }
    public function vendorOrder() { return $this->belongsTo(VendorOrder::class); }
    public function tracking() { return $this->hasMany(ShipmentTracking::class)->orderBy('occurred_at'); }
    public function assignments() { return $this->hasMany(DeliveryAssignment::class); }
    public function activeAssignment() { return $this->hasOne(DeliveryAssignment::class)->whereNull('ended_at')->latestOfMany(); }
}
