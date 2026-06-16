@extends('app.layouts.authenticated')

@section('title', 'Trade Audit · Aurum Admin')
@section('page-title', 'Virtual Trade Audit')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.user-trades') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Approval Queue</a>
  <h1 style="margin-top: 8px;">All Virtual Trades</h1>
  <p style="color: var(--text-secondary);">Every user trade with live P&L · admin override available</p>
</div>

{{-- Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Open Trades</div>
    <div class="stat-value" style="color: var(--gold);">{{ $stats['total_open'] }}</div>
    <div class="stat-extra">{{ $stats['total_users_trading'] }} users active</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Floating P&L</div>
    <div class="stat-value" style="color: {{ $stats['total_floating_pnl'] >= 0 ? 'var(--success)' : 'var(--error)' }};">
      {{ $stats['total_floating_pnl'] >= 0 ? '+' : '' }}{{ number_format($stats['total_floating_pnl']) }} USC
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Closed Today</div>
    <div class="stat-value">{{ $stats['total_closed_today'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Today P&L</div>
    <div class="stat-value" style="color: {{ $stats['total_closed_pnl_today'] >= 0 ? 'var(--success)' : 'var(--error)' }};">
      {{ $stats['total_closed_pnl_today'] >= 0 ? '+' : '' }}{{ number_format($stats['total_closed_pnl_today']) }} USC
    </div>
  </div>
</div>

{{-- Filters --}}
<div class="card" style="margin-top: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Status</label>
      <select name="status" class="form-input">
        <option value="all" {{ $filterStatus === 'all' ? 'selected' : '' }}>All</option>
        <option value="open" {{ $filterStatus === 'open' ? 'selected' : '' }}>Open</option>
        <option value="closed_tp" {{ $filterStatus === 'closed_tp' ? 'selected' : '' }}>Closed (TP)</option>
        <option value="closed_sl" {{ $filterStatus === 'closed_sl' ? 'selected' : '' }}>Closed (SL)</option>
        <option value="closed_manual" {{ $filterStatus === 'closed_manual' ? 'selected' : '' }}>Closed (Manual)</option>
        <option value="closed_admin" {{ $filterStatus === 'closed_admin' ? 'selected' : '' }}>Closed (Admin)</option>
        <option value="closed_margin_call" {{ $filterStatus === 'closed_margin_call' ? 'selected' : '' }}>Margin Call</option>
      </select>
    </div>
    <div>
      <label class="form-label">User</label>
      <select name="user_id" class="form-input">
        <option value="all" {{ $filterUser === 'all' ? 'selected' : '' }}>All Users</option>
        @foreach($tradingUsers as $u)
        <option value="{{ $u->id }}" {{ $filterUser == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
        @endforeach
      </select>
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Filter</button>
  </form>
</div>

{{-- Trades Table --}}
<div class="card" style="margin-top: 24px;">
  <h2>Virtual Trades ({{ $trades->count() }})</h2>
  
  @if($trades->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">📊</div>
      <p style="margin-top: 12px;">No trades yet · Monday market opens for live trading</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 8px; text-align: left;">Ref</th>
            <th style="padding: 8px; text-align: left;">User</th>
            <th style="padding: 8px; text-align: center;">Type</th>
            <th style="padding: 8px; text-align: right;">Lot</th>
            <th style="padding: 8px; text-align: right;">Entry</th>
            <th style="padding: 8px; text-align: right;">Current/Exit</th>
            <th style="padding: 8px; text-align: right;">P&L</th>
            <th style="padding: 8px; text-align: center;">Magic #</th>
            <th style="padding: 8px; text-align: center;">MT5 Ticket</th>
            <th style="padding: 8px; text-align: center;">Status</th>
            <th style="padding: 8px; text-align: right;">When</th>
            <th style="padding: 8px; text-align: center;">Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($trades as $t)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 8px; font-family: monospace; font-size: 10px;">{{ $t->reference }}</td>
            <td style="padding: 8px;">{{ $t->user_name }}</td>
            <td style="padding: 8px; text-align: center;">
              <span style="padding: 2px 6px; border-radius: 4px; background: {{ $t->trade_type === 'buy' ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)' }}; color: {{ $t->trade_type === 'buy' ? 'var(--success)' : 'var(--error)' }}; font-size: 10px;">
                {{ strtoupper($t->trade_type) }}
              </span>
            </td>
            <td style="padding: 8px; text-align: right;">{{ $t->lot_size }}</td>
            <td style="padding: 8px; text-align: right;">${{ number_format($t->entry_price, 2) }}</td>
            <td style="padding: 8px; text-align: right;">${{ number_format($t->exit_price ?? $t->current_price ?? $t->entry_price, 2) }}</td>
            <td style="padding: 8px; text-align: right; color: {{ ($t->status === 'open' ? $t->floating_pnl_usc : $t->net_pnl_usc) >= 0 ? 'var(--success)' : 'var(--error)' }};">
              {{ ($t->status === 'open' ? $t->floating_pnl_usc : $t->net_pnl_usc) >= 0 ? '+' : '' }}{{ number_format($t->status === 'open' ? $t->floating_pnl_usc : $t->net_pnl_usc) }}
            </td>
            <td style="padding: 8px; text-align: center; font-family: monospace; font-size: 9px;">{{ $t->magic_number }}</td>
            <td style="padding: 8px; text-align: center; font-family: monospace; font-size: 10px;">{{ $t->mt5_ticket ?? '-' }}</td>
            <td style="padding: 8px; text-align: center;">
              <span style="padding: 2px 6px; border-radius: 4px; font-size: 9px; background: {{ $t->status === 'open' ? 'rgba(245,158,11,0.15)' : 'rgba(16,185,129,0.15)' }}; color: {{ $t->status === 'open' ? 'var(--warning)' : 'var(--success)' }};">
                {{ strtoupper(str_replace(['closed_', '_'], ['', ' '], $t->status)) }}
              </span>
            </td>
            <td style="padding: 8px; text-align: right; color: var(--text-secondary); font-size: 10px;">{{ \Carbon\Carbon::parse($t->opened_at)->diffForHumans() }}</td>
            <td style="padding: 8px; text-align: center;">
              @if($t->status === 'open')
                <form method="POST" action="{{ route('app.admin.user-trades.force-close', $t->id) }}" style="display: inline;">
                  @csrf
                  <button type="submit" onclick="return confirm('Force-close this trade? Cannot undo.')" style="background: rgba(239,68,68,0.15); border: 1px solid var(--error); color: var(--error); padding: 3px 8px; border-radius: 4px; cursor: pointer; font-size: 10px;">Force Close</button>
                </form>
              @else
                <span style="color: var(--text-muted); font-size: 10px;">closed</span>
              @endif
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
