@extends('app.layouts.authenticated')

@section('title', 'Pools · Aurum Admin')
@section('page-title', 'Multi-User Pools')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>Pools</h1>
    <p style="color: var(--text-secondary);">Family pools · Max 5 members each · Pro-rata P&L distribution</p>
  </div>
  <a href="{{ route('app.admin.pools.create') }}" class="form-button" style="width: auto; padding: 12px 24px;">+ New Pool</a>
</div>

{{-- Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Pools</div>
    <div class="stat-value">{{ $stats['total_pools'] }}</div>
    <div class="stat-extra">All time</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Active Pools</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['active_pools'] }}</div>
    <div class="stat-extra">Running</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Members</div>
    <div class="stat-value">{{ $stats['total_members'] }}</div>
    <div class="stat-extra">Across pools</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pool AUM</div>
    <div class="stat-value" style="color: var(--gold);">${{ number_format($stats['total_pool_balance'] / 100, 2) }}</div>
    <div class="stat-extra">Assets under management</div>
  </div>
</div>

{{-- Pool List --}}
<div class="card" style="margin-top: 24px;">
  <h2>All Pools</h2>
  
  @if(count($pools) === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">👥</div>
      <p style="margin-top: 12px;">No pools yet. Create your first family pool.</p>
      <a href="{{ route('app.admin.pools.create') }}" class="form-button" style="width: auto; padding: 10px 24px; display: inline-block; margin-top: 16px;">+ Create Pool</a>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">ID</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Name</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Owner</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Type</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Members</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Total Balance</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Available</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Status</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($pools as $pool)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace;">#{{ $pool->id }}</td>
            <td style="padding: 10px; color: var(--gold);">{{ $pool->name }}</td>
            <td style="padding: 10px;">{{ $pool->owner_name ?? '—' }}</td>
            <td style="padding: 10px; text-align: center; color: var(--text-secondary);">{{ strtoupper($pool->type) }}</td>
            <td style="padding: 10px; text-align: center;">{{ $pool->current_users }} / {{ $pool->max_users }}</td>
            <td style="padding: 10px; text-align: right; color: var(--gold); font-weight: 500;">${{ number_format($pool->total_balance_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: right;">${{ number_format($pool->available_balance_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $pool->status === 'active' ? 'rgba(16,185,129,0.1)' : 'rgba(245,158,11,0.1)' }}; color: {{ $pool->status === 'active' ? 'var(--success)' : 'var(--warning)' }};">
                {{ strtoupper($pool->status) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: center;">
              <a href="{{ route('app.admin.pools.show', $pool->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 4px 12px; border-radius: 4px; text-decoration: none; font-size: 11px;">Manage</a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
