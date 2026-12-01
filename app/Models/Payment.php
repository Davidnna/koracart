<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['order_id', 'reference', 'amount_kobo', 'currency', 'gateway', 'status', 'gateway_transaction_id', 'authorization_url', 'paid_at', 'response_payload'];
    protected function casts(): array { return ['amount_kobo' => 'integer', 'paid_at' => 'datetime', 'response_payload' => 'array']; }
    public function order() { return $this->belongsTo(Order::class); }
    public function events() { return $this->hasMany(PaymentEvent::class); }
}
