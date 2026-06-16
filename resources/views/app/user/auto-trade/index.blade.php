@extends('app.layouts.authenticated')
@section('title', 'Auto-Trade')
@section('page-title', 'Auto-Trade')

@section('content')

{{-- STATUS BANNER WITH TOGGLE --}}
<div class="card" style="margin-bottom: 18px; padding: 0;">
  <div style="padding: 22px; background: {{ $stats['enabled'] ? 'linear-gradient(135deg, rgba(45,157,107,0.08) 0%, var(--bg-card) 100%)' : 'var(--bg-card)' }}; border-radius: 10px;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
      <div style="display: flex; gap: 16px; align-items: center;">
        <div style="width: 56px; height: 56px; border-radius: 50%; background: {{ $stats['enabled'] ? 'var(--success-soft)' : 'var(--bg)' }}; display: flex; align-items: center; justify-content: center;">
          <i class="ti ti-robot" style="font-size: 26px; color: {{ $stats['enabled'] ? 'var(--success-bright)' : 'var(--text-muted)' }};"></i>
        </div>
        <div>
          <h2 style="font-family: 'Fraunces', Georgia, serif; font-size: 22px; color: var(--text); font-weight: 500;">Auto-Trade Status</h2>
          @if($stats['enabled'])
            <div class="num-sm t-buy" style="margin-top: 4px;">
              <span class="live-dot"></span> Active · Following admin signals
            </div>
          @else
            <div class="num-sm t-muted" style="margin-top: 4px;">
              Disabled · Manual trading only
            </div>
          @endif
        </div>
      </div>
      <form method="POST" action="{{ route('app.user.auto-trade.toggle') }}">
        @csrf
        <input type="hidden" name="enabled" value="{{ $stats['enabled'] ? '0' : '1' }}">
        @if($stats['enabled'])
        <button type="submit" onclick="return confirm('Disable auto-trade?')" class="btn btn-outline" style="padding: 10px 22px; color: var(--error-bright); border-color: var(--error);">
          <i class="ti ti-power"></i> Turn OFF
        </button>
        @else
        <button type="submit" class="btn" style="padding: 10px 22px; background: var(--success);">
          <i class="ti ti-power"></i> Turn ON
        </button>
        @endif
      </form>
    </div>
  </div>
</div>

@if(session('success'))
<div style="padding: 12px 16px; background: rgba(45,157,107,0.1); border: 1px solid var(--success); border-radius: 6px; margin-bottom: 16px; color: var(--success-bright); font-size: 13px;">
  <i class="ti ti-check"></i> {{ session('success') }}
</div>
@endif

{{-- STATS GRID --}}
<div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 14px; margin-bottom: 18px;">
  <div class="stat-card">
    <div class="stat-label">total auto trades</div>
    <div class="stat-value">{{ $stats['total_auto_trades'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">executed</div>
    <div class="stat-value t-buy">{{ $stats['executed'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">pending</div>
    <div class="stat-value t-warn">{{ $stats['pending'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">rejected</div>
    <div class="stat-value t-sell">{{ $stats['rejected'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">auto P&L</div>
    <div class="stat-value {{ $autoTradePnl >= 0 ? 't-buy' : 't-sell' }}">{{ $autoTradePnl >= 0 ? '+' : '' }}{{ number_format($autoTradePnl) }}</div>
    <div class="stat-extra">USC</div>
  </div>
</div>

{{-- INLINE CONFIGURATION --}}
<div class="card" style="margin-bottom: 18px; padding: 0;">
  <div class="card-header">
    <span class="card-title">Configuration</span>
    <span class="num-xs t-muted">Adjust auto-trade behavior</span>
  </div>
  
  <form method="POST" action="{{ route('app.user.auto-trade.settings') }}" style="padding: 18px;">
    @csrf
    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
      <div>
        <label class="form-label">Lot Size per Trade</label>
        <input type="number" name="auto_trade_lot_size" class="form-input" step="0.01" min="0.01" max="1.00" value="{{ $settings->auto_trade_lot_size ?? 0.01 }}" required>
        <small style="color: var(--text-muted); font-size: 11px;">Min 0.01 · Max 1.00 · Each signal will use this</small>
      </div>
      <div>
        <label class="form-label">Min Signal Confidence (%)</label>
        <input type="number" name="min_signal_confidence" class="form-input" min="50" max="100" value="{{ $settings->min_signal_confidence ?? 70 }}" required>
        <small style="color: var(--text-muted); font-size: 11px;">Only auto-trade signals above this confidence</small>
      </div>
      <div>
        <label class="form-label">Max Daily Loss (USC)</label>
        <input type="number" name="max_daily_loss_usc" class="form-input" step="1000" min="10000" value="{{ $settings->max_daily_loss_usc ?? 100000 }}" required>
        <small style="color: var(--text-muted); font-size: 11px;">Stop trading if today's loss exceeds this</small>
      </div>
      <div>
        <label class="form-label">Max Per Single Trade (USC)</label>
        <input type="number" name="max_single_trade_usc" class="form-input" step="1000" min="1000" value="{{ $settings->max_single_trade_usc ?? 50000 }}" required>
        <small style="color: var(--text-muted); font-size: 11px;">Reject trades risking more than this</small>
      </div>
      <div>
        <label class="form-label">Max Trades per Day</label>
        <input type="number" name="max_trades_per_day" class="form-input" min="1" max="100" value="{{ $settings->max_trades_per_day ?? 10 }}" required>
        <small style="color: var(--text-muted); font-size: 11px;">Auto-stop after this many daily trades</small>
      </div>
    </div>
    <button type="submit" class="form-button" style="margin-top: 14px;">
      <i class="ti ti-device-floppy"></i> Save Configuration
    </button>
  </form>
</div>

{{-- HOW IT WORKS (only if disabled) --}}
@if(!$stats['enabled'])
<div class="card" style="margin-bottom: 18px; background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
  <h3>How Auto-Trade Works</h3>
  <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-top: 16px;">
    <div>
      <div style="font-size: 24px; color: var(--gold); margin-bottom: 6px;"><i class="ti ti-broadcast"></i></div>
      <div class="num num-sm">Admin Signal</div>
      <div class="num-xs t-muted" style="margin-top: 4px;">System generates BUY/SELL signal</div>
    </div>
    <div>
      <div style="font-size: 24px; color: var(--gold); margin-bottom: 6px;"><i class="ti ti-filter"></i></div>
      <div class="num num-sm">Confidence Check</div>
      <div class="num-xs t-muted" style="margin-top: 4px;">Above your threshold? continue</div>
    </div>
    <div>
      <div style="font-size: 24px; color: var(--gold); margin-bottom: 6px;"><i class="ti ti-send"></i></div>
      <div class="num num-sm">Auto Order</div>
      <div class="num-xs t-muted" style="margin-top: 4px;">Order placed with your lot size</div>
    </div>
    <div>
      <div style="font-size: 24px; color: var(--gold); margin-bottom: 6px;"><i class="ti ti-shield-check"></i></div>
      <div class="num num-sm">Admin Reviews</div>
      <div class="num-xs t-muted" style="margin-top: 4px;">Final approval before MT5 execution</div>
    </div>
  </div>
</div>
@endif

{{-- AUTO ORDERS LOG --}}
<div class="card" style="padding: 0;">
  <div class="card-header">
    <span class="card-title">Auto-Trade History</span>
    <span class="num-xs t-muted">{{ count($autoOrders) }} orders</span>
  </div>
  
  @if(count($autoOrders) === 0)
    <div style="padding: 60px 20px; text-align: center;">
      <i class="ti ti-history" style="font-size: 48px; color: var(--text-faint);"></i>
      <p style="margin-top: 12px; color: var(--text-muted); font-size: 13px;">No auto-trade history</p>
      <p style="margin-top: 4px; color: var(--text-faint); font-size: 11px;">Orders will appear when system distributes signals</p>
    </div>
  @else
  <div style="overflow-x: auto;">
    <table>
      <thead>
        <tr>
          <th>When</th>
          <th>Direction</th>
          <th>Lot</th>
          <th>Entry</th>
          <th>SL → TP</th>
          <th>Status</th>
          <th>Source</th>
        </tr>
      </thead>
      <tbody>
        @foreach($autoOrders as $order)
        @php $meta = json_decode($order->metadata, true) ?? []; @endphp
        <tr>
          <td class="num num-xs t-muted">{{ \Carbon\Carbon::parse($order->created_at)->diffForHumans() }}</td>
          <td><span class="pill {{ $order->order_type === 'buy' ? 'pill-buy' : 'pill-sell' }}">{{ strtoupper($order->order_type) }}</span></td>
          <td class="num">{{ $order->lot_size }}</td>
          <td class="num">${{ number_format($order->entry_price ?? 0, 2) }}</td>
          <td class="num num-xs"><span class="t-sell">{{ $order->sl_price ? '$' . number_format($order->sl_price, 2) : '—' }}</span> / <span class="t-buy">{{ $order->tp_price ? '$' . number_format($order->tp_price, 2) : '—' }}</span></td>
          <td>
            @if($order->approval_status === 'rejected')
              <span class="pill pill-sell">REJECTED</span>
            @elseif($order->status === 'executed')
              <span class="pill pill-buy">EXECUTED</span>
            @elseif($order->approval_status === 'pending')
              <span class="pill pill-warn">PENDING</span>
            @else
              <span class="pill" style="background: rgba(107,114,128,0.15); color: var(--text-muted);">{{ strtoupper($order->status) }}</span>
            @endif
          </td>
          <td class="num-xs t-muted">
            @if(isset($meta['signal_id']))
              #{{ $meta['signal_id'] }} · {{ $meta['signal_confidence'] ?? 0 }}%
            @else
              —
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
