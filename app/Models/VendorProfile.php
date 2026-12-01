<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorProfile extends Model
{
    protected $fillable = ['user_id', 'business_name', 'business_phone', 'description', 'status', 'rejection_reason', 'reviewed_by', 'submitted_at', 'reviewed_at'];
    protected function casts(): array { return ['submitted_at' => 'datetime', 'reviewed_at' => 'datetime']; }
    public function user() { return $this->belongsTo(User::class); }
    public function shop() { return $this->hasOne(Shop::class, 'vendor_id'); }
    public function orders() { return $this->hasMany(VendorOrder::class, 'vendor_id'); }
    public function walletTransactions() { return $this->hasMany(VendorWalletTransaction::class, 'vendor_id'); }
    public function withdrawalRequests() { return $this->hasMany(WithdrawalRequest::class, 'vendor_id'); }
}
