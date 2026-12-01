<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['shop_id', 'category_id', 'name', 'slug', 'sku', 'description', 'price_kobo', 'stock_quantity', 'status', 'is_featured'];
    protected function casts(): array { return ['price_kobo' => 'integer', 'stock_quantity' => 'integer', 'is_featured' => 'boolean']; }
    public function shop() { return $this->belongsTo(Shop::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function images() { return $this->hasMany(ProductImage::class)->orderBy('sort_order'); }
    public function orderItems() { return $this->hasMany(OrderItem::class); }
    public function reviews() { return $this->hasMany(Review::class)->where('status', 'published'); }
    public function scopePublished(Builder $query): Builder { return $query->where('status', 'active')->where(function ($q) { $q->whereNull('category_id')->orWhereHas('category', fn ($category) => $category->where('is_active', true)); })->whereHas('shop', fn ($q) => $q->where('status', 'active')->whereHas('vendor', fn ($v) => $v->where('status', 'approved')->whereHas('user', fn ($u) => $u->where('is_active', true)))); }
}
