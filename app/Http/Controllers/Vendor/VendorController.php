<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorOrder;
use App\Models\User;
use App\Models\VendorProfile;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function applyForm() { return view('vendor.apply'); }

    public function apply(Request $request, NotificationService $notifications)
    {
        $existing = $request->user()->vendorProfile;
        if ($existing?->status === 'approved') {
            return redirect()->route('vendor.dashboard')->with('error', 'Your seller account is already active.');
        }
        if ($existing?->status === 'pending') {
            return redirect()->route('vendor.application')->with('success', 'Your seller application is already awaiting review.');
        }

        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'business_phone' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $profile = VendorProfile::updateOrCreate(['user_id' => $request->user()->id], $data + ['status' => 'pending', 'submitted_at' => now(), 'reviewed_by' => null, 'reviewed_at' => null, 'rejection_reason' => null]);
        User::whereHas('roles', fn ($query) => $query->where('slug', 'admin'))->get()->each(fn ($admin) => $notifications->send($admin, 'vendor_application', 'New vendor application', $profile->business_name.' has submitted a vendor application for review.', ['vendor_profile_id' => $profile->id]));
        return redirect()->route('vendor.application')->with('success', 'Your vendor application has been submitted for review.');
    }

    public function application(Request $request)
    {
        $profile = $request->user()->vendorProfile;
        return view('vendor.application', compact('profile'));
    }

    public function dashboard(Request $request)
    {
        $vendor = $request->user()->vendorProfile;
        abort_unless($vendor && $vendor->status === 'approved', 403);
        $orders = VendorOrder::where('vendor_id', $vendor->id)->with('order')->latest()->limit(8)->get();
        $stats = [
            'products' => $vendor->shop?->products()->count() ?? 0,
            'orders' => VendorOrder::where('vendor_id', $vendor->id)->count(),
            'sales' => (int) VendorOrder::where('vendor_id', $vendor->id)->whereIn('status', ['paid', 'processing', 'ready_for_dispatch', 'dispatched', 'delivered'])->sum('subtotal_kobo'),
            'balance' => (int) $vendor->walletTransactions()->sum('amount_kobo'),
        ];
        return view('vendor.dashboard', compact('vendor', 'orders', 'stats'));
    }
}
