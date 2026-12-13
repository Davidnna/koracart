<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class WithdrawalRequest extends Model
{
    protected $fillable = ['vendor_id', 'amount_kobo', 'bank_name', 'account_name', 'account_number', 'status', 'reviewed_by', 'admin_note', 'paid_at'];
    protected function casts(): array { return ['amount_kobo' => 'integer', 'paid_at' => 'datetime']; }

    public function getAccountNameAttribute($value): string
    {
        $encrypted = $this->attributes['account_name_encrypted'] ?? null;
        return $encrypted ? Crypt::decryptString($encrypted) : (string) $value;
    }

    public function setAccountNameAttribute($value): void
    {
        $plain = (string) $value;
        $this->attributes['account_name'] = 'Protected';
        $this->attributes['account_name_encrypted'] = Crypt::encryptString($plain);
    }

    public function getAccountNumberAttribute($value): string
    {
        $encrypted = $this->attributes['account_number_encrypted'] ?? null;
        return $encrypted ? Crypt::decryptString($encrypted) : (string) $value;
    }

    public function setAccountNumberAttribute($value): void
    {
        $plain = (string) $value;
        $this->attributes['account_number'] = '******'.substr($plain, -4);
        $this->attributes['account_number_encrypted'] = Crypt::encryptString($plain);
    }
    public function vendor() { return $this->belongsTo(VendorProfile::class, 'vendor_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function walletTransaction() { return $this->hasOne(VendorWalletTransaction::class); }
}
