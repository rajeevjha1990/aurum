@extends('app.layouts.authenticated')

@section('title', 'Wallets · Aurum Admin')
@section('page-title', 'User Wallets')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>User Wallets</h1>
  <p style="color: var(--text-secondary);">All user wallets · Balances · Transaction history</p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Wallets</div>
    <div class="stat-value">{{ $stats['total_wallets'] }}</div>
    <div class="stat-extra">Active users</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Balance (AUM)</div>
    <div class="stat-value" style="color: var(--gold);">${{ number_format($stats['total_balance'] / 100, 2) }}</div>
    <div class="stat-extra">All wallets</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Deposited</div>
    <div class="stat-value" style="color: var(--success);">${{ number_format($stats['total_deposited'] / 100, 2) }}</div>
    <div class="stat-extra">All time</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Withdrawn</div>
    <div class="stat-value">${{ number_format($stats['total_withdrawn'] / 100, 2) }}</div>
    <div class="stat-extra">All time</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Net P&L</div>
    <div class="stat-value" style="color: {{ $stats['total_pnl'] >= 0 ? 'var(--success)' : 'var(--error)' }};">
      ${{ number_format($stats['total_pnl'] / 100, 2) }}
    </div>
    <div class="stat-extra">From trading</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Fees Paid</div>
    <div class="stat-value">${{ number_format($stats['total_fees_paid'] / 100, 2) }}</div>
    <div class="stat-extra">By users</div>
  </div>
</div>

<div class="card" style="margin-top: 24px;">
  <h2>All Wallets ({{ $wallets->count() }})</h2>
  
  @if($wallets->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">👛</div>
      <p style="margin-top: 12px;">No wallets yet</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">User</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Role</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Balance</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Locked</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Deposited</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Withdrawn</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">P&L</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">HWM</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($wallets as $wallet)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px;">
              <div>{{ $wallet->user_name ?? '—' }}</div>
              <div style="font-size: 11px; color: var(--text-muted);">{{ $wallet->user_email }}</div>
            </td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: var(--bg); color: var(--text-secondary);">
                {{ strtoupper($wallet->user_role) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right; color: var(--gold); font-weight: 500;">${{ number_format($wallet->balance_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: right; color: var(--warning);">${{ number_format($wallet->locked_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: right; color: var(--success);">${{ number_format($wallet->total_deposited_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: right;">${{ number_format($wallet->total_withdrawn_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: right; color: {{ $wallet->total_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }};">
              ${{ number_format($wallet->total_pnl_usc / 100, 2) }}
            </td>
            <td style="padding: 10px; text-align: right;">${{ number_format($wallet->hwm_balance_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: center;">
              <a href="{{ route('app.admin.wallets.show', $wallet->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 4px 12px; border-radius: 4px; text-decoration: none; font-size: 11px;">Manage</a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
