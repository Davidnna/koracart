<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\VendorProfile;
use App\Models\VendorOrder;
use App\Models\Commission;

class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'customers' => User::whereHas('roles', fn ($q) => $q->where('slug', 'customer'))->count(),
            'vendors' => VendorProfile::where('status', 'approved')->count(),
            'pending_vendors' => VendorProfile::where('status', 'pending')->count(),
            'products' => Product::count(),
            'orders' => Order::count(),
            'gross_sales' => (int) Order::where('payment_status', 'paid')->sum('total_kobo'),
            'commissions' => (int) Commission::sum('commission_amount_kobo'),
        ];
        $recentOrders = Order::with('customer')->latest()->limit(8)->get();
        $pendingVendors = VendorProfile::with('user')->where('status', 'pending')->latest()->limit(6)->get();
        return view('admin.dashboard', compact('stats', 'recentOrders', 'pendingVendors'));
    }

    public function orders()
    {
        $orders = Order::with(['customer', 'vendorOrders.vendor'])->latest()->paginate(20);
        return view('admin.orders.index', compact('orders'));
    }
}
