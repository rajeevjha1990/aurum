@extends('app.layouts.authenticated')

@section('title', 'Fee Reports · Aurum Admin')
@section('page-title', 'Fee Reports')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>Fee Reports</h1>
    <p style="color: var(--text-secondary);">Auto-collected on trade close · 10% profit · 2% loss · 40% to agents</p>
  </div>
  <a href="{{ route('app.admin.commissions') }}" class="form-button" style="width: auto; padding: 10px 20px;">Commissions →</a>
</div>

{{-- Stats Grid --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Fees</div>
    <div class="stat-value">${{ number_format($stats['total_fees_collected'] / 100, 2) }}</div>
    <div class="stat-extra">All time · {{ $stats['fees_count'] }} fees</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Profit Fees (10%)</div>
    <div class="stat-value" style="color: var(--success);">${{ number_format($stats['profit_fees'] / 100, 2) }}</div>
    <div class="stat-extra">From winning trades</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Loss Fees (2%)</div>
    <div class="stat-value" style="color: var(--error);">${{ number_format($stats['loss_fees'] / 100, 2) }}</div>
    <div class="stat-extra">From losing trades</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Today's Fees</div>
    <div class="stat-value">${{ number_format($stats['fees_today'] / 100, 2) }}</div>
    <div class="stat-extra">{{ now()->format('M j') }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Agent Commissions</div>
    <div class="stat-value" style="color: var(--gold);">${{ number_format($stats['total_commissions'] / 100, 2) }}</div>
    <div class="stat-extra">{{ $stats['commissions_count'] }} total</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Admin Net (60%)</div>
    <div class="stat-value">${{ number_format(($stats['total_fees_collected'] - $stats['total_commissions']) / 100, 2) }}</div>
    <div class="stat-extra">After agent share</div>
  </div>
</div>

{{-- Recent Fees Table --}}
<div class="card" style="margin-top: 24px;">
  <h2>Recent Fees ({{ $recentFees->count() }})</h2>
  
  @if($recentFees->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">💸</div>
      <p style="margin-top: 12px;">No fees collected yet. Close a trade to see fees.</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Reference</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">User</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Type</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Base P&L</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Fee %</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Fee Amount</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Agent</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Admin</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Time</th>
          </tr>
        </thead>
        <tbody>
          @foreach($recentFees as $fee)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $fee->reference }}</td>
            <td style="padding: 10px;">{{ $fee->user_name ?? '—' }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $fee->fee_type === 'profit_fee' ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' }}; color: {{ $fee->fee_type === 'profit_fee' ? 'var(--success)' : 'var(--error)' }};">
                {{ str_replace('_', ' ', strtoupper($fee->fee_type)) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right;">${{ number_format($fee->base_amount_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: center;">{{ $fee->fee_percent }}%</td>
            <td style="padding: 10px; text-align: right; color: var(--gold); font-weight: 500;">${{ number_format($fee->fee_amount_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: right; color: var(--text-secondary);">${{ number_format($fee->agent_commission_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: right;">${{ number_format($fee->admin_share_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($fee->created_at)->diffForHumans() }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
