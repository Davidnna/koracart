<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $attributes = ['is_active' => true];
    protected $fillable = ['name', 'email', 'phone', 'password', 'is_active'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function roles() { return $this->belongsToMany(Role::class, 'user_roles')->withTimestamps(); }
    public function hasRole(string ...$roles): bool { return $this->roles()->whereIn('slug', $roles)->exists(); }
    public function assignRole(string $slug): void
    {
        $role = Role::where('slug', $slug)->firstOrFail();
        $this->roles()->syncWithoutDetaching([$role->id]);
    }
    public function vendorProfile() { return $this->hasOne(VendorProfile::class); }
    public function addresses() { return $this->hasMany(Address::class); }
    public function cart() { return $this->hasOne(Cart::class); }
    public function orders() { return $this->hasMany(Order::class, 'customer_id'); }
    public function customNotifications() { return $this->hasMany(UserNotification::class); }
    public function deliveryAssignments() { return $this->hasMany(DeliveryAssignment::class, 'delivery_person_id'); }
}
