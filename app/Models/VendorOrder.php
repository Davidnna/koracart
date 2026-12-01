<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorOrder extends Model
{
    protected $fillable = ['order_id', 'vendor_id', 'shop_id', 'vendor_order_number', 'subtotal_kobo', 'delivery_fee_kobo', 'commission_rate', 'commission_kobo', 'vendor_net_kobo', 'status'];
    protected function casts(): array { return ['subtotal_kobo' => 'integer', 'delivery_fee_kobo' => 'integer', 'commission_rate' => 'decimal:2', 'commission_kobo' => 'integer', 'vendor_net_kobo' => 'integer']; }
    public function order() { return $this->belongsTo(Order::class); }
    public function vendor() { return $this->belongsTo(VendorProfile::class, 'vendor_id'); }
    public function shop() { return $this->belongsTo(Shop::class); }
    public function items() { return $this->hasMany(OrderItem::class); }
    public function shipment() { return $this->hasOne(Shipment::class); }
    public function commission() { return $this->hasOne(Commission::class); }
}
