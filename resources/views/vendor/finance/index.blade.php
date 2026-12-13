@extends('layouts.app')

@section('title', 'Seller earnings')

@section('content')
<section class="dashboard-shell">
    <div class="container dashboard-layout">
        @include('vendor.partials.sidebar', ['active' => 'finance'])

        <div class="dashboard-content">
            <div class="dashboard-title">
                <div><span class="eyebrow">Seller finances</span><h1>Earnings &amp; withdrawals</h1><p class="muted">Review your wallet ledger and submit a withdrawal request.</p></div>
            </div>

            <div class="stats-grid">
                <article class="stat-card"><span>Ledger balance</span><strong>₦{{ number_format($balance / 100, 2) }}</strong><small>Total wallet transactions</small></article>
                <article class="stat-card"><span>Available balance</span><strong>₦{{ number_format($available / 100, 2) }}</strong><small>After pending and approved withdrawals</small></article>
            </div>

            <div class="two-panel-grid">
                <div class="form-panel">
                    <h2>Request a withdrawal</h2>
                    <p>Minimum withdrawal request: ₦1,000. Requests are reviewed by the KoraCart administration team.</p>
                    <form method="POST" action="{{ route('vendor.withdrawals.store') }}">
                        @csrf
                        <label>Amount (₦)
                            <input type="number" name="amount_naira" min="1000" max="100000000" step="0.01" value="{{ old('amount_naira') }}" required>
                        </label>
                        <label>Bank name
                            <input type="text" name="bank_name" maxlength="120" value="{{ old('bank_name') }}" required>
                        </label>
                        <label>Account name
                            <input type="text" name="account_name" maxlength="120" value="{{ old('account_name') }}" required>
                        </label>
                        <label>Account number
                            <input type="text" name="account_number" inputmode="numeric" pattern="[0-9]{10,20}" minlength="10" maxlength="20" value="{{ old('account_number') }}" required>
                        </label>
                        <button class="button button-primary" type="submit">Submit withdrawal request</button>
                    </form>
                </div>

                <div class="form-panel">
                    <h2>Recent withdrawal requests</h2>
                    @forelse($withdrawals as $withdrawal)
                        <div class="list-row">
                            <div>
                                <strong>₦{{ number_format($withdrawal->amount_kobo / 100, 2) }}</strong>
                                <small>{{ $withdrawal->bank_name }} · {{ $withdrawal->account_name }}</small>
                                <small>Account ending {{ substr($withdrawal->account_number, -4) }} · {{ $withdrawal->created_at?->format('d M Y') }}</small>
                            </div>
                            <span class="status-pill status-{{ $withdrawal->status }}">{{ ucfirst($withdrawal->status) }}</span>
                        </div>
                    @empty
                        <p class="muted">You have not submitted a withdrawal request.</p>
                    @endforelse
                </div>
            </div>

            <div class="section-heading compact-heading"><h2>Wallet transactions</h2></div>
            <div class="table-card">
                <table class="data-table">
                    <thead><tr><th>Date</th><th>Reference</th><th>Description</th><th>Type</th><th>Amount</th></tr></thead>
                    <tbody>
                    @forelse($transactions as $transaction)
                        <tr>
                            <td>{{ $transaction->created_at?->format('d M Y') }}</td>
                            <td><strong>{{ $transaction->reference }}</strong></td>
                            <td>{{ $transaction->description ?: 'Wallet transaction' }}</td>
                            <td>{{ ucfirst($transaction->type) }}</td>
                            <td class="{{ $transaction->amount_kobo >= 0 ? 'positive' : 'negative' }}">{{ $transaction->amount_kobo >= 0 ? '+' : '−' }}₦{{ number_format(abs($transaction->amount_kobo) / 100, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-empty">No wallet transactions have been recorded yet. Earnings are credited after successful delivery confirmation.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $transactions->links() }}</div>
        </div>
    </div>
</section>
@endsection
