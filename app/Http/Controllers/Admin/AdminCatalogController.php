<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCatalogController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('products')->orderBy('sort_order')->orderBy('name')->get();
        $products = Product::with('shop.vendor.user', 'category')->latest()->paginate(20);
        return view('admin.catalog.index', compact('categories', 'products'));
    }

    public function storeCategory(Request $request, AuditService $audit)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:500']]);
        $slug = Str::slug($data['name']);
        if (Category::where('slug', $slug)->exists()) $slug .= '-'.Str::lower(Str::random(4));
        $category = Category::create(['name' => $data['name'], 'slug' => $slug, 'description' => $data['description'] ?? null, 'is_active' => true]);
        $audit->record('category.created', $category);
        return back()->with('success', 'Product category created.');
    }

    public function toggleCategory(Category $category, AuditService $audit)
    {
        $category->update(['is_active' => !$category->is_active]);
        $audit->record('category.toggled', $category, ['is_active' => $category->is_active]);
        return back()->with('success', 'Category visibility updated.');
    }

    public function moderateProduct(Request $request, Product $product, AuditService $audit)
    {
        $data = $request->validate(['status' => ['required', 'in:active,paused,archived']]);
        $product->update(['status' => $data['status']]);
        $audit->record('product.moderated', $product, $data);
        return back()->with('success', 'Product listing updated.');
    }
}
