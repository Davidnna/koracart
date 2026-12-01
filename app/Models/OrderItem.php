<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['vendor_order_id', 'product_id', 'product_name_snapshot', 'sku_snapshot', 'unit_price_kobo', 'quantity', 'line_total_kobo', 'product_snapshot'];
    protected function casts(): array { return ['unit_price_kobo' => 'integer', 'quantity' => 'integer', 'line_total_kobo' => 'integer', 'product_snapshot' => 'array']; }
    public function vendorOrder() { return $this->belongsTo(VendorOrder::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function review() { return $this->hasOne(Review::class); }
}
