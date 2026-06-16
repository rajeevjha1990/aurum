@extends('app.layouts.authenticated')
@section('title', 'Error Detail')
@section('page-title', 'Error Detail')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.error-logs') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Logs</a>
  <h1 style="margin-top: 8px;">Error #{{ $error->id }}</h1>
  <p style="color: var(--text-secondary);">{{ \Carbon\Carbon::parse($error->created_at)->format('M j · g:i:s A') }}</p>
</div>

<div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, rgba(239,68,68,0.1) 100%);">
  <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px;">
    <div>
      <div class="stat-label">Status Code</div>
      <div style="font-size: 32px; color: {{ $error->status_code >= 500 ? 'var(--error)' : 'var(--warning)' }}; font-family: 'Cormorant Garamond';">{{ $error->status_code }}</div>
    </div>
    <div>
      <div class="stat-label">Method</div>
      <div style="font-size: 24px;">{{ $error->method }}</div>
    </div>
    <div>
      <div class="stat-label">Response Time</div>
      <div style="font-size: 24px;">{{ $error->response_time_ms }}ms</div>
    </div>
    <div>
      <div class="stat-label">Memory</div>
      <div style="font-size: 24px;">{{ $error->memory_used_kb }}kb</div>
    </div>
  </div>
</div>

<div class="card" style="margin-top: 16px;">
  <h3>Request</h3>
  <table style="width: 100%; margin-top: 12px; font-size: 13px;">
    <tr><td style="padding: 6px; color: var(--text-secondary);">Endpoint:</td><td style="padding: 6px; font-family: monospace;">{{ $error->endpoint }}</td></tr>
    <tr><td style="padding: 6px; color: var(--text-secondary);">IP Address:</td><td style="padding: 6px; font-family: monospace;">{{ $error->ip_address }}</td></tr>
    <tr><td style="padding: 6px; color: var(--text-secondary);">User:</td><td style="padding: 6px;">{{ $error->user_name ?? 'Not authenticated' }} {{ $error->user_email ? '· ' . $error->user_email : '' }}</td></tr>
    <tr><td style="padding: 6px; color: var(--text-secondary);">DB Queries:</td><td style="padding: 6px;">{{ $error->db_query_count }}</td></tr>
  </table>
</div>

@if($error->error_message)
<div class="card" style="margin-top: 16px; background: rgba(239,68,68,0.05); border: 1px solid rgba(239,68,68,0.3);">
  <h3 style="color: var(--error);">Error Message</h3>
  <pre style="background: var(--bg); padding: 12px; border-radius: 6px; margin-top: 8px; font-size: 11px; overflow-x: auto; color: var(--error);">{{ $error->error_message }}</pre>
</div>
@endif

@if(count($related) > 0)
<div class="card" style="margin-top: 16px;">
  <h3>Related Errors (Same Endpoint · ±1 hour)</h3>
  <div style="margin-top: 12px;">
    @foreach($related as $r)
    <div style="padding: 8px 12px; background: var(--bg); border-radius: 6px; margin-bottom: 4px; display: flex; justify-content: space-between; font-size: 12px;">
      <div>
        <span style="padding: 2px 6px; border-radius: 4px; background: {{ $r->status_code >= 500 ? 'rgba(239,68,68,0.15)' : 'rgba(245,158,11,0.15)' }}; color: {{ $r->status_code >= 500 ? 'var(--error)' : 'var(--warning)' }}; font-size: 10px;">{{ $r->status_code }}</span>
        <span style="margin-left: 8px;">{{ $r->response_time_ms }}ms</span>
      </div>
      <small style="color: var(--text-muted);">{{ \Carbon\Carbon::parse($r->created_at)->diffForHumans() }}</small>
    </div>
    @endforeach
  </div>
</div>
@endif
@endsection
