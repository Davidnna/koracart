<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shop extends Model
{
    protected $fillable = ['vendor_id', 'name', 'slug', 'description', 'logo_path', 'banner_path', 'logo_file_id', 'banner_file_id', 'status'];
    public function vendor() { return $this->belongsTo(VendorProfile::class, 'vendor_id'); }
    public function products() { return $this->hasMany(Product::class); }
}
