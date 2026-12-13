<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\VendorWalletTransaction;
use App\Models\WithdrawalRequest;
use App\Models\Setting;
use App\Models\Payment;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminFinanceController extends Controller
{
    public function index()
    {
        $withdrawals = WithdrawalRequest::with('vendor.user')->latest()->paginate(20);
        $commissions = Commission::with('vendorOrder.order', 'vendor')->latest()->limit(30)->get();
        $totals = ['commission' => (int) Commission::sum('commission_amount_kobo'), 'withdrawals' => (int) WithdrawalRequest::where('status', 'paid')->sum('amount_kobo')];
        $commissionRate = (float) Setting::valueFor('platform_commission_rate', config('services.marketplace.commission_rate', 5));
        $payments = Payment::with('order.customer')->latest()->limit(30)->get();
        return view('admin.finance.index', compact('withdrawals', 'commissions', 'totals', 'commissionRate', 'payments'));
    }


    public function updateCommissionRate(Request $request, AuditService $audit)
    {
        $data = $request->validate(['commission_rate' => ['required', 'numeric', 'min:0', 'max:30']]);
        Setting::updateOrCreate(['key' => 'platform_commission_rate'], ['value' => number_format((float) $data['commission_rate'], 2, '.', '')]);
        $audit->record('platform.commission_rate_updated', null, ['commission_rate' => $data['commission_rate']]);
        return back()->with('success', 'The commission rate for new orders has been updated. Existing orders retain their original rate.');
    }

    public function review(Request $request, WithdrawalRequest $withdrawal, NotificationService $notifications, AuditService $audit)
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject,paid'], 'admin_note' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($withdrawal, $data, $notifications, $audit) {
            $locked = WithdrawalRequest::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'paid' || $locked->status === 'rejected') {
                throw ValidationException::withMessages(['decision' => 'This withdrawal has already been closed.']);
            }
            $status = match ($data['decision']) { 'approve' => 'approved', 'reject' => 'rejected', 'paid' => 'paid' };
            if ($status === 'paid') {
                if ($locked->status !== 'approved') throw ValidationException::withMessages(['decision' => 'Approve the withdrawal before recording payment.']);
                VendorWalletTransaction::firstOrCreate(['reference' => 'WD-'.$locked->id], [
                    'vendor_id' => $locked->vendor_id,
                    'withdrawal_request_id' => $locked->id,
                    'type' => 'debit',
                    'amount_kobo' => -$locked->amount_kobo,
                    'description' => 'Withdrawal paid to vendor bank account.',
                ]);
                $locked->update(['status' => 'paid', 'paid_at' => now(), 'reviewed_by' => auth()->id(), 'admin_note' => $data['admin_note'] ?? $locked->admin_note]);
            } else {
                $locked->update(['status' => $status, 'reviewed_by' => auth()->id(), 'admin_note' => $data['admin_note'] ?? null]);
            }
            $notifications->send($locked->vendor->user, 'withdrawal_update', 'Withdrawal request updated', 'Your withdrawal request is now '.$status.'.', ['withdrawal_request_id' => $locked->id]);
            $audit->record('withdrawal.'.$status, $locked);
        }, 3);
        return back()->with('success', 'Withdrawal request updated.');
    }
}
