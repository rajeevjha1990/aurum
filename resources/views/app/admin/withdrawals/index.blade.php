@extends('app.layouts.authenticated')

@section('title', 'Withdrawals · Aurum Admin')
@section('page-title', 'Withdrawal Requests')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>Withdrawal Requests</h1>
  <p style="color: var(--text-secondary);">User withdrawal pipeline · Manual approval</p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total</div>
    <div class="stat-value">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending</div>
    <div class="stat-value" style="color: var(--warning);">{{ $stats['pending'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Approved</div>
    <div class="stat-value">{{ $stats['approved'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Completed</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['completed'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Amount</div>
    <div class="stat-value" style="color: var(--gold);">${{ number_format($stats['total_amount'] / 100, 2) }}</div>
  </div>
</div>

<div class="card" style="margin-top: 24px;">
  <h2>Withdrawals ({{ $withdrawals->count() }})</h2>
  
  @if($withdrawals->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">⬆️</div>
      <p style="margin-top: 12px;">No withdrawal requests yet</p>
      <p style="font-size: 12px; margin-top: 8px;">Users will submit via wallet UI (Phase 11.5)</p>
    </div>
  @else
    <p>Withdrawals listing coming in Phase 11.5</p>
  @endif
</div>
@endsection
