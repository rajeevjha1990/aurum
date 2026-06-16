@extends('app.layouts.authenticated')
@section('title', 'Trade History')
@section('page-title', 'Trade History')

@section('content')

{{-- ═══════════════ STATS GRID ═══════════════ --}}
<div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 14px; margin-bottom: 18px;">
  <div class="stat-card">
    <div class="stat-label">total trades</div>
    <div class="stat-value">{{ $stats['total_trades'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">win rate</div>
    <div class="stat-value {{ $stats['win_rate'] >= 60 ? 't-buy' : ($stats['win_rate'] >= 40 ? 't-warn' : 't-sell') }}">{{ $stats['win_rate'] }}%</div>
    <div class="stat-extra">{{ $stats['wins'] }}W / {{ $stats['losses'] }}L</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">total P&L</div>
    <div class="stat-value {{ $stats['total_pnl'] >= 0 ? 't-buy' : 't-sell' }}">{{ $stats['total_pnl'] >= 0 ? '+' : '' }}{{ number_format($stats['total_pnl']) }}</div>
    <div class="stat-extra">USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">fees paid</div>
    <div class="stat-value t-warn">{{ number_format($stats['total_fees']) }}</div>
    <div class="stat-extra">USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">best trade</div>
    <div class="stat-value t-buy">{{ $stats['best_trade'] ? '+' . number_format($stats['best_trade']) : '0' }}</div>
    <div class="stat-extra">USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">avg per trade</div>
    <div class="stat-value {{ $stats['avg_pnl'] >= 0 ? 't-buy' : 't-sell' }}">{{ $stats['avg_pnl'] >= 0 ? '+' : '' }}{{ number_format($stats['avg_pnl']) }}</div>
    <div class="stat-extra">USC</div>
  </div>
</div>

{{-- ═══════════════ FILTERS ═══════════════ --}}
<div class="card" style="margin-bottom: 18px;">
  <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
    <span class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em; margin-right: 8px;">Period:</span>
    <a href="?filter=all" class="btn {{ $filter === 'all' ? '' : 'btn-outline' }}" style="padding: 6px 14px; font-size: 12px;">All Time</a>
    <a href="?filter=today" class="btn {{ $filter === 'today' ? '' : 'btn-outline' }}" style="padding: 6px 14px; font-size: 12px;">Today</a>
    <a href="?filter=week" class="btn {{ $filter === 'week' ? '' : 'btn-outline' }}" style="padding: 6px 14px; font-size: 12px;">7 Days</a>
    <a href="?filter=month" class="btn {{ $filter === 'month' ? '' : 'btn-outline' }}" style="padding: 6px 14px; font-size: 12px;">30 Days</a>
    <span style="border-left: 1px solid var(--border); height: 24px; margin: 0 8px;"></span>
    <a href="?filter=wins" class="btn {{ $filter === 'wins' ? '' : 'btn-outline' }}" style="padding: 6px 14px; font-size: 12px;">
      <i class="ti ti-trophy"></i> Wins Only
    </a>
    <a href="?filter=losses" class="btn {{ $filter === 'losses' ? '' : 'btn-outline' }}" style="padding: 6px 14px; font-size: 12px;">
      <i class="ti ti-trending-down"></i> Losses Only
    </a>
  </div>
</div>

{{-- ═══════════════ TRADE TABLE ═══════════════ --}}
<div class="card" style="padding: 0;">
  <div class="card-header">
    <span class="card-title">Trades ({{ count($trades) }})</span>
    <span class="num-xs t-muted">Filtered: {{ ucfirst($filter) }}</span>
  </div>
  
  @if(count($trades) === 0)
    <div style="padding: 60px 20px; text-align: center;">
      <i class="ti ti-history" style="font-size: 48px; color: var(--text-faint);"></i>
      <p style="margin-top: 12px; color: var(--text-muted); font-size: 13px;">No trade history</p>
      <p style="margin-top: 4px; color: var(--text-faint); font-size: 11px;">Closed trades will appear here</p>
    </div>
  @else
  <div style="overflow-x: auto;">
    <table>
      <thead>
        <tr>
          <th>Closed</th>
          <th>Reference</th>
          <th>Direction</th>
          <th>Lot</th>
          <th>Entry → Exit</th>
          <th>Source</th>
          <th>Status</th>
          <th style="text-align: right;">Gross P&L</th>
          <th style="text-align: right;">Fee</th>
          <th style="text-align: right;">Net P&L</th>
        </tr>
      </thead>
      <tbody>
        @foreach($trades as $t)
        <tr>
          <td class="num num-xs t-muted">{{ \Carbon\Carbon::parse($t->closed_at)->format('M j · H:i') }}</td>
          <td style="font-family: 'Geist Mono', monospace; font-size: 10px;">{{ $t->reference }}</td>
          <td><span class="pill {{ $t->trade_type === 'buy' ? 'pill-buy' : 'pill-sell' }}">{{ strtoupper($t->trade_type) }}</span></td>
          <td class="num">{{ $t->lot_size }}</td>
          <td class="num num-xs">${{ number_format($t->entry_price, 2) }} → ${{ number_format($t->exit_price, 2) }}</td>
          <td>
            @if($t->source_type === 'auto_signal')
              <span class="pill pill-gold" style="font-size: 10px;">AUTO</span>
            @elseif($t->source_type === 'user_manual')
              <span class="pill" style="background: rgba(96,165,250,0.15); color: #60A5FA; font-size: 10px;">MANUAL</span>
            @elseif($t->source_type === 'admin_pool' || $t->source_type === 'pool')
              <span class="pill pill-gold" style="font-size: 10px;">POOL</span>
            @else
              <span class="pill" style="background: rgba(107,114,128,0.15); color: var(--text-muted); font-size: 10px;">{{ strtoupper($t->source_type) }}</span>
            @endif
          </td>
          <td>
            @if($t->status === 'closed_tp')
              <span class="pill pill-buy" style="font-size: 10px;">TP HIT</span>
            @elseif($t->status === 'closed_sl')
              <span class="pill pill-sell" style="font-size: 10px;">SL HIT</span>
            @elseif($t->status === 'closed_manual')
              <span class="pill" style="background: rgba(107,114,128,0.15); color: var(--text-muted); font-size: 10px;">MANUAL</span>
            @else
              <span class="pill" style="background: rgba(107,114,128,0.15); color: var(--text-muted); font-size: 10px;">{{ strtoupper(str_replace('closed_', '', $t->status)) }}</span>
            @endif
          </td>
          <td class="num {{ ($t->floating_pnl_usc ?? 0) >= 0 ? 't-buy' : 't-sell' }}" style="text-align: right;">
            {{ ($t->floating_pnl_usc ?? 0) >= 0 ? '+' : '' }}{{ number_format($t->floating_pnl_usc ?? 0) }}
          </td>
          <td class="num t-warn" style="text-align: right;">−{{ number_format($t->fee_usc ?? 0) }}</td>
          <td class="num {{ ($t->net_pnl_usc ?? 0) >= 0 ? 't-buy' : 't-sell' }}" style="text-align: right; font-weight: 600;">
            {{ ($t->net_pnl_usc ?? 0) >= 0 ? '+' : '' }}{{ number_format($t->net_pnl_usc ?? 0) }}
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>

@endsection
