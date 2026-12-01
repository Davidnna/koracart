<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Shop smarter') | KoraCart</title>
    <meta name="description" content="Discover products from trusted independent sellers on KoraCart. Everything you need. One marketplace.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/koracart.css') }}">
    @stack('styles')
</head>
<body>
    <div class="announcement-bar">Discover more. Shop smarter. Sell further. <span>Free delivery offers from selected sellers</span></div>
    <header class="site-header">
        <div class="container header-main">
            <a href="{{ route('storefront.home') }}" class="brand-lockup" aria-label="KoraCart home">
                <svg class="brand-mark" viewBox="0 0 64 56" role="img" aria-label="KoraCart basket logo">
                    <path d="M7 17h8l6 25h28l7-20H18" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M28 18 35 5h13l8 13" fill="none" stroke="#F4A340" stroke-width="4" stroke-linecap="round"/>
                    <path d="M28 18h28l-5 17H32z" fill="#F4A340"/>
                    <circle cx="26" cy="49" r="4" fill="currentColor"/><circle cx="47" cy="49" r="4" fill="currentColor"/>
                </svg>
                <span class="brand-word">Kora<span>Cart</span></span>
            </a>
            <form class="header-search" action="{{ route('storefront.products') }}" method="GET">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products, brands or stores..." aria-label="Search products">
                <button type="submit" aria-label="Search">⌕</button>
            </form>
            <div class="header-actions">
                @auth
                    <a href="{{ route('notifications.index') }}" class="header-link">Notifications <span class="notification-dot"></span> <small>({{ auth()->user()->customNotifications()->whereNull('read_at')->count() }})</small></a>
                    @if(auth()->user()->hasRole('admin'))
                        <a href="{{ route('admin.dashboard') }}" class="header-link">Admin</a>
                    @elseif(auth()->user()->hasRole('delivery'))
                        <a href="{{ route('delivery.dashboard') }}" class="header-link">Deliveries</a>
                    @elseif(auth()->user()->hasRole('vendor'))
                        <a href="{{ route('vendor.dashboard') }}" class="header-link">Seller Centre</a>
                    @else
                        <a href="{{ route('orders.index') }}" class="header-link">My orders</a><a href="{{ route('addresses.index') }}" class="header-link">Addresses</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST">@csrf<button class="text-button" type="submit">Sign out</button></form>
                @else
                    <a href="{{ route('login') }}" class="header-link">Sign in</a>
                    <a href="{{ route('register') }}" class="button button-small button-primary">Create account</a>
                @endauth
                @auth
                    @if(auth()->user()->hasRole('customer'))
                        <a href="{{ route('cart.index') }}" class="cart-link" aria-label="Shopping cart">♧ <span>Cart</span></a>
                    @endif
                @endauth
            </div>
        </div>
        <nav class="main-nav">
            <div class="container nav-inner">
                <a href="{{ route('storefront.products') }}" class="nav-category">☰ <span>All categories</span></a>
                <a href="{{ route('storefront.home') }}" class="{{ request()->routeIs('storefront.home') ? 'active' : '' }}">Home</a>
                <a href="{{ route('storefront.products') }}" class="{{ request()->routeIs('storefront.products') ? 'active' : '' }}">Shop</a>
                <a href="{{ route('storefront.products') }}?sort=price_asc">Best value</a>
                <a href="{{ route('orders.index') }}" class="nav-auth-link">Track order</a>
                @auth
                    @if(auth()->user()->hasRole('customer') && !auth()->user()->hasRole('vendor'))
                        <a href="{{ route('vendor.apply.form') }}">Become a seller</a>
                    @endif
                @else
                    <a href="{{ route('login') }}">Become a seller</a>
                @endauth
                <span class="nav-spacer"></span>
                <span class="nav-promise">A better way to shop</span>
            </div>
        </nav>
    </header>

    <main>
        <div class="container flash-wrap">
            @include('partials.flash')
        </div>
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div>
                <a href="{{ route('storefront.home') }}" class="brand-lockup footer-brand">
                    <svg class="brand-mark" viewBox="0 0 64 56" aria-hidden="true"><path d="M7 17h8l6 25h28l7-20H18" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/><path d="M28 18 35 5h13l8 13" fill="none" stroke="#F4A340" stroke-width="4" stroke-linecap="round"/><path d="M28 18h28l-5 17H32z" fill="#F4A340"/><circle cx="26" cy="49" r="4" fill="currentColor"/><circle cx="47" cy="49" r="4" fill="currentColor"/></svg>
                    <span class="brand-word">Kora<span>Cart</span></span>
                </a>
                <p>Everything you need. One marketplace.</p>
            </div>
            <div><h4>Shop</h4><a href="{{ route('storefront.products') }}">All products</a><a href="{{ route('storefront.products') }}?sort=price_asc">Best value</a></div>
            <div><h4>Sell on KoraCart</h4><a href="{{ route('vendor.apply.form') }}">Become a seller</a><a href="{{ route('login') }}">Seller sign in</a></div>
            <div><h4>Help</h4><a href="{{ route('orders.index') }}">Track an order</a><a href="{{ route('notifications.index') }}">Order updates</a></div>
        </div>
        <div class="container footer-bottom"><span>© {{ date('Y') }} KoraCart. All rights reserved.</span><span>Many sellers. One marketplace.</span></div>
    </footer>
    <script src="{{ asset('assets/koracart.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
