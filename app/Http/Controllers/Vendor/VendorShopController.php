<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\ImageKitMediaService;
use Throwable;

class VendorShopController extends Controller
{
    public function edit()
    {
        $shop = auth()->user()->vendorProfile->shop;
        return view('vendor.shop.edit', compact('shop'));
    }

    public function update(Request $request, AuditService $audit, ImageKitMediaService $media)
    {
        $shop = $request->user()->vendorProfile->shop;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'banner' => ['nullable', 'image', 'max:4096'],
        ]);

        $uploads = [];
        try {
            foreach (['logo', 'banner'] as $field) {
                if ($request->hasFile($field)) {
                    $uploads[$field] = $media->upload($request->file($field), 'shops');
                }
            }
        } catch (Throwable $exception) {
            foreach ($uploads as $upload) $media->delete($upload['file_id']);
            throw $exception;
        }

        $oldFileIds = [];
        try {
            DB::transaction(function () use ($shop, $data, $uploads, &$oldFileIds) {
                $shop->name = $data['name'];
                $shop->description = $data['description'] ?? null;
                if ($shop->isDirty('name')) {
                    $shop->slug = Str::slug($data['name']).'-'.Str::lower(Str::random(5));
                }
                foreach ($uploads as $field => $upload) {
                    $pathColumn = $field.'_path';
                    $idColumn = $field.'_file_id';
                    if ($shop->{$idColumn}) $oldFileIds[] = $shop->{$idColumn};
                    $shop->{$pathColumn} = $upload['url'];
                    $shop->{$idColumn} = $upload['file_id'];
                }
                $shop->save();
            });
        } catch (Throwable $exception) {
            foreach ($uploads as $upload) $media->delete($upload['file_id']);
            throw $exception;
        }

        foreach ($oldFileIds as $oldFileId) $media->delete($oldFileId);
        $audit->record('shop.updated', $shop);
        return back()->with('success', 'Your shop profile has been updated.');
    }
}
