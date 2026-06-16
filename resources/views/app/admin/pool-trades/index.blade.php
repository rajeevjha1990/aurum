@extends('app.layouts.authenticated')
@section('title', 'Pool Trades')
@section('page-title', 'Pool Trades')

@section('content')

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
  <div>
    <h1>🌊 Pool Trades</h1>
    <p style="color: var(--text-secondary);">Auto-formed from auto-trade users · ONE MT5 trade · P&L distributed</p>
  </div>
  <div style="display: flex; gap: 8px;">
    @if($stats['pending_exits'] > 0)
    <a href="{{ route('app.admin.pool-trades.exit-requests') }}" style="background: rgba(245,158,11,0.15); border: 1px solid var(--warning); color: var(--warning); padding: 10px 18px; border-radius: 6px; text-decoration: none; font-size: 13px;">
      ⚡ {{ $stats['pending_exits'] }} Exit Requests
    </a>
    @endif
    <a href="{{ route('app.admin.pool-trades.place') }}" style="background: var(--gold); color: #000; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 500;">+ Manual Pool Trade</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Pending Approval</div>
    <div class="stat-value" style="color: var(--warning);">{{ $stats['pending'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Approved (Awaiting MT5)</div>
    <div class="stat-value">{{ $stats['approved'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Open Now</div>
    <div class="stat-value" style="color: var(--gold);">{{ $stats['open'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Closed Today</div>
    <div class="stat-value">{{ $stats['closed_today'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Today P&L</div>
    <div class="stat-value" style="color: {{ $stats['total_pnl_today'] >= 0 ? 'var(--success)' : 'var(--error)' }};">
      {{ $stats['total_pnl_today'] >= 0 ? '+' : '' }}{{ number_format($stats['total_pnl_today']) }}
    </div>
    <div style="font-size: 11px; color: var(--text-muted);">USC</div>
  </div>
</div>

{{-- LIVE POOL COMPOSITION --}}
@if($compositionNow && $compositionNow['eligible_count'] > 0)
<div class="card" style="margin-top: 24px; background: linear-gradient(135deg, var(--bg-card) 0%, rgba(212,169,91,0.06) 100%);">
  <h3>🎯 Live Pool Composition · Right Now</h3>
  <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 12px;">
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.14em;">eligible users</div>
      <div style="font-size: 28px; color: var(--gold); margin-top: 4px;">{{ $compositionNow['eligible_count'] }}</div>
    </div>
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.14em;">total capital</div>
      <div style="font-size: 28px; margin-top: 4px;">{{ number_format($compositionNow['total_capital_usc']) }}</div>
      <div style="font-size: 11px; color: var(--text-muted);">USC</div>
    </div>
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.14em;">calculated lot</div>
      <div style="font-size: 28px; color: var(--success);  margin-top: 4px;">{{ $compositionNow['pool_lot_size'] }}</div>
    </div>
  </div>
  
  <table style="margin-top: 16px;">
    <thead>
      <tr>
        <th>User</th>
        <th style="text-align: right;">Available</th>
        <th style="text-align: right;">Share %</th>
        <th style="text-align: right;">Virtual Lot</th>
        <th style="text-align: right;">Margin Lock</th>
      </tr>
    </thead>
    <tbody>
      @foreach($compositionNow['members'] as $m)
      <tr>
        <td>{{ $m['user_name'] }}</td>
        <td style="text-align: right; font-family: monospace;">{{ number_format($m['available_at_time_usc']) }}</td>
        <td style="text-align: right; font-family: monospace;">{{ $m['share_percent'] }}%</td>
        <td style="text-align: right; font-family: monospace; color: var(--gold);">{{ $m['virtual_lot'] }}</td>
        <td style="text-align: right; font-family: monospace;">{{ number_format($m['margin_locked_usc']) }} USC</td>
      </tr>
      @endforeach
    </tbody>
  </table>
</div>
@else
<div class="card" style="margin-top: 24px;">
  <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
    <div style="font-size: 48px; opacity: 0.3;">👥</div>
    <p style="margin-top: 12px;">No eligible users right now</p>
    <p style="font-size: 12px; color: var(--text-muted);">Need: auto_trade ON · KYC verified · balance ≥ 10,000 USC</p>
  </div>
</div>
@endif

{{-- FILTER --}}
<div style="display: flex; gap: 8px; margin-top: 24px; margin-bottom: 16px;">
  <a href="?" class="btn {{ !$status ? '' : 'btn-outline' }}" style="padding: 8px 16px; text-decoration: none;">All</a>
  <a href="?status=pending_approval" class="btn {{ $status === 'pending_approval' ? '' : 'btn-outline' }}" style="padding: 8px 16px; text-decoration: none;">Pending</a>
  <a href="?status=approved" class="btn {{ $status === 'approved' ? '' : 'btn-outline' }}" style="padding: 8px 16px; text-decoration: none;">Approved</a>
  <a href="?status=open" class="btn {{ $status === 'open' ? '' : 'btn-outline' }}" style="padding: 8px 16px; text-decoration: none;">Open</a>
  <a href="?status=closed" class="btn {{ $status === 'closed' ? '' : 'btn-outline' }}" style="padding: 8px 16px; text-decoration: none;">Closed</a>
</div>

{{-- POOL TRADES TABLE --}}
<div class="card" style="padding: 0;">
  <div style="padding: 14px 18px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between;">
    <h3>Pool Trades ({{ count($poolTrades) }})</h3>
  </div>
  
  @if(count($poolTrades) === 0)
  <div style="padding: 60px 20px; text-align: center; color: var(--text-secondary);">
    No pool trades yet
  </div>
  @else
  <div style="overflow-x: auto;">
    <table>
      <thead>
        <tr>
          <th>Reference</th>
          <th>Source</th>
          <th>Direction</th>
          <th style="text-align: right;">Lot</th>
          <th>Entry</th>
          <th style="text-align: right;">Members</th>
          <th style="text-align: right;">Capital</th>
          <th>Status</th>
          <th style="text-align: right;">P&L</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @foreach($poolTrades as $pt)
        <tr>
          <td style="font-family: monospace; font-size: 11px;">{{ $pt->reference }}</td>
          <td><span class="pill" style="background: {{ $pt->source_type === 'signal_auto' ? 'rgba(212,169,91,0.15)' : 'rgba(96,165,250,0.15)' }}; color: {{ $pt->source_type === 'signal_auto' ? 'var(--gold)' : '#60A5FA' }};">{{ $pt->source_type === 'signal_auto' ? 'SIGNAL' : 'MANUAL' }}</span></td>
          <td><span class="pill {{ $pt->direction === 'buy' ? 'pill-buy' : 'pill-sell' }}">{{ strtoupper($pt->direction) }}</span></td>
          <td style="text-align: right; font-family: monospace;">{{ $pt->lot_size }}</td>
          <td style="font-family: monospace;">${{ number_format($pt->entry_price, 2) }}</td>
          <td style="text-align: right;">{{ $pt->member_count }}</td>
          <td style="text-align: right; font-family: monospace;">{{ number_format($pt->total_pool_capital_usc) }}</td>
          <td>
            @if($pt->status === 'pending_approval')
              <span class="pill pill-warn">PENDING</span>
            @elseif($pt->status === 'approved')
              <span class="pill" style="background: rgba(96,165,250,0.15); color: #60A5FA;">APPROVED</span>
            @elseif($pt->status === 'open')
              <span class="pill pill-buy"><span class="live-dot"></span> OPEN</span>
            @elseif($pt->status === 'closed')
              <span class="pill" style="background: rgba(107,114,128,0.15); color: var(--text-muted);">CLOSED</span>
            @elseif($pt->status === 'rejected')
              <span class="pill pill-sell">REJECTED</span>
            @else
              <span class="pill" style="background: rgba(107,114,128,0.15); color: var(--text-muted);">{{ strtoupper($pt->status) }}</span>
            @endif
          </td>
          <td style="text-align: right; font-family: monospace;">
            @if($pt->total_pnl_usc !== null)
              <span style="color: {{ $pt->total_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ $pt->total_pnl_usc >= 0 ? '+' : '' }}{{ number_format($pt->total_pnl_usc) }}</span>
            @else
              —
            @endif
          </td>
          <td>
            <a href="{{ route('app.admin.pool-trades.show', $pt->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 3px 10px; border-radius: 4px; text-decoration: none; font-size: 11px;">View</a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>

@endsection
