@extends('app.layouts.authenticated')

@section('title', 'Agent Dashboard · Aurum Trade')
@section('page-title', 'Agent Portal')

@section('content')
<div style="margin-bottom: 32px;">
  <h1>Welcome, {{ $user->name }}</h1>
  <p style="color: var(--text-secondary);">Referral commissions & earnings overview</p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Lifetime Earnings</div>
    <div class="stat-value">{{ number_format($stats['lifetime_earnings'] / 100, 2) }} USDT</div>
    <div class="stat-extra">≈ ₹{{ number_format(($stats['lifetime_earnings'] / 100) * 83.5, 2) }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">This Month</div>
    <div class="stat-value">{{ number_format($stats['this_month'] / 100, 2) }} USDT</div>
    <div class="stat-extra">{{ now()->format('F Y') }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Payout</div>
    <div class="stat-value">{{ number_format($stats['pending_payout'] / 100, 2) }} USDT</div>
    <div class="stat-extra">Min payout: 500 USDT</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Active Referrals</div>
    <div class="stat-value">{{ $stats['active_referrals'] }}</div>
    <div class="stat-extra">Trading users</div>
  </div>
</div>

<div class="card" style="margin-bottom: 16px;">
  <h2>Your Referral Link</h2>
  <div style="background: var(--bg); padding: 16px; border-radius: 8px; font-family: monospace; color: var(--gold); word-break: break-all; margin-top: 12px; border: 1px solid var(--border);">
    https://aurumtrade.io/app/register?ref={{ $user->referral_code }}
  </div>
  <p style="color: var(--text-secondary); font-size: 13px; margin-top: 12px;">
    Earn 40% commission on all fees from your referrals. Lifetime earnings.
  </p>
</div>

<div class="card">
  <h2>Recent Referrals</h2>
  <p style="color: var(--text-secondary); margin-top: 12px;">No referrals yet. Share your link to start earning.</p>
</div>
@endsection
