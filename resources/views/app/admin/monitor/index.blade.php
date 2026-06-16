@extends('app.layouts.authenticated')
@section('title', 'System Monitor')
@section('page-title', 'System Monitoring')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>System Monitor</h1>
    <p style="color: var(--text-secondary);">Real-time platform health · Auto-refreshing every 10s</p>
  </div>
  <div style="display: flex; gap: 8px;">
    <span id="last-update" style="color: var(--text-secondary); font-size: 12px; padding: 10px 12px;">Updated: just now</span>
    <form method="POST" action="{{ route('app.admin.monitor.snapshot') }}">
      @csrf
      <button type="submit" class="form-button" style="width: auto; padding: 10px 20px;">📸 Capture Snapshot</button>
    </form>
  </div>
</div>

{{-- Active Alerts --}}
@if(count($alerts) > 0)
<div style="margin-bottom: 24px;">
  @foreach($alerts as $alert)
  <div style="padding: 12px 16px; background: {{ $alert->severity === 'critical' ? 'rgba(239,68,68,0.1)' : ($alert->severity === 'warning' ? 'rgba(245,158,11,0.1)' : 'rgba(212,160,67,0.1)') }}; border: 1px solid {{ $alert->severity === 'critical' ? 'var(--error)' : ($alert->severity === 'warning' ? 'var(--warning)' : 'var(--gold-border)') }}; border-radius: 6px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
    <div>
      <strong style="color: {{ $alert->severity === 'critical' ? 'var(--error)' : ($alert->severity === 'warning' ? 'var(--warning)' : 'var(--gold)') }};">
        @if($alert->severity === 'critical')🚨@elseif($alert->severity === 'warning')⚠️@else ℹ️ @endif
        {{ $alert->title }}
      </strong>
      <span style="margin-left: 8px; color: var(--text-secondary); font-size: 13px;">{{ $alert->message }}</span>
      <span style="margin-left: 8px; color: var(--text-muted); font-size: 11px;">{{ \Carbon\Carbon::parse($alert->created_at)->diffForHumans() }}</span>
    </div>
    <form method="POST" action="{{ route('app.admin.monitor.resolve-alert', $alert->id) }}">
      @csrf
      <button type="submit" style="background: transparent; border: 1px solid var(--border); color: var(--text-secondary); padding: 4px 12px; border-radius: 4px; cursor: pointer; font-size: 11px;">Resolve</button>
    </form>
  </div>
  @endforeach
</div>
@endif

{{-- USERS --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>👥 Users</h2>
  <div class="stat-grid" style="margin-top: 12px;">
    <div class="stat-card">
      <div class="stat-label">Total Users</div>
      <div class="stat-value" id="stat-users-total">{{ $stats['users']['total'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">KYC Verified</div>
      <div class="stat-value" style="color: var(--success);" id="stat-users-kyc">{{ $stats['users']['kyc_verified'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Logged In Now</div>
      <div class="stat-value" style="color: var(--gold);" id="stat-users-online">{{ $stats['users']['logged_in_now'] }}</div>
      <div class="stat-extra">Last 15 min</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Active Today</div>
      <div class="stat-value" id="stat-users-active">{{ $stats['users']['active_today'] }}</div>
    </div>
  </div>
</div>

{{-- TRADING --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>📈 Trading Activity</h2>
  <div class="stat-grid" style="margin-top: 12px;">
    <div class="stat-card">
      <div class="stat-label">Open Trades</div>
      <div class="stat-value" style="color: var(--gold);" id="stat-trades-open">{{ $stats['trades']['open'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Pending Orders</div>
      <div class="stat-value" id="stat-trades-pending">{{ $stats['trades']['pending'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Today Total</div>
      <div class="stat-value" id="stat-trades-today">{{ $stats['trades']['today_total'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Today Volume</div>
      <div class="stat-value" id="stat-trades-volume">{{ number_format($stats['trades']['today_volume']) }} USC</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Floating P&L</div>
      <div class="stat-value" style="color: {{ $stats['trades']['floating_pnl'] >= 0 ? 'var(--success)' : 'var(--error)' }};" id="stat-trades-floating">
        {{ $stats['trades']['floating_pnl'] >= 0 ? '+' : '' }}{{ number_format($stats['trades']['floating_pnl']) }} USC
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Today P&L</div>
      <div class="stat-value" style="color: {{ $stats['trades']['today_pnl'] >= 0 ? 'var(--success)' : 'var(--error)' }};" id="stat-trades-pnl">
        {{ $stats['trades']['today_pnl'] >= 0 ? '+' : '' }}{{ number_format($stats['trades']['today_pnl']) }} USC
      </div>
    </div>
  </div>
</div>

{{-- P2P --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>🔁 P2P Trading</h2>
  <div class="stat-grid" style="margin-top: 12px;">
    <div class="stat-card">
      <div class="stat-label">Active Offers</div>
      <div class="stat-value" id="stat-p2p-offers">{{ $stats['p2p']['active_offers'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">In Escrow</div>
      <div class="stat-value" style="color: var(--warning);" id="stat-p2p-escrow">{{ $stats['p2p']['in_escrow'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Disputes</div>
      <div class="stat-value" style="color: {{ $stats['p2p']['disputes'] > 0 ? 'var(--error)' : 'var(--text-muted)' }};" id="stat-p2p-disputes">{{ $stats['p2p']['disputes'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Completed Today</div>
      <div class="stat-value" style="color: var(--success);" id="stat-p2p-completed">{{ $stats['p2p']['completed_today'] }}</div>
    </div>
  </div>
</div>

{{-- MT5 STATUS --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>⚡ MT5 Connection</h2>
  <div class="stat-grid" style="margin-top: 12px;">
    <div class="stat-card">
      <div class="stat-label">Last Tick</div>
      <div class="stat-value" style="color: {{ $stats['mt5']['last_tick_seconds_ago'] < 60 ? 'var(--success)' : ($stats['mt5']['last_tick_seconds_ago'] < 300 ? 'var(--warning)' : 'var(--error)') }};" id="stat-mt5-tick">
        {{ $stats['mt5']['last_tick_seconds_ago'] < 999999 ? $stats['mt5']['last_tick_seconds_ago'] . 's ago' : 'Never' }}
      </div>
      <div class="stat-extra">{{ $stats['mt5']['last_tick_seconds_ago'] < 60 ? '✓ Live' : ($stats['mt5']['last_tick_seconds_ago'] < 300 ? 'Delayed' : 'OFFLINE') }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Ticks/Minute</div>
      <div class="stat-value" id="stat-mt5-tickrate">{{ $stats['mt5']['ticks_last_min'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Ticks/Hour</div>
      <div class="stat-value" id="stat-mt5-tickhour">{{ number_format($stats['mt5']['ticks_last_hour']) }}</div>
    </div>
  </div>
</div>

{{-- WALLETS --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>👛 Wallets</h2>
  <div class="stat-grid" style="margin-top: 12px;">
    <div class="stat-card">
      <div class="stat-label">Total Balance</div>
      <div class="stat-value" style="color: var(--gold);" id="stat-wallet-total">{{ number_format($stats['wallets']['total_usc']) }} USC</div>
      <div class="stat-extra">${{ number_format($stats['wallets']['total_usc']/100, 2) }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Locked</div>
      <div class="stat-value" id="stat-wallet-locked">{{ number_format($stats['wallets']['locked_usc']) }} USC</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Available</div>
      <div class="stat-value" style="color: var(--success);">{{ number_format($stats['wallets']['total_usc'] - $stats['wallets']['locked_usc']) }} USC</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Wallets Count</div>
      <div class="stat-value">{{ $stats['wallets']['count'] }}</div>
    </div>
  </div>
</div>

{{-- SYSTEM HEALTH --}}
<div class="card" style="margin-bottom: 16px;">
  <h2>⚙️ System Health</h2>
  <div class="stat-grid" style="margin-top: 12px;">
    <div class="stat-card">
      <div class="stat-label">API Errors (5min)</div>
      <div class="stat-value" style="color: {{ $stats['system']['errors_5min'] > 0 ? 'var(--error)' : 'var(--success)' }};" id="stat-sys-errors">{{ $stats['system']['errors_5min'] }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Requests (1h)</div>
      <div class="stat-value" id="stat-sys-requests">{{ number_format($stats['system']['requests_last_hour']) }}</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Avg Response</div>
      <div class="stat-value" style="color: {{ $stats['system']['avg_response_ms'] > 1000 ? 'var(--warning)' : 'var(--success)' }};" id="stat-sys-response">{{ $stats['system']['avg_response_ms'] }}ms</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Active Alerts</div>
      <div class="stat-value" style="color: {{ $stats['system']['active_alerts'] > 0 ? 'var(--warning)' : 'var(--text-muted)' }};" id="stat-sys-alerts">{{ $stats['system']['active_alerts'] }}</div>
    </div>
  </div>
</div>

{{-- Recent Errors --}}
@if(count($recentErrors) > 0)
<div class="card" style="margin-bottom: 16px;">
  <h2>🚨 Recent Errors</h2>
  <div style="overflow-x: auto; margin-top: 12px;">
    <table style="width: 100%; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">When</th>
          <th style="padding: 8px; text-align: center;">Method</th>
          <th style="padding: 8px; text-align: left;">Endpoint</th>
          <th style="padding: 8px; text-align: center;">Status</th>
          <th style="padding: 8px; text-align: left;">Error</th>
        </tr>
      </thead>
      <tbody>
        @foreach($recentErrors as $e)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 6px; font-size: 11px;">{{ \Carbon\Carbon::parse($e->created_at)->diffForHumans() }}</td>
          <td style="padding: 6px; text-align: center; font-size: 10px;">{{ $e->method }}</td>
          <td style="padding: 6px; font-family: monospace; font-size: 11px;">{{ $e->endpoint }}</td>
          <td style="padding: 6px; text-align: center; color: var(--error);">{{ $e->status_code }}</td>
          <td style="padding: 6px; color: var(--text-secondary); font-size: 11px;">{{ Str::limit($e->error_message, 80) }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

{{-- Slow Endpoints --}}
@if($slowEndpoints->count() > 0)
<div class="card">
  <h2>🐢 Slowest Endpoints (last hour)</h2>
  <div style="overflow-x: auto; margin-top: 12px;">
    <table style="width: 100%; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">Endpoint</th>
          <th style="padding: 8px; text-align: center;">Method</th>
          <th style="padding: 8px; text-align: right;">Avg Response</th>
          <th style="padding: 8px; text-align: right;">Requests</th>
        </tr>
      </thead>
      <tbody>
        @foreach($slowEndpoints as $e)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 6px; font-family: monospace; font-size: 11px;">{{ $e->endpoint }}</td>
          <td style="padding: 6px; text-align: center; font-size: 10px;">{{ $e->method }}</td>
          <td style="padding: 6px; text-align: right; color: {{ $e->avg_ms > 1000 ? 'var(--warning)' : 'var(--text)' }};">{{ round($e->avg_ms) }}ms</td>
          <td style="padding: 6px; text-align: right;">{{ $e->count }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

<script>
// Auto-refresh stats every 10 seconds
async function refreshStats() {
  try {
    const response = await fetch('{{ route("app.admin.monitor.live") }}');
    const data = await response.json();
    
    // Update users
    document.getElementById('stat-users-online').textContent = data.users.logged_in_now;
    document.getElementById('stat-users-active').textContent = data.users.active_today;
    
    // Update trades
    document.getElementById('stat-trades-open').textContent = data.trades.open;
    document.getElementById('stat-trades-pending').textContent = data.trades.pending;
    document.getElementById('stat-trades-today').textContent = data.trades.today_total;
    document.getElementById('stat-trades-volume').textContent = data.trades.today_volume.toLocaleString() + ' USC';
    document.getElementById('stat-trades-floating').textContent = (data.trades.floating_pnl >= 0 ? '+' : '') + data.trades.floating_pnl.toLocaleString() + ' USC';
    document.getElementById('stat-trades-pnl').textContent = (data.trades.today_pnl >= 0 ? '+' : '') + data.trades.today_pnl.toLocaleString() + ' USC';
    
    // Update P2P
    document.getElementById('stat-p2p-offers').textContent = data.p2p.active_offers;
    document.getElementById('stat-p2p-escrow').textContent = data.p2p.in_escrow;
    document.getElementById('stat-p2p-disputes').textContent = data.p2p.disputes;
    document.getElementById('stat-p2p-completed').textContent = data.p2p.completed_today;
    
    // Update MT5
    document.getElementById('stat-mt5-tick').textContent = data.mt5.last_tick_seconds_ago < 999999 ? data.mt5.last_tick_seconds_ago + 's ago' : 'Never';
    document.getElementById('stat-mt5-tickrate').textContent = data.mt5.ticks_last_min;
    document.getElementById('stat-mt5-tickhour').textContent = data.mt5.ticks_last_hour.toLocaleString();
    
    // Update wallets
    document.getElementById('stat-wallet-total').textContent = data.wallets.total_usc.toLocaleString() + ' USC';
    document.getElementById('stat-wallet-locked').textContent = data.wallets.locked_usc.toLocaleString() + ' USC';
    
    // Update system
    document.getElementById('stat-sys-errors').textContent = data.system.errors_5min;
    document.getElementById('stat-sys-requests').textContent = data.system.requests_last_hour.toLocaleString();
    document.getElementById('stat-sys-response').textContent = data.system.avg_response_ms + 'ms';
    document.getElementById('stat-sys-alerts').textContent = data.system.active_alerts;
    
    document.getElementById('last-update').textContent = 'Updated: just now';
  } catch (err) {
    console.error('Refresh failed:', err);
  }
}

setInterval(refreshStats, 10000);
</script>
@endsection
