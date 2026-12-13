@extends('layouts.app')

@section('title', 'Shop profile')

@section('content')
<section class="dashboard-shell">
    <div class="container dashboard-layout">
        @include('vendor.partials.sidebar', ['active' => 'shop'])

        <div class="dashboard-content narrow-content">
            <div class="dashboard-title">
                <div><span class="eyebrow">Your storefront</span><h1>Shop profile</h1><p class="muted">Manage the name, description and visual identity customers see on KoraCart.</p></div>
                <a class="button button-outline" href="{{ route('storefront.shop', $shop->slug) }}" target="_blank" rel="noopener">View public shop</a>
            </div>

            <div class="form-panel">
                <form method="POST" action="{{ route('vendor.shop.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    @if($shop->banner_path)
                        <div><span class="field-help">Current banner</span><img src="{{ $shop->banner_path }}" alt="{{ $shop->name }} banner" style="width:100%;max-height:190px;object-fit:cover;border-radius:10px;margin-top:8px"></div>
                    @endif
                    <label>Shop name
                        <input type="text" name="name" value="{{ old('name', $shop->name) }}" maxlength="120" required>
                    </label>
                    <label>Shop description
                        <textarea name="description" rows="5" maxlength="2000">{{ old('description', $shop->description) }}</textarea>
                    </label>
                    <div class="form-grid">
                        <label>Shop logo <span class="muted">(optional)</span>
                            <input type="file" name="logo" accept="image/*">
                            <small class="field-help">Maximum file size: 2 MB.</small>
                            @if($shop->logo_path)<img src="{{ $shop->logo_path }}" alt="{{ $shop->name }} logo" style="width:88px;height:88px;object-fit:cover;border-radius:12px;margin-top:9px">@endif
                        </label>
                        <label>Shop banner <span class="muted">(optional)</span>
                            <input type="file" name="banner" accept="image/*">
                            <small class="field-help">Maximum file size: 4 MB.</small>
                        </label>
                    </div>
                    <button class="button button-primary" type="submit">Save shop profile</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
