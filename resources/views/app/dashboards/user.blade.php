@extends('app.layouts.authenticated')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')

{{-- ═══════════════ WELCOME + KEY METRICS ═══════════════ --}}
<div style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 18px; margin-bottom: 18px;">
  
  {{-- WELCOME CARD --}}
  <div class="card" style="padding: 0; background: linear-gradient(135deg, var(--bg-card) 0%, rgba(196,174,124,0.08) 100%); border: 1px solid var(--gold-border);">
    <div style="padding: 24px 28px;">
      <div style="display: flex; justify-content: space-between; align-items: start;">
        <div>
          <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.18em;">welcome back</div>
          <h1 style="font-family: 'Fraunces', Georgia, serif; font-size: 32px; font-weight: 400; letter-spacing: -0.025em; margin-top: 6px; color: var(--text);">{{ $user->name }}</h1>
          <div class="num-sm t-muted" style="margin-top: 4px;">{{ now()->format('l, F j · g:i A') }} IST</div>
        </div>
        @if($currentPrice && (time() - strtotime($currentPrice->received_at)) < 300)
        <div style="text-align: right;">
          <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">XAUUSD Live</div>
          <div style="font-family: 'Geist Mono', monospace; font-size: 32px; color: var(--gold-bright); margin-top: 2px;">${{ number_format($currentPrice->ask, 2) }}</div>
          <div class="num-xs t-muted">
            <span class="live-dot"></span> Streaming
          </div>
        </div>
        @endif
      </div>
    </div>
  </div>

  {{-- BALANCE QUICK CARD --}}
  <div class="card" style="padding: 0;">
    <div class="card-header">
      <span class="card-title">Wallet</span>
      <a href="{{ route('app.user.balance') }}" class="num-xs t-gold" style="text-decoration: none;">Details →</a>
    </div>
    <div style="padding: 16px 18px;">
      <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">total balance</div>
      <div style="font-family: 'Geist Mono', monospace; font-size: 30px; color: var(--gold-bright); margin-top: 4px;">{{ number_format($wallet->balance_usc ?? 0) }}</div>
      <div class="num-xs t-muted">USC · ≈ ${{ number_format(($wallet->balance_usc ?? 0) / 100, 2) }}</div>
      
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border-soft);">
        <div>
          <div class="num-xs t-muted">available</div>
          <div class="num num-md t-buy">{{ number_format(($wallet->balance_usc ?? 0) - ($wallet->locked_usc ?? 0)) }}</div>
        </div>
        <div>
          <div class="num-xs t-muted">floating</div>
          <div class="num num-md {{ $floatingPnl >= 0 ? 't-buy' : 't-sell' }}">{{ $floatingPnl >= 0 ? '+' : '' }}{{ number_format($floatingPnl) }}</div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- ═══════════════ KPI ROW ═══════════════ --}}
<div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 14px; margin-bottom: 18px;">
  <div class="stat-card">
    <div class="stat-label">today P&L</div>
    <div class="stat-value {{ $todayPnl >= 0 ? 't-buy' : 't-sell' }}">{{ $todayPnl >= 0 ? '+' : '' }}{{ number_format($todayPnl) }}</div>
    <div class="stat-extra">USC · {{ $todayTrades }} trades</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">open positions</div>
    <div class="stat-value">{{ $openTrades->count() }}</div>
    <div class="stat-extra">active</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">win rate</div>
    <div class="stat-value {{ $winRate >= 60 ? 't-buy' : ($winRate >= 40 ? 't-warn' : 't-sell') }}">{{ $winRate }}%</div>
    <div class="stat-extra">{{ $wins }}W / {{ $totalTrades }} total</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">auto-trade</div>
    <div class="stat-value {{ $settings && $settings->auto_trade_enabled ? 't-buy' : 't-muted' }}">
      {{ $settings && $settings->auto_trade_enabled ? 'ON' : 'OFF' }}
    </div>
    <div class="stat-extra">{{ $settings && $settings->auto_trade_enabled ? 'following signals' : 'manual mode' }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">signals today</div>
    <div class="stat-value t-gold">{{ $todaySignals }}</div>
    <div class="stat-extra">system generated</div>
  </div>
</div>

{{-- ═══════════════ QUICK ACTIONS ═══════════════ --}}
<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 18px;">
  <a href="{{ route('app.user.trade.dashboard') }}" style="text-decoration: none; padding: 18px; background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 10px; transition: all 150ms; display: flex; align-items: center; gap: 14px;" onmouseover="this.style.borderColor='var(--gold-border)'; this.style.background='var(--gold-soft)';" onmouseout="this.style.borderColor='var(--border-soft)'; this.style.background='var(--bg-card)';">
    <div style="width: 44px; height: 44px; border-radius: 8px; background: var(--gold-soft); display: flex; align-items: center; justify-content: center;">
      <i class="ti ti-chart-candle" style="font-size: 22px; color: var(--gold-bright);"></i>
    </div>
    <div>
      <div style="font-weight: 500; color: var(--text);">Place Trade</div>
      <div class="num-xs t-muted">Manual order entry</div>
    </div>
  </a>
  
  <a href="{{ route('app.user.signals') }}" style="text-decoration: none; padding: 18px; background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 10px; transition: all 150ms; display: flex; align-items: center; gap: 14px;" onmouseover="this.style.borderColor='var(--gold-border)';" onmouseout="this.style.borderColor='var(--border-soft)';">
    <div style="width: 44px; height: 44px; border-radius: 8px; background: rgba(45,157,107,0.12); display: flex; align-items: center; justify-content: center;">
      <i class="ti ti-broadcast" style="font-size: 22px; color: var(--success-bright);"></i>
    </div>
    <div>
      <div style="font-weight: 500; color: var(--text);">View Signals</div>
      <div class="num-xs t-muted">{{ $todaySignals }} today</div>
    </div>
  </a>
  
  <a href="{{ route('app.user.auto-trade') }}" style="text-decoration: none; padding: 18px; background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 10px; transition: all 150ms; display: flex; align-items: center; gap: 14px;" onmouseover="this.style.borderColor='var(--gold-border)';" onmouseout="this.style.borderColor='var(--border-soft)';">
    <div style="width: 44px; height: 44px; border-radius: 8px; background: rgba(96,165,250,0.12); display: flex; align-items: center; justify-content: center;">
      <i class="ti ti-robot" style="font-size: 22px; color: #60A5FA;"></i>
    </div>
    <div>
      <div style="font-weight: 500; color: var(--text);">Auto-Trade</div>
      <div class="num-xs t-muted">{{ $settings && $settings->auto_trade_enabled ? 'Currently ON' : 'Currently OFF' }}</div>
    </div>
  </a>
  
  <a href="{{ route('app.user.journal') }}" style="text-decoration: none; padding: 18px; background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 10px; transition: all 150ms; display: flex; align-items: center; gap: 14px;" onmouseover="this.style.borderColor='var(--gold-border)';" onmouseout="this.style.borderColor='var(--border-soft)';">
    <div style="width: 44px; height: 44px; border-radius: 8px; background: rgba(139,127,224,0.12); display: flex; align-items: center; justify-content: center;">
      <i class="ti ti-notebook" style="font-size: 22px; color: #8B7FE0;"></i>
    </div>
    <div>
      <div style="font-weight: 500; color: var(--text);">Journal</div>
      <div class="num-xs t-muted">Track thoughts</div>
    </div>
  </a>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 18px;">

  {{-- OPEN POSITIONS --}}
  <div class="card" style="padding: 0;">
    <div class="card-header">
      <span class="card-title">Open Positions</span>
      @if($openTrades->count() > 0)
      <a href="{{ route('app.user.trade.dashboard') }}" class="num-xs t-gold" style="text-decoration: none;">View All →</a>
      @endif
    </div>
    
    @if($openTrades->count() === 0)
      <div style="padding: 50px 20px; text-align: center;">
        <i class="ti ti-chart-line-off" style="font-size: 40px; color: var(--text-faint);"></i>
        <p style="margin-top: 10px; color: var(--text-muted); font-size: 13px;">No open positions</p>
        <a href="{{ route('app.user.trade.dashboard') }}" class="btn" style="margin-top: 12px; padding: 8px 18px; font-size: 12px; text-decoration: none; display: inline-flex;">
          <i class="ti ti-plus"></i> Place First Trade
        </a>
      </div>
    @else
    <div style="overflow-x: auto;">
      <table>
        <thead>
          <tr>
            <th>Direction</th>
            <th>Lot</th>
            <th>Entry</th>
            <th>Current</th>
            <th style="text-align: right;">P&L</th>
          </tr>
        </thead>
        <tbody>
          @foreach($openTrades->take(5) as $t)
          <tr>
            <td><span class="pill {{ $t->trade_type === 'buy' ? 'pill-buy' : 'pill-sell' }}">{{ strtoupper($t->trade_type) }}</span></td>
            <td class="num">{{ $t->lot_size }}</td>
            <td class="num">${{ number_format($t->entry_price, 2) }}</td>
            <td class="num">${{ number_format($t->current_price ?? 0, 2) }}</td>
            <td class="num {{ $t->floating_pnl_usc >= 0 ? 't-buy' : 't-sell' }}" style="text-align: right; font-weight: 600;">
              {{ $t->floating_pnl_usc >= 0 ? '+' : '' }}{{ number_format($t->floating_pnl_usc) }}
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </div>

  {{-- RECENT ACTIVITY --}}
  <div class="card" style="padding: 0;">
    <div class="card-header">
      <span class="card-title">Recent Trades</span>
      <a href="{{ route('app.user.trade-history') }}" class="num-xs t-gold" style="text-decoration: none;">All History →</a>
    </div>
    
    @if($recentTrades->count() === 0)
      <div style="padding: 50px 20px; text-align: center;">
        <i class="ti ti-history" style="font-size: 40px; color: var(--text-faint);"></i>
        <p style="margin-top: 10px; color: var(--text-muted); font-size: 13px;">No trade history yet</p>
      </div>
    @else
    <div style="overflow-x: auto;">
      <table>
        <thead>
          <tr>
            <th>Time</th>
            <th>Direction</th>
            <th>Result</th>
            <th style="text-align: right;">Net P&L</th>
          </tr>
        </thead>
        <tbody>
          @foreach($recentTrades as $t)
          <tr>
            <td class="num num-xs t-muted">{{ \Carbon\Carbon::parse($t->closed_at)->diffForHumans() }}</td>
            <td><span class="pill {{ $t->trade_type === 'buy' ? 'pill-buy' : 'pill-sell' }}">{{ strtoupper($t->trade_type) }}</span></td>
            <td>
              @if($t->status === 'closed_tp')
                <span class="pill pill-buy" style="font-size: 10px;">TP HIT</span>
              @elseif($t->status === 'closed_sl')
                <span class="pill pill-sell" style="font-size: 10px;">SL HIT</span>
              @else
                <span class="pill" style="background: rgba(107,114,128,0.15); color: var(--text-muted); font-size: 10px;">CLOSED</span>
              @endif
            </td>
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
</div>

{{-- ═══════════════ NOTIFICATIONS ALERT ═══════════════ --}}
@if($unreadNotifications > 0)
<a href="{{ route('app.user.notifications') }}" style="text-decoration: none; display: block; margin-top: 18px;">
  <div class="card" style="background: rgba(245,158,11,0.05); border: 1px solid var(--warning); padding: 14px 18px; display: flex; justify-content: space-between; align-items: center;">
    <div style="display: flex; align-items: center; gap: 12px;">
      <i class="ti ti-bell" style="font-size: 22px; color: var(--warning);"></i>
      <div>
        <div class="num num-sm" style="color: var(--text);">{{ $unreadNotifications }} unread notification{{ $unreadNotifications > 1 ? 's' : '' }}</div>
        <div class="num-xs t-muted">Click to view all</div>
      </div>
    </div>
    <i class="ti ti-chevron-right" style="color: var(--warning);"></i>
  </div>
</a>
@endif

@endsection
