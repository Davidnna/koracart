<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminDeliveryController;
use App\Http\Controllers\Admin\AdminCatalogController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminFinanceController;
use App\Http\Controllers\Admin\AdminVendorController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CustomerAddressController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\Delivery\DeliveryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductionHealthController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\Vendor\VendorController;
use App\Http\Controllers\Vendor\VendorFinanceController;
use App\Http\Controllers\Vendor\VendorOrderController;
use App\Http\Controllers\Vendor\VendorProductController;
use App\Http\Controllers\Vendor\VendorShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('storefront.home');
Route::get('/health/release', ProductionHealthController::class)->name('health.release');
Route::get('/shop', [StorefrontController::class, 'products'])->name('storefront.products');
Route::get('/products/{slug}', [StorefrontController::class, 'product'])->name('storefront.product');
Route::get('/stores/{slug}', [StorefrontController::class, 'shop'])->name('storefront.shop');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/account/addresses', [CustomerAddressController::class, 'index'])->name('addresses.index');
    Route::post('/account/addresses', [CustomerAddressController::class, 'store'])->name('addresses.store');
    Route::delete('/account/addresses/{address}', [CustomerAddressController::class, 'destroy'])->name('addresses.destroy');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/retry-payment', [PaymentController::class, 'retry'])->name('payments.retry');
});

Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/{product}', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/items/{item}', [CartController::class, 'remove'])->name('cart.remove');
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('/order-items/{item}/review', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('/become-a-vendor', [VendorController::class, 'applyForm'])->name('vendor.apply.form');
    Route::post('/become-a-vendor', [VendorController::class, 'apply'])->name('vendor.apply');
    Route::get('/vendor-application', [VendorController::class, 'application'])->name('vendor.application');
});

Route::prefix('vendor')->name('vendor.')->middleware(['auth', 'role:vendor'])->group(function () {
    Route::get('/dashboard', [VendorController::class, 'dashboard'])->name('dashboard');
    Route::get('/shop', [VendorShopController::class, 'edit'])->name('shop.edit');
    Route::put('/shop', [VendorShopController::class, 'update'])->name('shop.update');
    Route::get('/products', [VendorProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [VendorProductController::class, 'create'])->name('products.create');
    Route::post('/products', [VendorProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [VendorProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [VendorProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [VendorProductController::class, 'destroy'])->name('products.destroy');
    Route::get('/orders', [VendorOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{vendorOrder}', [VendorOrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{vendorOrder}/status', [VendorOrderController::class, 'updateStatus'])->name('orders.status');
    Route::get('/finance', [VendorFinanceController::class, 'index'])->name('finance.index');
    Route::post('/withdrawals', [VendorFinanceController::class, 'requestWithdrawal'])->name('withdrawals.store');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/orders', [AdminController::class, 'orders'])->name('orders.index');
    Route::get('/vendors', [AdminVendorController::class, 'index'])->name('vendors.index');
    Route::get('/catalog', [AdminCatalogController::class, 'index'])->name('catalog.index');
    Route::post('/categories', [AdminCatalogController::class, 'storeCategory'])->name('categories.store');
    Route::patch('/categories/{category}/toggle', [AdminCatalogController::class, 'toggleCategory'])->name('categories.toggle');
    Route::patch('/products/{product}/moderate', [AdminCatalogController::class, 'moderateProduct'])->name('products.moderate');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/toggle', [AdminUserController::class, 'toggle'])->name('users.toggle');
    Route::post('/vendors/{vendor}/approve', [AdminVendorController::class, 'approve'])->name('vendors.approve');
    Route::post('/vendors/{vendor}/reject', [AdminVendorController::class, 'reject'])->name('vendors.reject');
    Route::get('/deliveries', [AdminDeliveryController::class, 'index'])->name('deliveries.index');
    Route::post('/delivery-personnel', [AdminDeliveryController::class, 'storePersonnel'])->name('delivery-personnel.store');
    Route::post('/vendor-orders/{vendorOrder}/assign-delivery', [AdminDeliveryController::class, 'assign'])->name('deliveries.assign');
    Route::get('/finance', [AdminFinanceController::class, 'index'])->name('finance.index');
    Route::post('/commission-settings', [AdminFinanceController::class, 'updateCommissionRate'])->name('commission-settings.update');
    Route::post('/withdrawals/{withdrawal}/review', [AdminFinanceController::class, 'review'])->name('withdrawals.review');
});

Route::prefix('delivery')->name('delivery.')->middleware(['auth', 'role:delivery'])->group(function () {
    Route::get('/dashboard', [DeliveryController::class, 'dashboard'])->name('dashboard');
    Route::get('/shipments/{shipment}', [DeliveryController::class, 'show'])->name('shipments.show');
    Route::patch('/shipments/{shipment}/status', [DeliveryController::class, 'updateStatus'])->name('shipments.status');
});

Route::get('/payments/callback', [PaymentController::class, 'callback'])->name('payments.callback');
Route::post('/payments/paystack/webhook', [PaymentController::class, 'webhook'])->name('payments.webhook');
