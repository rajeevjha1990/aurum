@extends('app.layouts.authenticated')
@section('title', 'Reports & Analytics')
@section('page-title', 'Reports & Analytics')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>Platform Reports</h1>
  <p style="color: var(--text-secondary);">Date range: {{ $from }} to {{ $to }}</p>
</div>

{{-- Date Filter --}}
<div class="card" style="margin-bottom: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr auto auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">From</label>
      <input type="date" name="from" class="form-input" value="{{ $from }}">
    </div>
    <div>
      <label class="form-label">To</label>
      <input type="date" name="to" class="form-input" value="{{ $to }}">
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Update Range</button>
    <div style="display: flex; gap: 8px;">
      <a href="{{ route('app.admin.reports.export.trades') }}?from={{ $from }}&to={{ $to }}" class="form-button" style="width: auto; padding: 14px 16px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold); text-decoration: none;">📊 Trades CSV</a>
      <a href="{{ route('app.admin.reports.export.tickets') }}?from={{ $from }}&to={{ $to }}" class="form-button" style="width: auto; padding: 14px 16px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold); text-decoration: none;">🎫 Tickets CSV</a>
      <a href="{{ route('app.admin.reports.export.tds') }}?fy=2025-2026" class="form-button" style="width: auto; padding: 14px 16px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold); text-decoration: none;">📜 TDS CSV</a>
    </div>
  </form>
</div>

{{-- Users --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>👥 Users</h2>
  <div class="stat-grid" style="margin-top: 16px;">
    <div class="stat-card"><div class="stat-label">Total Users</div><div class="stat-value">{{ number_format($overview['users']['total']) }}</div></div>
    <div class="stat-card"><div class="stat-label">New in Range</div><div class="stat-value" style="color: var(--gold);">{{ $overview['users']['new_in_range'] }}</div></div>
    <div class="stat-card"><div class="stat-label">KYC Verified</div><div class="stat-value" style="color: var(--success);">{{ $overview['users']['kyc_verified'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Active Traders</div><div class="stat-value">{{ $overview['users']['active_traders'] }}</div></div>
  </div>
</div>

{{-- Trades --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>📈 Trading Activity</h2>
  <div class="stat-grid" style="margin-top: 16px;">
    <div class="stat-card"><div class="stat-label">Total Virtual Trades</div><div class="stat-value">{{ $overview['trades']['total_virtual'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Open Now</div><div class="stat-value" style="color: var(--gold);">{{ $overview['trades']['open'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Closed in Range</div><div class="stat-value">{{ $overview['trades']['closed'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Total Volume</div><div class="stat-value">{{ number_format($overview['trades']['total_volume_usc']) }} USC</div></div>
    <div class="stat-card"><div class="stat-label">Total P&L</div><div class="stat-value" style="color: {{ $overview['trades']['total_pnl_usc'] >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ $overview['trades']['total_pnl_usc'] >= 0 ? '+' : '' }}{{ number_format($overview['trades']['total_pnl_usc']) }} USC</div></div>
    <div class="stat-card"><div class="stat-label">Platform Fees</div><div class="stat-value" style="color: var(--gold);">{{ number_format($overview['trades']['platform_fees_usc']) }} USC</div></div>
  </div>
</div>

{{-- P2P --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>🔁 P2P Trading</h2>
  <div class="stat-grid" style="margin-top: 16px;">
    <div class="stat-card"><div class="stat-label">Offers Created</div><div class="stat-value">{{ $overview['p2p']['total_offers'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Trades Started</div><div class="stat-value">{{ $overview['p2p']['total_trades'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Completed</div><div class="stat-value" style="color: var(--success);">{{ $overview['p2p']['completed_trades'] }}</div></div>
    <div class="stat-card"><div class="stat-label">USC Volume</div><div class="stat-value">{{ number_format($overview['p2p']['total_volume_usc']) }}</div></div>
    <div class="stat-card"><div class="stat-label">INR Volume</div><div class="stat-value">₹{{ number_format($overview['p2p']['total_inr_paise']/100, 2) }}</div></div>
    <div class="stat-card"><div class="stat-label">Disputes</div><div class="stat-value" style="color: {{ $overview['p2p']['disputes_raised'] > 0 ? 'var(--warning)' : 'var(--text-muted)' }};">{{ $overview['p2p']['disputes_raised'] }}</div></div>
  </div>
</div>

{{-- Wallets --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>👛 Wallets</h2>
  <div class="stat-grid" style="margin-top: 16px;">
    <div class="stat-card"><div class="stat-label">Total Balance</div><div class="stat-value" style="color: var(--gold);">{{ number_format($overview['wallets']['total_balance_usc']) }} USC</div><div class="stat-extra">${{ number_format($overview['wallets']['total_balance_usc']/100, 2) }}</div></div>
    <div class="stat-card"><div class="stat-label">Total Locked</div><div class="stat-value">{{ number_format($overview['wallets']['total_locked_usc']) }} USC</div></div>
    <div class="stat-card"><div class="stat-label">Available</div><div class="stat-value" style="color: var(--success);">{{ number_format($overview['wallets']['total_balance_usc'] - $overview['wallets']['total_locked_usc']) }} USC</div></div>
    <div class="stat-card"><div class="stat-label">Wallets Created</div><div class="stat-value">{{ $overview['wallets']['total_users_with_wallet'] }}</div></div>
  </div>
</div>

{{-- KYC --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>📝 KYC Activity</h2>
  <div class="stat-grid" style="margin-top: 16px;">
    <div class="stat-card"><div class="stat-label">Submissions</div><div class="stat-value">{{ $overview['kyc']['submissions_in_range'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Pending</div><div class="stat-value" style="color: var(--warning);">{{ $overview['kyc']['pending'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Approved</div><div class="stat-value" style="color: var(--success);">{{ $overview['kyc']['approved'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Rejected</div><div class="stat-value" style="color: var(--error);">{{ $overview['kyc']['rejected'] }}</div></div>
  </div>
</div>

{{-- TDS --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>📜 TDS Compliance</h2>
  <div class="stat-grid" style="margin-top: 16px;">
    <div class="stat-card"><div class="stat-label">Records</div><div class="stat-value">{{ $overview['tds']['total_records'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Total TDS</div><div class="stat-value" style="color: var(--gold);">{{ number_format($overview['tds']['total_tds_usc']) }} USC</div></div>
    <div class="stat-card"><div class="stat-label">Paid to Govt</div><div class="stat-value" style="color: var(--success);">{{ number_format($overview['tds']['paid_to_govt']) }} USC</div></div>
    <div class="stat-card"><div class="stat-label">Pending Govt Payment</div><div class="stat-value" style="color: var(--warning);">{{ number_format($overview['tds']['pending_govt_payment']) }} USC</div></div>
  </div>
</div>

{{-- Support --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>🎫 Support</h2>
  <div class="stat-grid" style="margin-top: 16px;">
    <div class="stat-card"><div class="stat-label">Tickets in Range</div><div class="stat-value">{{ $overview['support']['tickets_total'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Currently Open</div><div class="stat-value" style="color: var(--warning);">{{ $overview['support']['tickets_open'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Resolved in Range</div><div class="stat-value" style="color: var(--success);">{{ $overview['support']['tickets_resolved'] }}</div></div>
  </div>
</div>
@endsection
