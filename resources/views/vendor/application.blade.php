@extends('layouts.app')

@section('title', 'Vendor application status')

@section('content')
<section class="dashboard-shell">
    <div class="container dashboard-layout">
        <aside class="dashboard-sidebar">
            <span class="eyebrow">Seller programme</span>
            <h3>Sell on KoraCart</h3>
            <a class="side-link" href="{{ route('vendor.apply.form') }}">Vendor application</a>
            <a class="side-link active" href="{{ route('vendor.application') }}">Application status</a>
            <a class="side-link" href="{{ route('storefront.home') }}">Back to marketplace</a>
        </aside>

        <div class="dashboard-content narrow-content">
            <div class="dashboard-title">
                <div>
                    <span class="eyebrow">Application review</span>
                    <h1>Your seller application</h1>
                    <p class="muted">Review the current status of your KoraCart seller application.</p>
                </div>
            </div>

            @if(!$profile)
                <div class="empty-state">
                    <h3>No application submitted</h3>
                    <p>You have not submitted a vendor application yet.</p>
                    <a class="button button-primary" href="{{ route('vendor.apply.form') }}">Apply to become a seller</a>
                </div>
            @else
                <div class="form-panel">
                    <div class="seller-order-head">
                        <div>
                            <span class="eyebrow">Business details</span>
                            <h2>{{ $profile->business_name }}</h2>
                        </div>
                        <span class="status-pill status-{{ $profile->status }}">{{ str_replace('_', ' ', ucfirst($profile->status)) }}</span>
                    </div>
                    @if($profile->business_phone)
                        <p><strong>Business phone:</strong> {{ $profile->business_phone }}</p>
                    @endif
                    @if($profile->description)
                        <p>{{ $profile->description }}</p>
                    @endif
                    <div class="list-row">
                        <div><strong>Submitted</strong><small>{{ $profile->submitted_at?->format('d M Y, g:i a') ?? 'Not recorded' }}</small></div>
                        @if($profile->reviewed_at)
                            <div><strong>Last reviewed</strong><small>{{ $profile->reviewed_at->format('d M Y, g:i a') }}</small></div>
                        @endif
                    </div>

                    @if($profile->status === 'pending')
                        <p>Your application has been received and is awaiting review. We will update your KoraCart notifications when a decision is made.</p>
                    @elseif($profile->status === 'approved')
                        <p>Your seller application has been approved. You can now manage your shop, products, orders and earnings.</p>
                        <a class="button button-primary" href="{{ route('vendor.dashboard') }}">Open Seller Centre</a>
                    @elseif($profile->status === 'rejected')
                        <div class="alert alert-error">
                            <strong>Reason for the decision</strong>
                            <p style="margin:6px 0 0">{{ $profile->rejection_reason ?: 'No additional reason was provided.' }}</p>
                        </div>
                        <a class="button button-primary" href="{{ route('vendor.apply.form') }}">Update and resubmit application</a>
                    @else
                        <p>Your seller account is currently marked as {{ $profile->status }}. Contact KoraCart support if you need clarification.</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
