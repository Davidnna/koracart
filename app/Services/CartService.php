<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function cartFor(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id], ['status' => 'active']);
    }

    public function add(User $user, Product $product, int $quantity): Cart
    {
        abort_unless($product->status === 'active' && $product->shop?->status === 'active' && $product->shop?->vendor?->status === 'approved' && $product->shop?->vendor?->user?->is_active, 404);
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Choose at least one item.']);
        }

        $cart = $this->cartFor($user);
        $item = $cart->items()->firstOrNew(['product_id' => $product->id]);
        $newQuantity = (int) $item->quantity + $quantity;

        if ($newQuantity > $product->stock_quantity) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity is not currently available.']);
        }

        $item->quantity = $newQuantity;
        $item->save();

        return $cart->load('items.product.shop');
    }
}
