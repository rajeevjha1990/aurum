@extends('app.layouts.authenticated')
@section('title', 'My Commissions')
@section('page-title', 'Commission Earnings')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>My Commissions</h1>
  <p style="color: var(--text-secondary);">Track earnings · Request payout</p>
</div>

{{-- Summary --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Earned</div>
    <div class="stat-value" style="color: var(--gold);">{{ number_format($summary['total_earned_usc']) }} USC</div>
    <div class="stat-extra">${{ number_format($summary['total_earned_usc']/100, 2) }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Payout</div>
    <div class="stat-value" style="color: var(--warning);">{{ number_format($summary['pending_payout_usc']) }} USC</div>
    <div class="stat-extra">Available for payout</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Paid Out</div>
    <div class="stat-value" style="color: var(--success);">{{ number_format($summary['paid_out_usc']) }} USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">This Month</div>
    <div class="stat-value">{{ number_format($summary['this_month_usc']) }} USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Last Month</div>
    <div class="stat-value">{{ number_format($summary['last_month_usc']) }} USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Transactions</div>
    <div class="stat-value">{{ $summary['total_transactions'] }}</div>
  </div>
</div>

{{-- Payout Request --}}
@if($summary['pending_payout_usc'] >= 1000)
<div class="card" style="margin-top: 24px; background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%); border: 2px solid var(--gold);">
  <h3>💰 Request Payout</h3>
  <p style="color: var(--text-secondary); font-size: 13px;">You have {{ number_format($summary['pending_payout_usc']) }} USC available · Minimum 1,000 USC ($10)</p>
  
  <form method="POST" action="{{ route('app.agent.payout.request') }}" style="margin-top: 16px;">
    @csrf
    <div style="display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: end;">
      <div>
        <label class="form-label">Payout Method</label>
        <select name="payout_method" class="form-input" required>
          <option value="wallet_credit">Credit to my wallet</option>
          <option value="bank_transfer">Bank Transfer (to be processed)</option>
        </select>
      </div>
      <button type="submit" onclick="return confirm('Request payout of {{ number_format($summary['pending_payout_usc']) }} USC?')" class="form-button" style="padding: 14px 24px;">Request Payout</button>
    </div>
  </form>
</div>
@elseif($summary['pending_payout_usc'] > 0)
<div class="card" style="margin-top: 24px;">
  <p style="color: var(--text-secondary);">📊 Current balance: {{ number_format($summary['pending_payout_usc']) }} USC · Minimum 1,000 USC required for payout</p>
</div>
@endif

{{-- Payout History --}}
@if($payouts->count() > 0)
<div class="card" style="margin-top: 24px;">
  <h2>Payout History</h2>
  <div style="overflow-x: auto; margin-top: 12px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">Reference</th>
          <th style="padding: 8px; text-align: right;">Amount</th>
          <th style="padding: 8px; text-align: center;">Method</th>
          <th style="padding: 8px; text-align: center;">Status</th>
          <th style="padding: 8px; text-align: right;">Requested</th>
          <th style="padding: 8px; text-align: right;">Paid</th>
        </tr>
      </thead>
      <tbody>
        @foreach($payouts as $p)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px; font-family: monospace; font-size: 11px;">{{ $p->reference }}</td>
          <td style="padding: 8px; text-align: right; color: var(--gold);">{{ number_format($p->payout_amount_usc) }} USC</td>
          <td style="padding: 8px; text-align: center; font-size: 11px;">{{ str_replace('_', ' ', $p->payout_method) }}</td>
          <td style="padding: 8px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $p->status === 'paid' ? 'rgba(16,185,129,0.15)' : ($p->status === 'rejected' ? 'rgba(239,68,68,0.15)' : 'rgba(245,158,11,0.15)') }}; color: {{ $p->status === 'paid' ? 'var(--success)' : ($p->status === 'rejected' ? 'var(--error)' : 'var(--warning)') }};">
              {{ strtoupper($p->status) }}
            </span>
          </td>
          <td style="padding: 8px; text-align: right; font-size: 11px;">{{ \Carbon\Carbon::parse($p->created_at)->format('M j, Y') }}</td>
          <td style="padding: 8px; text-align: right; font-size: 11px;">{{ $p->paid_at ? \Carbon\Carbon::parse($p->paid_at)->format('M j, Y') : '-' }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

{{-- Commission Ledger --}}
<div class="card" style="margin-top: 24px;">
  <h2>Commission History</h2>
  
  @if(count($history) === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <p>No commissions earned yet</p>
      <p style="font-size: 12px; margin-top: 8px;">Earn when your referred users trade</p>
    </div>
  @else
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">Date</th>
          <th style="padding: 8px; text-align: left;">User</th>
          <th style="padding: 8px; text-align: center;">Source</th>
          <th style="padding: 8px; text-align: right;">Base Fee</th>
          <th style="padding: 8px; text-align: center;">%</th>
          <th style="padding: 8px; text-align: right;">Commission</th>
          <th style="padding: 8px; text-align: center;">Status</th>
        </tr>
      </thead>
      <tbody>
        @foreach($history as $c)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px; font-size: 11px;">{{ \Carbon\Carbon::parse($c->created_at)->format('M j · g:i A') }}</td>
          <td style="padding: 8px;">{{ $c->referred_user_name }}</td>
          <td style="padding: 8px; text-align: center; font-size: 10px;">
            <span style="padding: 2px 6px; border-radius: 4px; background: {{ $c->source_type === 'trade_win' ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)' }}; color: {{ $c->source_type === 'trade_win' ? 'var(--success)' : 'var(--error)' }};">
              {{ strtoupper(str_replace('_', ' ', $c->source_type)) }}
            </span>
          </td>
          <td style="padding: 8px; text-align: right;">{{ number_format($c->base_amount_usc) }} USC</td>
          <td style="padding: 8px; text-align: center;">{{ $c->commission_percent }}%</td>
          <td style="padding: 8px; text-align: right; color: var(--gold);">{{ number_format($c->commission_usc) }} USC</td>
          <td style="padding: 8px; text-align: center;">
            <span style="padding: 2px 6px; border-radius: 4px; font-size: 10px; background: {{ $c->status === 'paid' ? 'rgba(16,185,129,0.15)' : ($c->status === 'credited' ? 'rgba(212,160,67,0.15)' : 'rgba(107,114,128,0.15)') }}; color: {{ $c->status === 'paid' ? 'var(--success)' : ($c->status === 'credited' ? 'var(--gold)' : 'var(--text-secondary)') }};">
              {{ strtoupper($c->status) }}
            </span>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection
