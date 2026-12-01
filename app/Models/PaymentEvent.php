<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentEvent extends Model
{
    protected $fillable = ['payment_id', 'event_key', 'event_type', 'signature_valid', 'payload'];
    protected function casts(): array { return ['signature_valid' => 'boolean', 'payload' => 'array']; }
    public function payment() { return $this->belongsTo(Payment::class); }
}
