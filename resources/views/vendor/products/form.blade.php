@extends('layouts.app')

@section('title', $product->exists ? 'Edit product' : 'Add product')

@section('content')
<section class="dashboard-shell">
    <div class="container dashboard-layout">
        @include('vendor.partials.sidebar', ['active' => 'products'])

        <div class="dashboard-content narrow-content">
            <div class="dashboard-title">
                <div><span class="eyebrow">Catalogue management</span><h1>{{ $product->exists ? 'Edit product' : 'Add a product' }}</h1><p class="muted">Provide clear and accurate product information for customers.</p></div>
                <a class="button button-outline" href="{{ route('vendor.products.index') }}">Back to products</a>
            </div>

            @php
                $formAction = $product->exists ? route('vendor.products.update', $product) : route('vendor.products.store');
                $displayPrice = old('price_naira', $product->exists ? number_format($product->price_kobo / 100, 2, '.', '') : '');
            @endphp

            <div class="form-panel">
                <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data">
                    @csrf
                    @if($product->exists) @method('PUT') @endif

                    <label>Product name
                        <input type="text" name="name" value="{{ old('name', $product->name) }}" maxlength="180" required>
                    </label>

                    <div class="form-grid">
                        <label>Category
                            <select name="category_id">
                                <option value="">Choose a category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>SKU <span class="muted">(optional)</span>
                            <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" maxlength="80">
                        </label>
                    </div>

                    <div class="form-grid">
                        <label>Price (₦)
                            <input type="number" name="price_naira" value="{{ $displayPrice }}" min="1" max="100000000" step="0.01" required>
                        </label>
                        <label>Available stock
                            <input type="number" name="stock_quantity" value="{{ old('stock_quantity', $product->exists ? $product->stock_quantity : 0) }}" min="0" max="1000000" step="1" required>
                        </label>
                    </div>

                    <label>Product description
                        <textarea name="description" rows="5" maxlength="5000">{{ old('description', $product->description) }}</textarea>
                    </label>

                    <label>Product image <span class="muted">(optional)</span>
                        <input type="file" name="image" accept="image/*">
                        <small class="field-help">Maximum file size: 4 MB. Images are stored through the configured ImageKit service.</small>
                    </label>

                    @if($product->exists && $product->images->first())
                        <div><span class="field-help">Current image</span><img src="{{ $product->images->first()->image_path }}" alt="{{ $product->name }}" style="width:150px;height:130px;object-fit:cover;border-radius:10px;margin-top:8px"></div>
                    @endif

                    <button class="button button-primary" type="submit">{{ $product->exists ? 'Save product changes' : 'Create product' }}</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
