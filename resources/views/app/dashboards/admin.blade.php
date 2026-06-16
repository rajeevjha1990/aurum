@extends('app.layouts.authenticated')

@section('title', 'Admin Dashboard · Aurum Trade')
@section('page-title', 'System Overview')

@section('content')
<div style="margin-bottom: 32px;">
  <h1>{{ $user->name }}</h1>
  <p style="color: var(--text-secondary);">Administrator · {{ now()->format('l, F j, Y · g:i A') }}</p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Users</div>
    <div class="stat-value">{{ $stats['total_users'] }}</div>
    <div class="stat-extra">{{ $stats['active_users'] }} active</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Today Signups</div>
    <div class="stat-value">{{ $stats['today_signups'] }}</div>
    <div class="stat-extra">{{ now()->format('M j') }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pool Size</div>
    <div class="stat-value">{{ number_format($stats['pool_size_usc'] / 100, 2) }} USDT</div>
    <div class="stat-extra">Total deposits</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Today P&L</div>
    <div class="stat-value">{{ number_format($stats['today_pnl_usdt'], 2) }} USDT</div>
    <div class="stat-extra">All positions</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Active Signals</div>
    <div class="stat-value">{{ $stats['active_signals'] }}</div>
    <div class="stat-extra">Live now</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">System Status</div>
    <div class="stat-value" style="color: var(--success);">●</div>
    <div class="stat-extra">All systems normal</div>
  </div>
</div>

<div class="card" style="margin-bottom: 16px;">
  <h2>Recent Registrations</h2>
  <p style="color: var(--text-secondary); margin-top: 12px;">User registrations will appear here.</p>
</div>

<div class="card" style="margin-bottom: 16px;">
  <h2>Pending KYC Reviews</h2>
  <p style="color: var(--text-secondary); margin-top: 12px;">KYC submissions pending approval.</p>
</div>

<div class="card">
  <h2>System Activity</h2>
  <p style="color: var(--text-secondary); margin-top: 12px;">Recent platform activity log.</p>
</div>
@endsection
