<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\User;
use App\Models\VendorOrder;
use App\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminDeliveryController extends Controller
{
    public function index()
    {
        $personnel = User::whereHas('roles', fn ($q) => $q->where('slug', 'delivery'))->withCount('deliveryAssignments')->orderBy('name')->get();
        $readyOrders = VendorOrder::with(['order.customer', 'vendor.user', 'shop'])->where('status', 'ready_for_dispatch')->latest()->get();
        $shipments = Shipment::with(['vendorOrder.order', 'activeAssignment.deliveryPerson'])->latest()->limit(30)->get();
        return view('admin.deliveries.index', compact('personnel', 'readyOrders', 'shipments'));
    }

    public function storePersonnel(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $user = User::create($data);
        $user->assignRole('delivery');
        return back()->with('success', 'Delivery personnel account created.');
    }

    public function assign(Request $request, VendorOrder $vendorOrder, ShipmentService $shipments)
    {
        $data = $request->validate(['delivery_person_id' => ['required', 'exists:users,id']]);
        $person = User::whereKey($data['delivery_person_id'])
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', 'delivery'))
            ->firstOrFail();
        $shipments->assign($vendorOrder, $person, $request->user());
        return back()->with('success', 'Delivery personnel assigned successfully.');
    }
}
