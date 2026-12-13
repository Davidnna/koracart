<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VendorProfile;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminVendorController extends Controller
{
    public function index(Request $request)
    {
        $query = VendorProfile::with('user', 'shop')->latest();
        if ($request->filled('status')) $query->where('status', $request->string('status'));
        $vendors = $query->paginate(20)->withQueryString();
        return view('admin.vendors.index', compact('vendors'));
    }

    public function approve(VendorProfile $vendor, NotificationService $notifications, AuditService $audit)
    {
        DB::transaction(function () use ($vendor, $notifications, $audit): void {
            $lockedVendor = VendorProfile::with('user')
                ->whereKey($vendor->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedVendor->status === 'pending', 422, 'This application is no longer pending.');

            $lockedVendor->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);
            $lockedVendor->user->assignRole('vendor');
            $lockedVendor->shop()->firstOrCreate([], [
                'name' => $lockedVendor->business_name,
                'slug' => Str::slug($lockedVendor->business_name).'-'.Str::lower(Str::random(5)),
                'status' => 'active',
            ]);

            $notifications->send(
                $lockedVendor->user,
                'vendor_approved',
                'Vendor application approved',
                'Your KoraCart seller account has been approved. You can now manage your shop.',
                ['vendor_profile_id' => $lockedVendor->id]
            );
            $audit->record('vendor.approved', $lockedVendor);
        }, 3);

        return back()->with('success', 'Vendor application approved.');
    }

    public function reject(Request $request, VendorProfile $vendor, NotificationService $notifications, AuditService $audit)
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($vendor, $data, $notifications, $audit): void {
            $lockedVendor = VendorProfile::with('user')
                ->whereKey($vendor->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedVendor->status === 'pending', 422, 'Only pending applications can be rejected.');

            $lockedVendor->update([
                'status' => 'rejected',
                'rejection_reason' => $data['rejection_reason'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $notifications->send(
                $lockedVendor->user,
                'vendor_rejected',
                'Vendor application update',
                'Your application was not approved. Reason: '.$data['rejection_reason'],
                ['vendor_profile_id' => $lockedVendor->id]
            );
            $audit->record('vendor.rejected', $lockedVendor, ['rejection_reason' => $data['rejection_reason']]);
        }, 3);

        return back()->with('success', 'Vendor application rejected.');
    }
}
