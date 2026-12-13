<aside class="dashboard-sidebar">
    <span class="eyebrow">Seller centre</span>
    <h3>{{ auth()->user()->vendorProfile?->business_name ?? auth()->user()->name }}</h3>
    <a class="side-link {{ ($active ?? '') === 'dashboard' ? 'active' : '' }}" href="{{ route('vendor.dashboard') }}">Overview</a>
    <a class="side-link {{ ($active ?? '') === 'shop' ? 'active' : '' }}" href="{{ route('vendor.shop.edit') }}">Shop profile</a>
    <a class="side-link {{ ($active ?? '') === 'products' ? 'active' : '' }}" href="{{ route('vendor.products.index') }}">Products</a>
    <a class="side-link {{ ($active ?? '') === 'orders' ? 'active' : '' }}" href="{{ route('vendor.orders.index') }}">Orders</a>
    <a class="side-link {{ ($active ?? '') === 'finance' ? 'active' : '' }}" href="{{ route('vendor.finance.index') }}">Earnings &amp; withdrawals</a>
    <a class="side-link" href="{{ route('storefront.home') }}">View marketplace</a>
</aside>
