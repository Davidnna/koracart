<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['customer_id', 'order_number', 'subtotal_kobo', 'delivery_fee_kobo', 'total_kobo', 'currency', 'payment_status', 'fulfilment_status', 'shipping_name', 'shipping_phone', 'shipping_address', 'shipping_city', 'shipping_state', 'shipping_postal_code', 'shipping_country', 'customer_note'];
    protected function casts(): array { return ['subtotal_kobo' => 'integer', 'delivery_fee_kobo' => 'integer', 'total_kobo' => 'integer']; }
    public function customer() { return $this->belongsTo(User::class, 'customer_id'); }
    public function vendorOrders() { return $this->hasMany(VendorOrder::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function reservations() { return $this->hasMany(InventoryReservation::class); }
}
