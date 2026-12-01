<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = app(CartService::class)->cartFor($request->user())->load('items.product.shop');
        return view('cart.index', compact('cart'));
    }

    public function add(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:50']]);
        app(CartService::class)->add($request->user(), $product, (int) ($data['quantity'] ?? 1));
        return redirect()->route('cart.index')->with('success', 'Product added to your cart.');
    }

    public function update(Request $request, CartItem $item)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:50']]);
        abort_unless($item->cart->user_id === $request->user()->id, 403);
        if ($data['quantity'] > $item->product->stock_quantity) {
            throw ValidationException::withMessages(['quantity' => 'The requested quantity exceeds available stock.']);
        }
        $item->update(['quantity' => $data['quantity']]);
        return back()->with('success', 'Cart updated.');
    }

    public function remove(Request $request, CartItem $item)
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403);
        $item->delete();
        return back()->with('success', 'Product removed from your cart.');
    }
}
