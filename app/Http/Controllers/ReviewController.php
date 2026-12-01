<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, OrderItem $item)
    {
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:1500']]);
        abort_unless($item->vendorOrder->order->customer_id === $request->user()->id, 403);
        abort_unless($item->vendorOrder->status === 'delivered', 422, 'You can review a product after delivery.');
        abort_if($item->review()->exists(), 422, 'You have already reviewed this purchase.');
        $item->review()->create([
            'customer_id' => $request->user()->id,
            'product_id' => $item->product_id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
            'status' => 'published',
        ]);
        return back()->with('success', 'Thank you for reviewing this product.');
    }
}
