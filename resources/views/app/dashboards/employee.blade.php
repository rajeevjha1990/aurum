@extends('app.layouts.authenticated')

@section('title', 'Employee Dashboard · Aurum Trade')
@section('page-title', 'Employee Workspace')

@section('content')
<div style="margin-bottom: 32px;">
  <h1>Welcome, {{ $user->name }}</h1>
  <p style="color: var(--text-secondary);">{{ $stats['department'] }} · {{ now()->format('l, F j, Y') }}</p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Department</div>
    <div class="stat-value">{{ $stats['department'] }}</div>
    <div class="stat-extra">Operations team</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Tasks Today</div>
    <div class="stat-value">{{ $stats['tasks_today'] }}</div>
    <div class="stat-extra">Pending action</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Issues Resolved</div>
    <div class="stat-value">{{ $stats['issues_resolved'] }}</div>
    <div class="stat-extra">This week</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending KYC</div>
    <div class="stat-value">{{ $stats['pending_kyc'] }}</div>
    <div class="stat-extra">Awaiting review</div>
  </div>
</div>

<div class="card" style="margin-bottom: 16px;">
  <h2>Pending Tasks</h2>
  <p style="color: var(--text-secondary); margin-top: 12px;">No pending tasks at the moment.</p>
</div>

<div class="card">
  <h2>Recent Activity</h2>
  <p style="color: var(--text-secondary); margin-top: 12px;">Your recent activity will appear here.</p>
</div>
@endsection
