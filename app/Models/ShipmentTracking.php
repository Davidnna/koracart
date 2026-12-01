<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShipmentTracking extends Model
{
    protected $fillable = ['shipment_id', 'updated_by', 'status', 'remarks', 'occurred_at'];
    protected function casts(): array { return ['occurred_at' => 'datetime']; }
    public function shipment() { return $this->belongsTo(Shipment::class); }
    public function updater() { return $this->belongsTo(User::class, 'updated_by'); }
}
