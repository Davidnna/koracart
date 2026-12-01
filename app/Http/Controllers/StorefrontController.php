<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    public function home()
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->limit(8)->get();
        $products = Product::published()->with(['shop', 'images', 'category'])->latest()->paginate(12);
        $featured = Product::published()->where('is_featured', true)->with(['shop', 'images', 'category'])->limit(4)->get();
        return view('storefront.home', compact('categories', 'products', 'featured'));
    }

    public function products(Request $request)
    {
        $query = Product::published()->with(['shop', 'images', 'category']);
        if ($request->filled('q')) $query->where('name', 'like', '%'.$request->string('q').'%');
        if ($request->filled('category')) $query->whereHas('category', fn ($q) => $q->where('slug', $request->string('category')));
        if ($request->filled('min_price')) $query->where('price_kobo', '>=', (int) $request->input('min_price') * 100);
        if ($request->filled('max_price')) $query->where('price_kobo', '<=', (int) $request->input('max_price') * 100);
        if ($request->input('sort') === 'price_asc') $query->orderBy('price_kobo');
        elseif ($request->input('sort') === 'price_desc') $query->orderByDesc('price_kobo');
        else $query->latest();
        $products = $query->paginate(16)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        return view('storefront.products', compact('products', 'categories'));
    }

    public function product(string $slug)
    {
        $product = Product::published()->with(['shop.vendor.user', 'images', 'category', 'reviews.customer'])->where('slug', $slug)->firstOrFail();
        $related = Product::published()->where('category_id', $product->category_id)->where('id', '!=', $product->id)->with(['shop', 'images', 'category'])->limit(4)->get();
        return view('storefront.product', compact('product', 'related'));
    }

    public function shop(string $slug)
    {
        $shop = Shop::where('slug', $slug)->where('status', 'active')->with('vendor.user')->firstOrFail();
        $products = $shop->products()->published()->with(['images', 'shop', 'category'])->latest()->paginate(16);
        return view('storefront.shop', compact('shop', 'products'));
    }
}
