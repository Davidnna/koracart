<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commission extends Model
{
    protected $fillable = ['vendor_order_id', 'vendor_id', 'rate_snapshot', 'commission_amount_kobo', 'status'];
    protected function casts(): array { return ['rate_snapshot' => 'decimal:2', 'commission_amount_kobo' => 'integer']; }
    public function vendorOrder() { return $this->belongsTo(VendorOrder::class); }
    public function vendor() { return $this->belongsTo(VendorProfile::class, 'vendor_id'); }
}
