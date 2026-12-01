<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VendorShopController extends Controller
{
    public function edit()
    {
        $shop = auth()->user()->vendorProfile->shop;
        return view('vendor.shop.edit', compact('shop'));
    }

    public function update(Request $request, AuditService $audit)
    {
        $shop = $request->user()->vendorProfile->shop;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'banner' => ['nullable', 'image', 'max:4096'],
        ]);
        $shop->name = $data['name'];
        $shop->description = $data['description'] ?? null;
        if ($shop->isDirty('name')) {
            $shop->slug = Str::slug($data['name']).'-'.Str::lower(Str::random(5));
        }
        foreach (['logo', 'banner'] as $field) {
            if ($request->hasFile($field)) {
                $column = $field.'_path';
                if ($shop->{$column}) Storage::disk('public')->delete($shop->{$column});
                $shop->{$column} = $request->file($field)->store('shops', 'public');
            }
        }
        $shop->save();
        $audit->record('shop.updated', $shop);
        return back()->with('success', 'Your shop profile has been updated.');
    }
}
