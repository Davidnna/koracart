<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorWalletTransaction extends Model
{
    protected $fillable = ['vendor_id', 'vendor_order_id', 'withdrawal_request_id', 'type', 'amount_kobo', 'reference', 'description'];
    protected function casts(): array { return ['amount_kobo' => 'integer']; }
    public function vendor() { return $this->belongsTo(VendorProfile::class, 'vendor_id'); }
    public function vendorOrder() { return $this->belongsTo(VendorOrder::class); }
    public function withdrawalRequest() { return $this->belongsTo(WithdrawalRequest::class); }
}
