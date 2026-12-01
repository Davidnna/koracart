<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawalRequest extends Model
{
    protected $fillable = ['vendor_id', 'amount_kobo', 'bank_name', 'account_name', 'account_number', 'status', 'reviewed_by', 'admin_note', 'paid_at'];
    protected function casts(): array { return ['amount_kobo' => 'integer', 'paid_at' => 'datetime']; }
    public function vendor() { return $this->belongsTo(VendorProfile::class, 'vendor_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function walletTransaction() { return $this->hasOne(VendorWalletTransaction::class); }
}
