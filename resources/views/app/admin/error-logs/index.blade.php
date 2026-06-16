@extends('app.layouts.authenticated')
@section('title', 'Error Logs')
@section('page-title', 'Error Logs')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>🐛 Error Logs</h1>
  <p style="color: var(--text-secondary);">API errors · PHP errors · System alerts</p>
</div>

{{-- Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Errors (24h)</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['total_errors_24h'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">5xx Server Errors</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['errors_5xx_24h'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">4xx Client Errors</div>
    <div class="stat-value" style="color: var(--warning);">{{ $stats['errors_4xx_24h'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Unresolved Alerts</div>
    <div class="stat-value" style="color: {{ $stats['unresolved_alerts'] > 0 ? 'var(--warning)' : 'var(--success)' }};">{{ $stats['unresolved_alerts'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">PHP Errors Today</div>
    <div class="stat-value">{{ $stats['php_errors_today'] }}</div>
  </div>
</div>

{{-- Filters --}}
<div class="card" style="margin-top: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr auto auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Source</label>
      <select name="source" class="form-input">
        <option value="api" {{ $source === 'api' ? 'selected' : '' }}>API Errors</option>
        <option value="php" {{ $source === 'php' ? 'selected' : '' }}>PHP Errors</option>
        <option value="alerts" {{ $source === 'alerts' ? 'selected' : '' }}>System Alerts</option>
        <option value="endpoints" {{ $source === 'endpoints' ? 'selected' : '' }}>Top Endpoints</option>
      </select>
    </div>
    <div>
      <label class="form-label">Severity</label>
      <select name="severity" class="form-input">
        <option value="">All</option>
        <option value="5xx" {{ $severity === '5xx' ? 'selected' : '' }}>5xx Server</option>
        <option value="4xx" {{ $severity === '4xx' ? 'selected' : '' }}>4xx Client</option>
      </select>
    </div>
    <div>
      <label class="form-label">Endpoint</label>
      <input type="text" name="endpoint" class="form-input" value="{{ $endpoint }}" placeholder="api/mt5/...">
    </div>
    <div>
      <label class="form-label">Last</label>
      <select name="hours" class="form-input">
        <option value="1" {{ $hours == 1 ? 'selected' : '' }}>1 hour</option>
        <option value="6" {{ $hours == 6 ? 'selected' : '' }}>6 hours</option>
        <option value="24" {{ $hours == 24 ? 'selected' : '' }}>24 hours</option>
        <option value="72" {{ $hours == 72 ? 'selected' : '' }}>3 days</option>
        <option value="168" {{ $hours == 168 ? 'selected' : '' }}>7 days</option>
      </select>
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Filter</button>
    <form method="POST" action="{{ route('app.admin.error-logs.clear') }}" style="display: inline;">
      @csrf
      <input type="hidden" name="days" value="30">
      <button type="submit" onclick="return confirm('Delete logs older than 30 days?')" style="background: rgba(239,68,68,0.1); border: 1px solid var(--error); color: var(--error); padding: 14px 16px; border-radius: 4px; cursor: pointer; font-size: 12px;">🗑 Clean Old</button>
    </form>
  </form>
</div>

{{-- API ERRORS TAB --}}
@if($source === 'api')
<div class="card" style="margin-top: 24px;">
  <h2>API Errors ({{ count($apiErrors) }})</h2>
  
  @if(count($apiErrors) === 0)
    <div style="text-align: center; padding: 60px; color: var(--text-secondary);">
      <div style="font-size: 64px; opacity: 0.3;">✓</div>
      <p style="margin-top: 16px;">No errors in selected period</p>
    </div>
  @else
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">When</th>
          <th style="padding: 8px; text-align: center;">Status</th>
          <th style="padding: 8px; text-align: center;">Method</th>
          <th style="padding: 8px; text-align: left;">Endpoint</th>
          <th style="padding: 8px; text-align: left;">User</th>
          <th style="padding: 8px; text-align: right;">Response</th>
          <th style="padding: 8px; text-align: left;">Error</th>
          <th style="padding: 8px; text-align: center;">View</th>
        </tr>
      </thead>
      <tbody>
        @foreach($apiErrors as $e)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 6px; font-size: 11px; color: var(--text-secondary);">{{ \Carbon\Carbon::parse($e->created_at)->diffForHumans() }}</td>
          <td style="padding: 6px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; font-weight: 500; background: {{ $e->status_code >= 500 ? 'rgba(239,68,68,0.2)' : 'rgba(245,158,11,0.2)' }}; color: {{ $e->status_code >= 500 ? 'var(--error)' : 'var(--warning)' }};">
              {{ $e->status_code }}
            </span>
          </td>
          <td style="padding: 6px; text-align: center; font-size: 10px;">{{ $e->method }}</td>
          <td style="padding: 6px; font-family: monospace; font-size: 10px;">{{ Str::limit($e->endpoint, 35) }}</td>
          <td style="padding: 6px; font-size: 11px;">{{ $e->user_name ?? '-' }}</td>
          <td style="padding: 6px; text-align: right; font-size: 11px;">{{ $e->response_time_ms }}ms</td>
          <td style="padding: 6px; font-size: 10px; color: var(--text-secondary); max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ Str::limit($e->error_message ?? '-', 60) }}</td>
          <td style="padding: 6px; text-align: center;">
            <a href="{{ route('app.admin.error-logs.show', $e->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 3px 10px; border-radius: 4px; text-decoration: none; font-size: 10px;">Detail</a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endif

{{-- PHP ERRORS TAB --}}
@if($source === 'php')
<div class="card" style="margin-top: 24px;">
  <h2>PHP Errors ({{ count($phpErrors) }})</h2>
  @if(count($phpErrors) === 0)
    <p style="color: var(--text-secondary); padding: 40px; text-align: center;">No PHP errors in selected period</p>
  @else
  <div style="margin-top: 16px;">
    @foreach($phpErrors as $err)
    <div style="padding: 12px; background: rgba(239,68,68,0.05); border: 1px solid rgba(239,68,68,0.2); border-radius: 6px; margin-bottom: 8px;">
      <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
        <span style="padding: 2px 8px; border-radius: 4px; background: var(--error); color: white; font-size: 10px; font-weight: 500;">{{ $err['level'] }}</span>
        <small style="color: var(--text-muted);">{{ $err['time'] }} · {{ $err['time_diff'] }}</small>
      </div>
      <p style="margin: 0; font-family: monospace; font-size: 11px;">{{ $err['message'] }}</p>
    </div>
    @endforeach
  </div>
  @endif
</div>
@endif

{{-- ALERTS TAB --}}
@if($source === 'alerts')
<div class="card" style="margin-top: 24px;">
  <h2>System Alerts ({{ count($alerts) }})</h2>
  @if(count($alerts) === 0)
    <p style="color: var(--text-secondary); padding: 40px; text-align: center;">No alerts in selected period</p>
  @else
  <div style="margin-top: 16px;">
    @foreach($alerts as $alert)
    <div style="padding: 12px 16px; background: {{ $alert->severity === 'critical' ? 'rgba(239,68,68,0.1)' : ($alert->severity === 'warning' ? 'rgba(245,158,11,0.1)' : 'rgba(212,160,67,0.1)') }}; border: 1px solid {{ $alert->severity === 'critical' ? 'var(--error)' : ($alert->severity === 'warning' ? 'var(--warning)' : 'var(--gold-border)') }}; border-radius: 6px; margin-bottom: 8px;">
      <div style="display: flex; justify-content: space-between;">
        <div>
          <strong style="color: {{ $alert->severity === 'critical' ? 'var(--error)' : ($alert->severity === 'warning' ? 'var(--warning)' : 'var(--gold)') }};">
            {{ $alert->severity === 'critical' ? '🚨' : ($alert->severity === 'warning' ? '⚠️' : 'ℹ️') }} {{ $alert->title }}
          </strong>
          <p style="margin-top: 4px; font-size: 13px;">{{ $alert->message }}</p>
        </div>
        <div style="text-align: right;">
          <small style="color: var(--text-muted);">{{ \Carbon\Carbon::parse($alert->created_at)->diffForHumans() }}</small><br>
          @if($alert->is_resolved)
          <span style="padding: 2px 8px; border-radius: 50px; background: rgba(16,185,129,0.15); color: var(--success); font-size: 10px;">RESOLVED</span>
          @else
          <span style="padding: 2px 8px; border-radius: 50px; background: rgba(245,158,11,0.15); color: var(--warning); font-size: 10px;">OPEN</span>
          @endif
        </div>
      </div>
    </div>
    @endforeach
  </div>
  @endif
</div>
@endif

{{-- TOP ENDPOINTS TAB --}}
@if($source === 'endpoints')
<div class="card" style="margin-top: 24px;">
  <h2>Top Error Endpoints (24h)</h2>
  @if(count($topErrorEndpoints) === 0)
    <p style="color: var(--text-secondary); padding: 40px; text-align: center;">No errors recorded</p>
  @else
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">Endpoint</th>
          <th style="padding: 8px; text-align: center;">Method</th>
          <th style="padding: 8px; text-align: center;">Max Status</th>
          <th style="padding: 8px; text-align: right;">Error Count</th>
        </tr>
      </thead>
      <tbody>
        @foreach($topErrorEndpoints as $e)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px; font-family: monospace; font-size: 11px;">{{ $e->endpoint }}</td>
          <td style="padding: 8px; text-align: center;">{{ $e->method }}</td>
          <td style="padding: 8px; text-align: center; color: {{ $e->max_status >= 500 ? 'var(--error)' : 'var(--warning)' }};">{{ $e->max_status }}</td>
          <td style="padding: 8px; text-align: right; font-weight: 500;">{{ $e->count }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endif
@endsection
