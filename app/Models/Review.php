<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = ['customer_id', 'product_id', 'order_item_id', 'rating', 'comment', 'status'];
    protected function casts(): array { return ['rating' => 'integer']; }
    public function customer() { return $this->belongsTo(User::class, 'customer_id'); }
    public function product() { return $this->belongsTo(Product::class); }
    public function orderItem() { return $this->belongsTo(OrderItem::class); }
}
