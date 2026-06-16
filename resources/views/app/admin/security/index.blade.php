@extends('app.layouts.authenticated')
@section('title', 'Security Monitoring')
@section('page-title', 'Suspicious Activity')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>🛡 Security Monitoring</h1>
  <p style="color: var(--text-secondary);">Suspicious activity detection · Risk profiles · Auto-pause</p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Last 24h</div>
    <div class="stat-value" style="color: var(--gold);">{{ $stats['total_24h'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Review</div>
    <div class="stat-value" style="color: var(--warning);">{{ $stats['detected'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Critical</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['critical'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">High Risk</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['high'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Auto-Paused</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['auto_paused_users'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">High Risk Users</div>
    <div class="stat-value">{{ $stats['high_risk_users'] }}</div>
  </div>
</div>

{{-- Filters --}}
<div class="card" style="margin-top: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Status</label>
      <select name="status" class="form-input">
        <option value="">All</option>
        <option value="detected" {{ $status === 'detected' ? 'selected' : '' }}>Detected (Pending)</option>
        <option value="reviewed" {{ $status === 'reviewed' ? 'selected' : '' }}>Reviewed</option>
        <option value="false_positive" {{ $status === 'false_positive' ? 'selected' : '' }}>False Positive</option>
        <option value="confirmed" {{ $status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
        <option value="auto_paused" {{ $status === 'auto_paused' ? 'selected' : '' }}>Auto Paused</option>
      </select>
    </div>
    <div>
      <label class="form-label">Severity</label>
      <select name="severity" class="form-input">
        <option value="">All</option>
        <option value="critical" {{ $severity === 'critical' ? 'selected' : '' }}>Critical</option>
        <option value="high" {{ $severity === 'high' ? 'selected' : '' }}>High</option>
        <option value="medium" {{ $severity === 'medium' ? 'selected' : '' }}>Medium</option>
        <option value="low" {{ $severity === 'low' ? 'selected' : '' }}>Low</option>
      </select>
    </div>
    <div>
      <label class="form-label">Activity Type</label>
      <select name="type" class="form-input">
        <option value="">All</option>
        @foreach(['new_ip_login', 'failed_login_burst', 'unusual_time_login', 'large_wallet_change', 'rapid_trades', 'trade_volume_spike'] as $t)
        <option value="{{ $t }}" {{ $type === $t ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $t)) }}</option>
        @endforeach
      </select>
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Filter</button>
  </form>
</div>

{{-- High Risk Users --}}
@if(count($highRiskUsers) > 0)
<div class="card" style="margin-top: 24px;">
  <h2>⚠ High Risk Users ({{ count($highRiskUsers) }})</h2>
  <div style="overflow-x: auto; margin-top: 12px;">
    <table style="width: 100%; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">User</th>
          <th style="padding: 8px; text-align: center;">Risk Score</th>
          <th style="padding: 8px; text-align: center;">Risk Level</th>
          <th style="padding: 8px; text-align: center;">Incidents</th>
          <th style="padding: 8px; text-align: center;">Status</th>
          <th style="padding: 8px; text-align: center;">Action</th>
        </tr>
      </thead>
      <tbody>
        @foreach($highRiskUsers as $u)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 6px;">{{ $u->name }}<br><small style="color: var(--text-muted);">{{ $u->email }}</small></td>
          <td style="padding: 6px; text-align: center; font-size: 14px; font-weight: 500; color: {{ $u->current_risk_score >= 80 ? 'var(--error)' : 'var(--warning)' }};">{{ $u->current_risk_score }}/100</td>
          <td style="padding: 6px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $u->risk_level === 'critical' ? 'rgba(239,68,68,0.2)' : ($u->risk_level === 'high' ? 'rgba(245,158,11,0.2)' : 'rgba(212,160,67,0.2)') }}; color: {{ $u->risk_level === 'critical' ? 'var(--error)' : ($u->risk_level === 'high' ? 'var(--warning)' : 'var(--gold)') }};">
              {{ strtoupper($u->risk_level) }}
            </span>
          </td>
          <td style="padding: 6px; text-align: center;">{{ $u->total_incidents }}</td>
          <td style="padding: 6px; text-align: center;">{{ $u->is_paused ? '🔒 PAUSED' : '✓ Active' }}</td>
          <td style="padding: 6px; text-align: center;">
            @if($u->is_paused)
            <form method="POST" action="{{ route('app.admin.security.unpause', $u->id) }}" style="display: inline;">
              @csrf
              <button type="submit" onclick="return confirm('Unpause this user?')" style="background: rgba(16,185,129,0.1); border: 1px solid var(--success); color: var(--success); padding: 3px 10px; border-radius: 4px; cursor: pointer; font-size: 10px;">Unpause</button>
            </form>
            @endif
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

{{-- Activities --}}
<div class="card" style="margin-top: 24px;">
  <h2>Detected Activities ({{ count($activities) }})</h2>
  
  @if(count($activities) === 0)
    <div style="text-align: center; padding: 60px; color: var(--text-secondary);">
      <div style="font-size: 64px; opacity: 0.3;">🛡</div>
      <p style="margin-top: 16px;">No suspicious activity detected</p>
    </div>
  @else
  <div style="margin-top: 16px;">
    @foreach($activities as $a)
    @php
      $detection = json_decode($a->detection_data, true) ?? [];
    @endphp
    <div style="padding: 16px; background: var(--bg); border-radius: 8px; margin-bottom: 12px; border-left: 4px solid {{ $a->severity === 'critical' ? 'var(--error)' : ($a->severity === 'high' ? 'var(--warning)' : ($a->severity === 'medium' ? 'var(--gold)' : 'var(--text-muted)')) }};">
      <div style="display: flex; justify-content: space-between;">
        <div style="flex: 1;">
          <div style="display: flex; gap: 12px; align-items: center;">
            <span style="font-family: monospace; font-size: 10px; color: var(--text-muted);">{{ $a->reference }}</span>
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $a->severity === 'critical' ? 'rgba(239,68,68,0.2)' : ($a->severity === 'high' ? 'rgba(245,158,11,0.2)' : ($a->severity === 'medium' ? 'rgba(212,160,67,0.2)' : 'rgba(107,114,128,0.15)')) }}; color: {{ $a->severity === 'critical' ? 'var(--error)' : ($a->severity === 'high' ? 'var(--warning)' : ($a->severity === 'medium' ? 'var(--gold)' : 'var(--text-secondary)')) }};">
              {{ strtoupper($a->severity) }}
            </span>
            <span style="padding: 2px 6px; border-radius: 4px; background: var(--bg-card); font-size: 10px;">{{ strtoupper(str_replace('_', ' ', $a->activity_type)) }}</span>
            <span style="padding: 2px 6px; border-radius: 4px; background: var(--bg-card); font-size: 10px; color: var(--gold);">RISK: {{ $a->risk_score }}/100</span>
            @if($a->status === 'detected')
              <span style="padding: 2px 6px; border-radius: 4px; background: rgba(245,158,11,0.15); color: var(--warning); font-size: 10px;">PENDING</span>
            @elseif($a->status === 'false_positive')
              <span style="padding: 2px 6px; border-radius: 4px; background: rgba(16,185,129,0.15); color: var(--success); font-size: 10px;">FALSE POSITIVE</span>
            @elseif($a->status === 'confirmed')
              <span style="padding: 2px 6px; border-radius: 4px; background: rgba(239,68,68,0.15); color: var(--error); font-size: 10px;">CONFIRMED</span>
            @elseif($a->status === 'auto_paused')
              <span style="padding: 2px 6px; border-radius: 4px; background: rgba(239,68,68,0.2); color: var(--error); font-size: 10px;">🔒 AUTO PAUSED</span>
            @endif
          </div>
          <h4 style="margin-top: 8px;">{{ $a->title }}</h4>
          <p style="margin-top: 4px; font-size: 13px; color: var(--text-secondary);">{{ $a->description }}</p>
          @if($a->user_name)
          <small style="color: var(--text-muted);">User: {{ $a->user_name }} ({{ $a->user_email }})</small>
          @endif
          @if($a->ip_address)
          · <small style="color: var(--text-muted); font-family: monospace;">IP: {{ $a->ip_address }}</small>
          @endif
        </div>
        <div style="text-align: right;">
          <small style="color: var(--text-muted);">{{ \Carbon\Carbon::parse($a->created_at)->diffForHumans() }}</small>
        </div>
      </div>
      
      @if($a->status === 'detected')
      <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border);">
        <form method="POST" action="{{ route('app.admin.security.review', $a->id) }}" style="display: flex; gap: 8px; align-items: end;">
          @csrf
          <input type="text" name="notes" class="form-input" placeholder="Notes (optional)" style="flex: 1;">
          <button type="submit" name="status" value="false_positive" style="background: rgba(16,185,129,0.1); border: 1px solid var(--success); color: var(--success); padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px;">✓ False Positive</button>
          <button type="submit" name="status" value="confirmed" onclick="return confirm('Mark as confirmed threat?')" style="background: rgba(239,68,68,0.1); border: 1px solid var(--error); color: var(--error); padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px;">⚠ Confirmed</button>
        </form>
      </div>
      @endif
    </div>
    @endforeach
  </div>
  @endif
</div>
@endsection
