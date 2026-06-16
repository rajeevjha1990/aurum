@extends('app.layouts.authenticated')
@section('title', 'My Reports')
@section('page-title', 'My Reports')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>My P&L Reports</h1>
    <p style="color: var(--text-secondary);">{{ $from }} to {{ $to }}</p>
  </div>
  <div style="display: flex; gap: 8px;">
    <a href="{{ route('app.user.reports.tax') }}" class="form-button" style="width: auto; padding: 10px 20px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold); text-decoration: none;">📜 Tax Statement</a>
    <a href="{{ route('app.user.reports.export.trades') }}?from={{ $from }}&to={{ $to }}" class="form-button" style="width: auto; padding: 10px 20px;">📊 Export CSV</a>
  </div>
</div>

{{-- Date Range --}}
<div class="card" style="margin-bottom: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">From</label>
      <input type="date" name="from" class="form-input" value="{{ $from }}">
    </div>
    <div>
      <label class="form-label">To</label>
      <input type="date" name="to" class="form-input" value="{{ $to }}">
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Update</button>
  </form>
</div>

{{-- Summary --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Trades</div>
    <div class="stat-value">{{ $pnl['summary']['total_trades'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Wins</div>
    <div class="stat-value" style="color: var(--success);">{{ $pnl['summary']['wins'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Losses</div>
    <div class="stat-value" style="color: var(--error);">{{ $pnl['summary']['losses'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Win Rate</div>
    <div class="stat-value">{{ $pnl['summary']['win_rate'] }}%</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total P&L</div>
    <div class="stat-value" style="color: {{ $pnl['summary']['total_pnl_usc'] >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ $pnl['summary']['total_pnl_usc'] >= 0 ? '+' : '' }}{{ number_format($pnl['summary']['total_pnl_usc']) }} USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Fees Paid</div>
    <div class="stat-value" style="color: var(--gold);">{{ number_format($pnl['summary']['total_fees_usc']) }} USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Avg Win</div>
    <div class="stat-value" style="color: var(--success);">{{ number_format($pnl['summary']['avg_win_usc']) }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Profit Factor</div>
    <div class="stat-value">{{ $pnl['summary']['profit_factor'] }}</div>
  </div>
</div>

{{-- Recent Trades --}}
<div class="card" style="margin-top: 24px;">
  <h2>Trades ({{ count($pnl['trades']) }})</h2>
  @if(count($pnl['trades']) === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <p>No trades in selected range</p>
    </div>
  @else
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">Ref</th>
          <th style="padding: 8px; text-align: center;">Type</th>
          <th style="padding: 8px; text-align: right;">Lot</th>
          <th style="padding: 8px; text-align: right;">Entry/Exit</th>
          <th style="padding: 8px; text-align: right;">P&L</th>
          <th style="padding: 8px; text-align: center;">Status</th>
          <th style="padding: 8px; text-align: right;">Closed</th>
        </tr>
      </thead>
      <tbody>
        @foreach($pnl['trades'] as $t)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px; font-family: monospace; font-size: 10px;">{{ $t->reference }}</td>
          <td style="padding: 8px; text-align: center; color: {{ $t->trade_type === 'buy' ? 'var(--success)' : 'var(--error)' }};">{{ strtoupper($t->trade_type) }}</td>
          <td style="padding: 8px; text-align: right;">{{ $t->lot_size }}</td>
          <td style="padding: 8px; text-align: right; font-size: 11px;">${{ number_format($t->entry_price, 2) }} → ${{ number_format($t->exit_price, 2) }}</td>
          <td style="padding: 8px; text-align: right; color: {{ $t->net_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ $t->net_pnl_usc >= 0 ? '+' : '' }}{{ number_format($t->net_pnl_usc) }} USC</td>
          <td style="padding: 8px; text-align: center; font-size: 10px;">{{ str_replace(['closed_', '_'], ['', ' '], $t->status) }}</td>
          <td style="padding: 8px; text-align: right; font-size: 10px; color: var(--text-secondary);">{{ \Carbon\Carbon::parse($t->closed_at)->diffForHumans() }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection
