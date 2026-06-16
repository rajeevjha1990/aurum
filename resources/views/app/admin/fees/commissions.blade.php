@extends('app.layouts.authenticated')

@section('title', 'Commissions · Aurum Admin')
@section('page-title', 'Agent Commissions')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>Agent Commissions</h1>
    <p style="color: var(--text-secondary);">40% of fees · Auto-calculated · Lifetime earnings</p>
  </div>
  <a href="{{ route('app.admin.fees') }}" class="form-button" style="width: auto; padding: 10px 20px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold);">← Fees</a>
</div>

{{-- Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Commissions</div>
    <div class="stat-value">${{ number_format($stats['total'] / 100, 2) }}</div>
    <div class="stat-extra">All agents · all time</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Available (Pending Payout)</div>
    <div class="stat-value" style="color: var(--gold);">${{ number_format($stats['available'] / 100, 2) }}</div>
    <div class="stat-extra">Not yet paid</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Paid Out</div>
    <div class="stat-value" style="color: var(--success);">${{ number_format($stats['paid_out'] / 100, 2) }}</div>
    <div class="stat-extra">Completed payouts</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Active Agents</div>
    <div class="stat-value">{{ $stats['agents_count'] }}</div>
    <div class="stat-extra">Earning</div>
  </div>
</div>

{{-- Commissions Table --}}
<div class="card" style="margin-top: 24px;">
  <h2>Recent Commissions ({{ $commissions->count() }})</h2>
  
  @if($commissions->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">💰</div>
      <p style="margin-top: 12px;">No commissions yet. Agents earn when their referrals trade.</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Reference</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Agent</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">From</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Base Fee</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">%</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Commission</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Status</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Time</th>
          </tr>
        </thead>
        <tbody>
          @foreach($commissions as $com)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $com->reference }}</td>
            <td style="padding: 10px;">{{ $com->agent_name ?? '—' }}</td>
            <td style="padding: 10px; color: var(--text-secondary);">{{ $com->referred_name ?? '—' }}</td>
            <td style="padding: 10px; text-align: right;">${{ number_format($com->base_fee_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: center;">{{ $com->commission_percent }}%</td>
            <td style="padding: 10px; text-align: right; color: var(--gold); font-weight: 500;">${{ number_format($com->commission_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $com->status === 'paid_out' ? 'rgba(16,185,129,0.1)' : 'rgba(245,158,11,0.1)' }}; color: {{ $com->status === 'paid_out' ? 'var(--success)' : 'var(--warning)' }};">
                {{ strtoupper($com->status) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($com->created_at)->diffForHumans() }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
