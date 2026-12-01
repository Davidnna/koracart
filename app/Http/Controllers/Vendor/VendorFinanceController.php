<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\WithdrawalRequest;
use App\Models\VendorProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VendorFinanceController extends Controller
{
    public function index()
    {
        $vendor = auth()->user()->vendorProfile;
        $transactions = $vendor->walletTransactions()->latest()->paginate(15);
        $balance = (int) $vendor->walletTransactions()->sum('amount_kobo');
        $reserved = (int) $vendor->withdrawalRequests()->whereIn('status', ['pending', 'approved'])->sum('amount_kobo');
        $available = max(0, $balance - $reserved);
        $withdrawals = $vendor->withdrawalRequests()->latest()->limit(10)->get();
        return view('vendor.finance.index', compact('transactions', 'balance', 'available', 'withdrawals'));
    }

    public function requestWithdrawal(Request $request)
    {
        $data = $request->validate([
            'amount_naira' => ['required', 'numeric', 'min:1000', 'max:100000000'],
            'bank_name' => ['required', 'string', 'max:120'],
            'account_name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'digits_between:10,20'],
        ]);
        $vendor = auth()->user()->vendorProfile;
        $amount = (int) round((float) $data['amount_naira'] * 100);

        DB::transaction(function () use ($vendor, $data, $amount) {
            VendorProfile::whereKey($vendor->id)->lockForUpdate()->firstOrFail();
            $balance = (int) $vendor->walletTransactions()->lockForUpdate()->sum('amount_kobo');
            $reserved = (int) $vendor->withdrawalRequests()->whereIn('status', ['pending', 'approved'])->sum('amount_kobo');
            if ($amount > $balance - $reserved) {
                throw ValidationException::withMessages(['amount_naira' => 'The requested withdrawal exceeds your available balance.']);
            }
            WithdrawalRequest::create([
                'vendor_id' => $vendor->id,
                'amount_kobo' => $amount,
                'bank_name' => $data['bank_name'],
                'account_name' => $data['account_name'],
                'account_number' => $data['account_number'],
                'status' => 'pending',
            ]);
        }, 3);

        return back()->with('success', 'Your withdrawal request has been submitted for review.');
    }
}
