<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryAssignment extends Model
{
    protected $fillable = ['shipment_id', 'delivery_person_id', 'assigned_by', 'assigned_at', 'ended_at'];
    protected function casts(): array { return ['assigned_at' => 'datetime', 'ended_at' => 'datetime']; }
    public function shipment() { return $this->belongsTo(Shipment::class); }
    public function deliveryPerson() { return $this->belongsTo(User::class, 'delivery_person_id'); }
    public function assignedBy() { return $this->belongsTo(User::class, 'assigned_by'); }
}
