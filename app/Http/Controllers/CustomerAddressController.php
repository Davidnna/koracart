<?php

namespace App\Http\Controllers;

use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerAddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = Address::where('user_id', $request->user()->id)->latest()->get();
        return view('account.addresses', compact('addresses'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        DB::transaction(function () use ($request, $data) {
            if ($request->boolean('is_default')) Address::where('user_id', $request->user()->id)->update(['is_default' => false]);
            Address::create($data + ['user_id' => $request->user()->id, 'country' => 'Nigeria', 'is_default' => $request->boolean('is_default')]);
        });
        return back()->with('success', 'Delivery address saved.');
    }

    public function destroy(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        $address->delete();
        return back()->with('success', 'Address removed.');
    }
}
