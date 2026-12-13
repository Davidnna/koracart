@extends('layouts.app')

@section('title', 'Become a KoraCart seller')

@section('content')
<section class="dashboard-shell">
    <div class="container dashboard-layout">
        <aside class="dashboard-sidebar">
            <span class="eyebrow">Seller programme</span>
            <h3>Sell on KoraCart</h3>
            <a class="side-link active" href="{{ route('vendor.apply.form') }}">Vendor application</a>
            <a class="side-link" href="{{ route('vendor.application') }}">Application status</a>
            <a class="side-link" href="{{ route('storefront.home') }}">Back to marketplace</a>
        </aside>

        <div class="dashboard-content narrow-content">
            <div class="dashboard-title">
                <div>
                    <span class="eyebrow">Join our marketplace</span>
                    <h1>Start selling on KoraCart</h1>
                    <p class="muted">Tell us about your business. Our team will review your application before your seller account is activated.</p>
                </div>
            </div>

            @if(auth()->user()->vendorProfile?->status === 'pending')
                <div class="form-panel">
                    <span class="status-pill status-pending">Application pending</span>
                    <h2 style="margin-top:14px">Your application is already under review</h2>
                    <p>We have received your seller application. You can check its progress on the application status page.</p>
                    <a class="button button-primary" href="{{ route('vendor.application') }}">View application status</a>
                </div>
            @else
                @if(auth()->user()->vendorProfile?->status === 'rejected')
                    <div class="alert alert-error">
                        <strong>Your previous application was not approved.</strong>
                        @if(auth()->user()->vendorProfile->rejection_reason)
                            <p style="margin:6px 0 0">{{ auth()->user()->vendorProfile->rejection_reason }}</p>
                        @endif
                        <p style="margin:6px 0 0">You may update your business information and submit a new application.</p>
                    </div>
                @endif

                <div class="form-panel">
                    <h2>Business information</h2>
                    <p>Provide accurate details so the KoraCart team can review your application.</p>
                    <form method="POST" action="{{ route('vendor.apply') }}">
                        @csrf
                        <label>Business or trading name
                            <input type="text" name="business_name" value="{{ old('business_name', auth()->user()->vendorProfile?->business_name) }}" maxlength="150" required autocomplete="organization">
                        </label>
                        <label>Business phone number <span class="muted">(optional)</span>
                            <input type="tel" name="business_phone" value="{{ old('business_phone', auth()->user()->vendorProfile?->business_phone) }}" maxlength="30" autocomplete="tel">
                        </label>
                        <label>Tell us about your business <span class="muted">(optional)</span>
                            <textarea name="description" rows="5" maxlength="2000" placeholder="Describe the products you intend to sell and your business.">{{ old('description', auth()->user()->vendorProfile?->description) }}</textarea>
                        </label>
                        <p class="field-help">By submitting, you confirm that the information supplied is accurate and that you will comply with KoraCart's marketplace policies.</p>
                        <button type="submit" class="button button-primary">Submit vendor application</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
