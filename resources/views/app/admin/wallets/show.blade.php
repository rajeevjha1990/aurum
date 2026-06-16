@extends('app.layouts.authenticated')

@section('title', 'Wallet · ' . $wallet->user_name)
@section('page-title', 'Wallet: ' . $wallet->user_name)

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.wallets') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Wallets</a>
  <h1 style="margin-top: 8px;">{{ $wallet->user_name }}'s Wallet</h1>
  <p style="color: var(--text-secondary);">{{ $wallet->user_email }} · {{ strtoupper($wallet->user_role) }}</p>
</div>

{{-- Balance Card --}}
<div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%); margin-bottom: 24px;">
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px;">
    <div>
      <div class="stat-label">Current Balance</div>
      <div style="font-size: 36px; color: var(--gold); font-family: 'Cormorant Garamond';">${{ number_format($wallet->balance_usc / 100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Locked</div>
      <div style="font-size: 24px; color: var(--warning); margin-top: 12px;">${{ number_format($wallet->locked_usc / 100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Available</div>
      <div style="font-size: 24px; margin-top: 12px;">${{ number_format(($wallet->balance_usc - $wallet->locked_usc) / 100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">High Water Mark</div>
      <div style="font-size: 24px; margin-top: 12px;">${{ number_format($wallet->hwm_balance_usc / 100, 2) }}</div>
    </div>
  </div>
</div>

{{-- Quick Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Deposited</div>
    <div class="stat-value" style="color: var(--success);">${{ number_format($wallet->total_deposited_usc / 100, 2) }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Withdrawn</div>
    <div class="stat-value">${{ number_format($wallet->total_withdrawn_usc / 100, 2) }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Trading P&L</div>
    <div class="stat-value" style="color: {{ $wallet->total_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }};">
      ${{ number_format($wallet->total_pnl_usc / 100, 2) }}
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Fees Paid</div>
    <div class="stat-value">${{ number_format($wallet->total_fees_paid_usc / 100, 2) }}</div>
  </div>
</div>

{{-- Admin Actions --}}
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 24px;">
  <div class="card">
    <h3 style="color: var(--success);">+ Credit Wallet</h3>
    <form action="{{ route('app.admin.wallets.credit', $wallet->id) }}" method="POST" style="margin-top: 16px;">
      @csrf
      <div class="form-group">
        <label class="form-label">Amount (USDT)</label>
        <input type="number" name="amount_usdt" class="form-input" min="0.01" step="0.01" required>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <input type="text" name="description" class="form-input" placeholder="Reason for credit" required>
      </div>
      <button type="submit" onclick="return confirm('Credit this wallet?')" class="form-button" style="background: var(--success); border-color: var(--success);">+ Credit</button>
    </form>
  </div>
  
  <div class="card">
    <h3 style="color: var(--error);">- Debit Wallet</h3>
    <form action="{{ route('app.admin.wallets.debit', $wallet->id) }}" method="POST" style="margin-top: 16px;">
      @csrf
      <div class="form-group">
        <label class="form-label">Amount (USDT)</label>
        <input type="number" name="amount_usdt" class="form-input" min="0.01" step="0.01" required>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <input type="text" name="description" class="form-input" placeholder="Reason for debit" required>
      </div>
      <button type="submit" onclick="return confirm('Debit this wallet?')" class="form-button" style="background: var(--error); border-color: var(--error);">- Debit</button>
    </form>
  </div>
</div>

{{-- Transaction History --}}
<div class="card" style="margin-top: 24px;">
  <h2>Transaction History ({{ $transactions->count() }} recent)</h2>
  
  @if($transactions->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <p>No transactions yet</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 8px; text-align: left; color: var(--text-secondary);">Reference</th>
            <th style="padding: 8px; text-align: center; color: var(--text-secondary);">Type</th>
            <th style="padding: 8px; text-align: center; color: var(--text-secondary);">Direction</th>
            <th style="padding: 8px; text-align: right; color: var(--text-secondary);">Amount</th>
            <th style="padding: 8px; text-align: right; color: var(--text-secondary);">Before</th>
            <th style="padding: 8px; text-align: right; color: var(--text-secondary);">After</th>
            <th style="padding: 8px; text-align: left; color: var(--text-secondary);">Description</th>
            <th style="padding: 8px; text-align: right; color: var(--text-secondary);">When</th>
          </tr>
        </thead>
        <tbody>
          @foreach($transactions as $txn)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 8px; font-family: monospace; font-size: 11px;">{{ $txn->reference }}</td>
            <td style="padding: 8px; text-align: center; color: var(--text-secondary);">{{ str_replace('_', ' ', strtoupper($txn->type)) }}</td>
            <td style="padding: 8px; text-align: center;">
              <span style="color: {{ $txn->direction === 'credit' ? 'var(--success)' : 'var(--error)' }};">
                {{ $txn->direction === 'credit' ? '↑ IN' : '↓ OUT' }}
              </span>
            </td>
            <td style="padding: 8px; text-align: right; color: {{ $txn->direction === 'credit' ? 'var(--success)' : 'var(--error)' }}; font-weight: 500;">
              {{ $txn->direction === 'credit' ? '+' : '-' }}${{ number_format($txn->amount_usc / 100, 2) }}
            </td>
            <td style="padding: 8px; text-align: right; color: var(--text-muted);">${{ number_format($txn->balance_before_usc / 100, 2) }}</td>
            <td style="padding: 8px; text-align: right; color: var(--gold);">${{ number_format($txn->balance_after_usc / 100, 2) }}</td>
            <td style="padding: 8px; color: var(--text-secondary); font-size: 11px;">{{ $txn->description }}</td>
            <td style="padding: 8px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($txn->created_at)->diffForHumans() }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
