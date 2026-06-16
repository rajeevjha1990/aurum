@extends('app.layouts.authenticated')

@section('title', 'Audit Logs · Aurum Admin')
@section('page-title', 'System Audit Logs')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>Audit Logs</h1>
  <p style="color: var(--text-secondary);">Track all admin actions · Compliance + Security</p>
</div>

{{-- Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Logs</div>
    <div class="stat-value">{{ number_format($stats['total_logs']) }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Today</div>
    <div class="stat-value" style="color: var(--gold);">{{ $stats['today_logs'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Critical Today</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['critical_today'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Active Actors</div>
    <div class="stat-value">{{ $stats['unique_actors_today'] }}</div>
    <div class="stat-extra">Today</div>
  </div>
</div>

{{-- Filters --}}
<div class="card" style="margin-top: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr 1fr 2fr auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Actor</label>
      <select name="actor_user_id" class="form-input">
        <option value="">All actors</option>
        @foreach($recentActors as $a)
        <option value="{{ $a->actor_user_id }}" {{ ($filters['actor_user_id'] ?? '') == $a->actor_user_id ? 'selected' : '' }}>
          {{ $a->actor_name }}
        </option>
        @endforeach
      </select>
    </div>
    <div>
      <label class="form-label">Category</label>
      <select name="category" class="form-input">
        <option value="">All</option>
        @foreach($categories as $c)
        <option value="{{ $c }}" {{ ($filters['action_category'] ?? '') === $c ? 'selected' : '' }}>{{ strtoupper($c) }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label class="form-label">Severity</label>
      <select name="severity" class="form-input">
        <option value="">All</option>
        <option value="info" {{ ($filters['severity'] ?? '') === 'info' ? 'selected' : '' }}>Info</option>
        <option value="warning" {{ ($filters['severity'] ?? '') === 'warning' ? 'selected' : '' }}>Warning</option>
        <option value="critical" {{ ($filters['severity'] ?? '') === 'critical' ? 'selected' : '' }}>Critical</option>
      </select>
    </div>
    <div>
      <label class="form-label">Search</label>
      <input type="text" name="search" class="form-input" value="{{ $filters['search'] ?? '' }}" placeholder="Action, name, reference...">
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Filter</button>
  </form>
</div>

{{-- Logs Table --}}
<div class="card" style="margin-top: 24px;">
  <h2>Logs ({{ count($logs) }})</h2>
  
  @if(count($logs) === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">📜</div>
      <p style="margin-top: 12px;">No matching logs</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 8px; text-align: left;">Reference</th>
            <th style="padding: 8px; text-align: left;">When</th>
            <th style="padding: 8px; text-align: left;">Actor</th>
            <th style="padding: 8px; text-align: left;">Action</th>
            <th style="padding: 8px; text-align: left;">Target</th>
            <th style="padding: 8px; text-align: center;">Severity</th>
            <th style="padding: 8px; text-align: center;">View</th>
          </tr>
        </thead>
        <tbody>
          @foreach($logs as $log)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 8px; font-family: monospace; font-size: 10px;">{{ $log->reference }}</td>
            <td style="padding: 8px; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($log->created_at)->format('M j · g:i:s A') }}</td>
            <td style="padding: 8px;">
              {{ $log->actor_name ?? 'system' }}
              <br><small style="color: var(--text-muted); font-size: 10px;">{{ $log->actor_role ?? '-' }}</small>
            </td>
            <td style="padding: 8px;">
              <code style="background: var(--bg); padding: 2px 6px; border-radius: 3px; font-size: 11px;">{{ $log->action }}</code>
              @if($log->description)
              <br><small style="color: var(--text-secondary); font-size: 10px;">{{ $log->description }}</small>
              @endif
            </td>
            <td style="padding: 8px;">
              @if($log->target_name)
                {{ $log->target_name }}
                <br><small style="color: var(--text-muted); font-size: 10px;">#{{ $log->target_id }}</small>
              @else
                <span style="color: var(--text-muted); font-size: 11px;">{{ $log->target_type ?? '-' }} {{ $log->target_id ?? '' }}</span>
              @endif
            </td>
            <td style="padding: 8px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $log->severity === 'critical' ? 'rgba(239,68,68,0.15)' : ($log->severity === 'warning' ? 'rgba(245,158,11,0.15)' : 'rgba(16,185,129,0.15)') }}; color: {{ $log->severity === 'critical' ? 'var(--error)' : ($log->severity === 'warning' ? 'var(--warning)' : 'var(--success)') }};">
                {{ strtoupper($log->severity) }}
              </span>
            </td>
            <td style="padding: 8px; text-align: center;">
              <a href="{{ route('app.admin.audit.show', $log->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 3px 10px; border-radius: 4px; text-decoration: none; font-size: 10px;">Detail</a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
