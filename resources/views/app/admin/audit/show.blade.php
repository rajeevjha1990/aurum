@extends('app.layouts.authenticated')

@section('title', 'Audit Log Detail')
@section('page-title', 'Audit Log Detail')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.audit') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Audit Logs</a>
  <h1 style="margin-top: 8px;">{{ $log->reference }}</h1>
</div>

<div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, {{ $log->severity === 'critical' ? 'rgba(239,68,68,0.1)' : 'rgba(212,160,67,0.1)' }} 100%);">
  <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px;">
    <div>
      <div class="stat-label">Action</div>
      <code style="font-size: 14px; color: var(--gold);">{{ $log->action }}</code>
    </div>
    <div>
      <div class="stat-label">Severity</div>
      <div style="font-size: 18px; color: {{ $log->severity === 'critical' ? 'var(--error)' : ($log->severity === 'warning' ? 'var(--warning)' : 'var(--success)') }};">{{ strtoupper($log->severity) }}</div>
    </div>
    <div>
      <div class="stat-label">When</div>
      <div>{{ \Carbon\Carbon::parse($log->created_at)->format('M j · g:i:s A') }}</div>
    </div>
    <div>
      <div class="stat-label">Category</div>
      <div>{{ strtoupper($log->action_category) }}</div>
    </div>
  </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 16px;">
  <div class="card">
    <h3>Actor</h3>
    <table style="width: 100%; margin-top: 12px; font-size: 13px;">
      <tr><td style="padding: 6px; color: var(--text-secondary);">User:</td><td style="padding: 6px;">{{ $log->actor_name ?? 'system' }}</td></tr>
      <tr><td style="padding: 6px; color: var(--text-secondary);">Role:</td><td style="padding: 6px;">{{ $log->actor_role ?? '-' }}</td></tr>
      <tr><td style="padding: 6px; color: var(--text-secondary);">Email:</td><td style="padding: 6px;">{{ $log->actor_email ?? '-' }}</td></tr>
      <tr><td style="padding: 6px; color: var(--text-secondary);">User ID:</td><td style="padding: 6px;">{{ $log->actor_user_id ?? '-' }}</td></tr>
      <tr><td style="padding: 6px; color: var(--text-secondary);">IP Address:</td><td style="padding: 6px; font-family: monospace;">{{ $log->ip_address ?? '-' }}</td></tr>
    </table>
  </div>
  
  <div class="card">
    <h3>Target</h3>
    <table style="width: 100%; margin-top: 12px; font-size: 13px;">
      <tr><td style="padding: 6px; color: var(--text-secondary);">Type:</td><td style="padding: 6px;">{{ $log->target_type ?? '-' }}</td></tr>
      <tr><td style="padding: 6px; color: var(--text-secondary);">ID:</td><td style="padding: 6px;">{{ $log->target_id ?? '-' }}</td></tr>
      <tr><td style="padding: 6px; color: var(--text-secondary);">Name:</td><td style="padding: 6px;">{{ $log->target_name ?? '-' }}</td></tr>
      <tr><td style="padding: 6px; color: var(--text-secondary);">HTTP:</td><td style="padding: 6px;">{{ $log->http_method }} {{ $log->http_url }}</td></tr>
    </table>
  </div>
</div>

@if($log->description)
<div class="card" style="margin-top: 16px;">
  <h3>Description</h3>
  <p style="margin-top: 8px;">{{ $log->description }}</p>
</div>
@endif

@if($log->old_values || $log->new_values)
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 16px;">
  @if($log->old_values)
  <div class="card">
    <h3 style="color: var(--error);">Old Values</h3>
    <pre style="background: var(--bg); padding: 12px; border-radius: 6px; font-size: 11px; margin-top: 8px; overflow-x: auto;">{{ json_encode($log->old_values, JSON_PRETTY_PRINT) }}</pre>
  </div>
  @endif
  @if($log->new_values)
  <div class="card">
    <h3 style="color: var(--success);">New Values</h3>
    <pre style="background: var(--bg); padding: 12px; border-radius: 6px; font-size: 11px; margin-top: 8px; overflow-x: auto;">{{ json_encode($log->new_values, JSON_PRETTY_PRINT) }}</pre>
  </div>
  @endif
</div>
@endif

@if($log->metadata)
<div class="card" style="margin-top: 16px;">
  <h3>Metadata</h3>
  <pre style="background: var(--bg); padding: 12px; border-radius: 6px; font-size: 11px; margin-top: 8px; overflow-x: auto;">{{ json_encode($log->metadata, JSON_PRETTY_PRINT) }}</pre>
</div>
@endif
@endsection
