<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\InventoryReservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\ImageKitMediaService;
use Throwable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VendorProductController extends Controller
{
    private function shop() { return auth()->user()->vendorProfile->shop; }

    public function index()
    {
        $products = $this->shop()->products()->with('category')->latest()->paginate(15);
        return view('vendor.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        return view('vendor.products.form', ['product' => new Product(), 'categories' => $categories]);
    }

    public function store(Request $request, ImageKitMediaService $media)
    {
        $data = $this->validateProduct($request);
        $data['shop_id'] = $this->shop()->id;
        $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(5));
        $data['price_kobo'] = (int) round(((float) $data['price_naira']) * 100);
        unset($data['price_naira']);
        $data['status'] = 'active';

        $uploadedImage = $request->hasFile('image') ? $media->upload($request->file('image'), 'products') : null;

        try {
            DB::transaction(function () use ($data, $uploadedImage) {
                $product = Product::create($data);
                if ($uploadedImage) {
                    $product->images()->create([
                        'image_path' => $uploadedImage['url'],
                        'imagekit_file_id' => $uploadedImage['file_id'],
                        'alt_text' => $product->name,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if ($uploadedImage) $media->delete($uploadedImage['file_id']);
            throw $exception;
        }

        return redirect()->route('vendor.products.index')->with('success', 'Product added to your shop.');
    }

    public function edit(Product $product)
    {
        abort_unless($product->shop_id === $this->shop()->id, 403);
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        return view('vendor.products.form', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product, ImageKitMediaService $media)
    {
        abort_unless($product->shop_id === $this->shop()->id, 403);
        $data = $this->validateProduct($request, $product->id);
        $data['price_kobo'] = (int) round(((float) $data['price_naira']) * 100);
        unset($data['price_naira']);

        $uploadedImage = $request->hasFile('image') ? $media->upload($request->file('image'), 'products') : null;
        $oldImageFileId = null;

        try {
            DB::transaction(function () use ($product, $data, $uploadedImage, &$oldImageFileId) {
                // Checkout locks this same product row before reserving stock.
                // Locking here makes the reservation check and stock update atomic.
                $lockedProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                abort_unless($lockedProduct->shop_id === $this->shop()->id, 403);

                $reserved = (int) InventoryReservation::where('product_id', $lockedProduct->id)
                    ->where('status', 'reserved')
                    ->where('expires_at', '>', now())
                    ->sum('quantity');

                if ((int) $data['stock_quantity'] < $reserved) {
                    throw ValidationException::withMessages([
                        'stock_quantity' => 'Stock cannot be reduced below the quantity currently reserved for unpaid orders.',
                    ]);
                }

                $lockedProduct->update($data);

                if ($uploadedImage) {
                    $oldImageFileId = $lockedProduct->images()->value('imagekit_file_id');
                    $lockedProduct->images()->delete();
                    $lockedProduct->images()->create([
                        'image_path' => $uploadedImage['url'],
                        'imagekit_file_id' => $uploadedImage['file_id'],
                        'alt_text' => $lockedProduct->name,
                    ]);
                }
            }, 3);
        } catch (Throwable $exception) {
            if ($uploadedImage) $media->delete($uploadedImage['file_id']);
            throw $exception;
        }

        if ($oldImageFileId) $media->delete($oldImageFileId);
        return redirect()->route('vendor.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        abort_unless($product->shop_id === $this->shop()->id, 403);
        $product->update(['status' => 'archived']);
        return back()->with('success', 'Product archived. Historical order records have been preserved.');
    }

    private function validateProduct(Request $request, ?int $ignore = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('is_active', true)],
            'sku' => ['nullable', 'string', 'max:80', 'unique:products,sku'.($ignore ? ','.$ignore : '')],
            'description' => ['nullable', 'string', 'max:5000'],
            'price_naira' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);
    }
}
