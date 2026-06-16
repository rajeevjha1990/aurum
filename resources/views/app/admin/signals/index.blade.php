@extends('app.layouts.authenticated')
@section('title', 'Signal Intelligence')
@section('page-title', 'Signal Intelligence')

@section('content')

<style>
.si-card { background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 12px; padding: 22px; }
.si-card-dark { background: linear-gradient(135deg, #0f0f0f 0%, rgba(196,174,124,0.04) 100%); border: 1px solid var(--gold-border); }
.si-stat { padding: 14px 18px; background: rgba(0,0,0,0.25); border-radius: 8px; border: 1px solid rgba(255,255,255,0.04); }
.si-stat-label { font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; }
.si-stat-value { font-family: 'Geist Mono', monospace; font-weight: 500; margin-top: 4px; line-height: 1; }
.si-pill { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 999px; font-size: 10px; font-weight: 600; letter-spacing: 0.04em; font-family: 'Geist Mono', monospace; }
.si-pill-buy { background: rgba(45,157,107,0.12); color: #2D9D6B; border: 1px solid rgba(45,157,107,0.25); }
.si-pill-sell { background: rgba(208,69,69,0.12); color: #D04545; border: 1px solid rgba(208,69,69,0.25); }
.si-pill-warn { background: rgba(245,158,11,0.12); color: #F59E0B; border: 1px solid rgba(245,158,11,0.25); }
.si-pill-muted { background: rgba(107,114,128,0.10); color: #888; border: 1px solid rgba(107,114,128,0.20); }
.si-gauge { position: relative; width: 110px; height: 110px; }
.si-gauge svg { transform: rotate(-90deg); }
.si-gauge-text { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; flex-direction: column; }
.si-progress { height: 6px; background: rgba(255,255,255,0.05); border-radius: 999px; overflow: hidden; }
.si-progress-fill { height: 100%; border-radius: 999px; transition: width 300ms; }
.si-tf-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 10px; border-radius: 6px; background: rgba(0,0,0,0.2); margin-bottom: 4px; font-family: 'Geist Mono', monospace; font-size: 11px; }
.si-tf-bullish { border-left: 2px solid #2D9D6B; }
.si-tf-bearish { border-left: 2px solid #D04545; }
.si-tf-neutral { border-left: 2px solid #6E695D; }
.si-tf-unavail { border-left: 2px solid #2a2a2a; opacity: 0.6; }
.si-action-btn { padding: 6px 14px; font-size: 11px; font-weight: 600; border-radius: 6px; border: 1px solid var(--border-soft); background: transparent; color: var(--text-muted); cursor: pointer; transition: all 150ms; font-family: 'Geist Mono', monospace; }
.si-action-btn:hover { color: var(--gold-bright); border-color: var(--gold-border); background: var(--gold-soft); }
.si-row { transition: background 150ms; }
.si-row:hover { background: rgba(196,174,124,0.03); }
.si-layer-card { padding: 18px; background: rgba(0,0,0,0.3); border-radius: 10px; }
.si-conf-bar { width: 100%; height: 4px; background: rgba(255,255,255,0.04); border-radius: 999px; overflow: hidden; }
.si-conf-fill { height: 100%; transition: width 400ms; }
</style>

{{-- ═══════════════ TOP HERO ═══════════════ --}}
<div style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 18px; margin-bottom: 22px;">
  
  {{-- LIVE MARKET CARD --}}
  <div class="si-card si-card-dark">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 20px;">
      <div>
        <div style="font-family: 'Fraunces', Georgia, serif; font-size: 30px; font-weight: 400; letter-spacing: -0.02em; color: #fff; line-height: 1;">XAUUSD</div>
        <div style="font-size: 11px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; margin-top: 6px;">gold spot · live market</div>
      </div>
      
      @if($latestTick)
      <div style="text-align: right;">
        <div style="font-family: 'Geist Mono', monospace; font-size: 42px; color: var(--gold-bright); line-height: 1; letter-spacing: -0.025em;">${{ number_format($latestTick->ask, 2) }}</div>
        <div style="display: inline-flex; align-items: center; gap: 6px; margin-top: 6px; font-size: 10px; color: #888; font-family: 'Geist Mono', monospace; text-transform: uppercase; letter-spacing: 0.14em;">
          <span class="live-dot"></span> {{ \Carbon\Carbon::parse($latestTick->tick_time)->diffForHumans() }}
        </div>
      </div>
      @endif
    </div>
    
    @if($indicators)
    @php $rsi = $indicators['rsi_14'] ?? 50; @endphp
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 22px;">
      <div class="si-stat">
        <div class="si-stat-label">EMA 20</div>
        <div class="si-stat-value" style="font-size: 16px; color: #fff;">${{ number_format($indicators['ema_20'] ?? 0, 2) }}</div>
        <div class="si-progress" style="margin-top: 8px;"><div class="si-progress-fill" style="width: 80%; background: var(--gold-bright);"></div></div>
      </div>
      <div class="si-stat">
        <div class="si-stat-label">EMA 50</div>
        <div class="si-stat-value" style="font-size: 16px; color: #fff;">${{ number_format($indicators['ema_50'] ?? 0, 2) }}</div>
        <div class="si-progress" style="margin-top: 8px;"><div class="si-progress-fill" style="width: 80%; background: #6E695D;"></div></div>
      </div>
      <div class="si-stat">
        <div class="si-stat-label">RSI 14</div>
        <div class="si-stat-value" style="font-size: 16px; color: {{ $rsi > 70 ? '#D04545' : ($rsi < 30 ? '#2D9D6B' : '#fff') }};">{{ number_format($rsi, 1) }}</div>
        <div class="si-progress" style="margin-top: 8px;"><div class="si-progress-fill" style="width: {{ $rsi }}%; background: {{ $rsi > 70 ? '#D04545' : ($rsi < 30 ? '#2D9D6B' : 'var(--gold-bright)') }};"></div></div>
      </div>
      <div class="si-stat">
        <div class="si-stat-label">ATR 14</div>
        <div class="si-stat-value" style="font-size: 16px; color: #fff;">${{ number_format($indicators['atr_14'] ?? 0, 2) }}</div>
        <div class="si-progress" style="margin-top: 8px;"><div class="si-progress-fill" style="width: 60%; background: #60A5FA;"></div></div>
      </div>
    </div>
    @endif
  </div>

  {{-- INTELLIGENCE STATUS CARD --}}
  <div class="si-card">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 18px;">
      <div>
        <div style="font-family: 'Fraunces', Georgia, serif; font-size: 20px; color: #fff;">Intelligence</div>
        <div style="font-size: 11px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.16em; margin-top: 4px;">5-layer · auto on M15 close</div>
      </div>
      <form method="POST" action="{{ route('app.admin.signals.generate') }}">
        @csrf
        <button type="submit" style="padding: 8px 16px; font-size: 11px; font-weight: 600; font-family: 'Geist Mono', monospace; background: var(--gold-bright); color: #0e0e0e; border: 0; border-radius: 6px; cursor: pointer; letter-spacing: 0.04em; text-transform: uppercase;">
          <i class="ti ti-bolt" style="font-size: 12px;"></i> Run Now
        </button>
      </form>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px;">
      <div class="si-stat" style="text-align: center;">
        <div class="si-stat-label">Total</div>
        <div class="si-stat-value" style="font-size: 24px; color: var(--gold-bright); margin-top: 6px;">{{ $stats['total'] }}</div>
      </div>
      <div class="si-stat" style="text-align: center;">
        <div class="si-stat-label">Pending</div>
        <div class="si-stat-value" style="font-size: 24px; color: var(--warning); margin-top: 6px;">{{ $stats['pending'] }}</div>
      </div>
      <div class="si-stat" style="text-align: center;">
        <div class="si-stat-label">Today</div>
        <div class="si-stat-value" style="font-size: 24px; color: #fff; margin-top: 6px;">{{ $stats['today'] }}</div>
      </div>
      <div class="si-stat" style="text-align: center;">
        <div class="si-stat-label">Done</div>
        <div class="si-stat-value" style="font-size: 24px; color: var(--success-bright); margin-top: 6px;">{{ $stats['executed'] }}</div>
      </div>
    </div>
  </div>
</div>

{{-- ═══════════════ SIGNALS TABLE ═══════════════ --}}
<div class="si-card" style="padding: 0;">
  <div style="padding: 18px 22px; border-bottom: 1px solid var(--border-soft); display: flex; justify-content: space-between; align-items: center;">
    <div style="font-family: 'Fraunces', serif; font-size: 16px; color: #fff;">Recent Signals</div>
    <div style="font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em;">{{ count($recentSignals) }} entries</div>
  </div>

  @if(count($recentSignals) === 0)
    <div style="padding: 80px 20px; text-align: center;">
      <i class="ti ti-broadcast" style="font-size: 56px; color: #333;"></i>
      <div style="margin-top: 14px; font-family: 'Fraunces', serif; font-size: 16px; color: #888;">No signals yet</div>
      <div style="margin-top: 4px; font-size: 11px; color: #555; text-transform: uppercase; letter-spacing: 0.14em;">Auto-generates on M15 candle close</div>
    </div>
  @else
  <div style="overflow-x: auto;">
    <table style="border-collapse: collapse; width: 100%;">
      <thead>
        <tr style="background: rgba(0,0,0,0.2);">
          <th style="padding: 10px 16px; text-align: left; font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; font-weight: 600;">Signal</th>
          <th style="padding: 10px 16px; text-align: left; font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; font-weight: 600;">Side</th>
          <th style="padding: 10px 16px; text-align: center; font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; font-weight: 600;">Setup</th>
          <th style="padding: 10px 16px; text-align: right; font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; font-weight: 600;">Entry</th>
          <th style="padding: 10px 16px; text-align: center; font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; font-weight: 600;">SL → TP</th>
          <th style="padding: 10px 16px; text-align: center; font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; font-weight: 600;">R:R</th>
          <th style="padding: 10px 16px; text-align: center; font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; font-weight: 600;">Confidence</th>
          <th style="padding: 10px 16px; text-align: center; font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; font-weight: 600;">Status</th>
          <th style="padding: 10px 16px; text-align: center; font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; font-weight: 600;">Pattern</th>
          <th style="padding: 10px 16px; text-align: right; font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; font-weight: 600;">When</th>
          <th style="padding: 10px 16px; text-align: right; font-size: 10px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.18em; font-weight: 600;"></th>

        </tr>
      </thead>
      <tbody>
        @foreach($recentSignals as $sig)
        @php $conf = ($sig->confidence ?? 0) * 100; @endphp
        <tr class="si-row" style="border-top: 1px solid rgba(255,255,255,0.03);">
          <td style="padding: 14px 16px; font-family: 'Geist Mono', monospace; font-size: 10px; color: #888;">{{ $sig->signal_id }}</td>
          <td style="padding: 14px 16px;">
            <span class="si-pill {{ $sig->direction === 'BUY' ? 'si-pill-buy' : 'si-pill-sell' }}">
              <i class="ti ti-{{ $sig->direction === 'BUY' ? 'arrow-up-right' : 'arrow-down-right' }}" style="font-size: 11px;"></i>
              {{ $sig->direction }}
            </span>
          </td>
          <td style="padding: 14px 16px; text-align: center;">
            @php
              $st = $sig->setup_type ?? null;
              $stColors = [
                'trend'    => ['#2D9D6B', 'rgba(45,157,107,0.12)'],
                'reversal' => ['#D04545', 'rgba(208,69,69,0.12)'],
                'breakout' => ['#F59E0B', 'rgba(245,158,11,0.12)'],
                'range'    => ['#60A5FA', 'rgba(96,165,250,0.12)'],
              ];
            @endphp
            @if($st && isset($stColors[$st]))
              <span style="display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 9px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: {{ $stColors[$st][0] }}; background: {{ $stColors[$st][1] }};">{{ ucfirst($st) }}</span>
            @else
              <span style="font-size: 9px; color: #555;">—</span>
            @endif
          </td>
          <td style="padding: 14px 16px; text-align: right; font-family: 'Geist Mono', monospace; color: #fff;">${{ number_format($sig->entry_price, 2) }}</td>
          <td style="padding: 14px 16px; text-align: center; font-family: 'Geist Mono', monospace; font-size: 11px;">
            <span style="color: #D04545;">${{ number_format($sig->sl_price, 2) }}</span>
            <span style="color: #444; margin: 0 6px;">→</span>
            <span style="color: #2D9D6B;">${{ number_format($sig->tp_price, 2) }}</span>
          </td>
          <td style="padding: 14px 16px; text-align: center; font-family: 'Geist Mono', monospace; color: var(--gold-bright); font-weight: 600;">1:{{ number_format($sig->rr_ratio, 1) }}</td>
          <td style="padding: 14px 16px; text-align: center;">
            <div style="display: inline-flex; flex-direction: column; align-items: center; gap: 4px;">
              <span style="font-family: 'Geist Mono', monospace; font-weight: 600; font-size: 13px; color: {{ $conf >= 80 ? '#2D9D6B' : ($conf >= 70 ? '#F59E0B' : '#888') }};">{{ round($conf) }}%</span>
              <div style="width: 60px;" class="si-conf-bar">
                <div class="si-conf-fill" style="width: {{ $conf }}%; background: {{ $conf >= 80 ? '#2D9D6B' : ($conf >= 70 ? '#F59E0B' : '#888') }};"></div>
              </div>
            </div>
          </td>
          <td style="padding: 14px 16px; text-align: center;">
            @if(isset($sig->outcome) && $sig->outcome !== 'pending')
              {{-- Final outcome --}}
              @if($sig->outcome === 'tp_hit')
                <span class="si-pill si-pill-buy">🎯 TP HIT</span>
              @elseif($sig->outcome === 'sl_hit')
                <span class="si-pill si-pill-sell">🛑 SL HIT</span>
              @elseif($sig->outcome === 'expired_in_profit')
                <span class="si-pill si-pill-buy">+ EXPIRED</span>
              @elseif($sig->outcome === 'expired_in_loss')
                <span class="si-pill si-pill-sell">− EXPIRED</span>
              @else
                <span class="si-pill si-pill-muted">{{ strtoupper(str_replace('_', ' ', $sig->outcome)) }}</span>
              @endif
              @if(($sig->actual_pnl_usc ?? 0) != 0)
                <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: {{ $sig->actual_pnl_usc > 0 ? '#2D9D6B' : '#D04545' }}; margin-top: 3px;">{{ $sig->actual_pnl_usc > 0 ? '+' : '' }}{{ $sig->actual_pnl_usc }} USC</div>
              @endif
            @elseif(isset($sig->is_active) && $sig->is_active)
              {{-- Live signal --}}
              <span class="si-pill si-pill-warn"><span class="live-dot"></span> LIVE</span>
              <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #F59E0B; margin-top: 3px;">{{ round($sig->mins_remaining) }}m left</div>
            @else
              <span class="si-pill si-pill-muted">EXPIRED</span>
            @endif
          </td>
          <td style="padding: 14px 16px; text-align: center;">
            @if(isset($sig->pattern_stats) && $sig->pattern_stats)
              @php $ps = $sig->pattern_stats; @endphp
              <div style="display: inline-flex; flex-direction: column; align-items: center; gap: 3px;">
                <span style="font-family: 'Geist Mono', monospace; font-weight: 600; font-size: 12px; color: {{ $ps->win_rate >= 60 ? '#2D9D6B' : ($ps->win_rate >= 40 ? '#F59E0B' : '#D04545') }};">
                  {{ round($ps->win_rate) }}%
                </span>
                <span style="font-size: 9px; color: #6E695D; font-family: 'Geist Mono', monospace;">{{ $ps->wins }}W/{{ $ps->losses }}L · {{ $ps->total_occurrences }}n</span>
              </div>
            @else
              <span style="font-size: 10px; color: #555; font-family: 'Geist Mono', monospace;">NEW</span>
            @endif
          </td>
          <td style="padding: 14px 16px; text-align: right; font-family: 'Geist Mono', monospace; font-size: 10px; color: #888;">{{ \Carbon\Carbon::parse($sig->created_at)->diffForHumans() }}</td>
          <td style="padding: 14px 16px; text-align: right;">
            <button onclick="showBreakdown({{ $sig->id }})" class="si-action-btn">
              <i class="ti ti-chevron-down" id="ico-{{ $sig->id }}"></i> Detail
            </button>
          </td>
        </tr>
        <tr id="breakdown-{{ $sig->id }}" style="display: none;">
          <td colspan="11" style="padding: 0; background: rgba(196,174,124,0.02);">
            <div style="padding: 26px;">
              @php
                $ctx = json_decode($sig->market_context ?? '{}', true);
                $dir = $ctx['direction_analysis'] ?? null;
                $entry = $ctx['entry_analysis'] ?? null;
                $targets = $ctx['targets_analysis'] ?? null;
                $val = $ctx['validation'] ?? null;
                $confidence = round($conf);
              @endphp

              {{-- BIG CONFIDENCE GAUGE --}}
              <div style="display: grid; grid-template-columns: auto 1fr; gap: 30px; align-items: center; margin-bottom: 24px; padding: 20px; background: rgba(0,0,0,0.3); border-radius: 10px;">
                <div class="si-gauge">
                  <svg width="110" height="110">
                    <circle cx="55" cy="55" r="48" stroke="rgba(255,255,255,0.05)" stroke-width="6" fill="none"/>
                    <circle cx="55" cy="55" r="48" stroke="{{ $confidence >= 80 ? '#2D9D6B' : ($confidence >= 70 ? '#F59E0B' : '#888') }}" stroke-width="6" fill="none" stroke-dasharray="{{ $confidence * 3.01 }} 301" stroke-linecap="round"/>
                  </svg>
                  <div class="si-gauge-text">
                    <div style="font-family: 'Geist Mono', monospace; font-size: 24px; font-weight: 500; color: {{ $confidence >= 80 ? '#2D9D6B' : ($confidence >= 70 ? '#F59E0B' : '#888') }};">{{ $confidence }}%</div>
                    <div style="font-size: 9px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.16em;">Confidence</div>
                  </div>
                </div>
                <div>
                  <div style="font-family: 'Fraunces', serif; font-size: 18px; color: #fff; margin-bottom: 4px;">Signal Analysis</div>
                  <div style="font-size: 11px; color: #888; line-height: 1.6;">5-layer intelligence system evaluated this signal. Weighted average across direction, entry timing, target levels, and validation checks produced {{ $confidence }}% confidence.</div>
                </div>
              </div>

              {{-- TRADE GUIDANCE PANEL --}}
              <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; margin-bottom: 20px;">
                <div style="padding: 16px; background: rgba(245,158,11,0.06); border: 1px solid rgba(245,158,11,0.2); border-radius: 10px;">
                  <div style="font-size: 10px; color: #F59E0B; text-transform: uppercase; letter-spacing: 0.16em;"><i class="ti ti-login"></i> Entry Window</div>
                  @if($sig->entry_valid_until)
                    <div style="font-family: 'Geist Mono', monospace; font-size: 16px; color: #fff; margin-top: 6px;">{{ \Carbon\Carbon::parse($sig->entry_valid_until)->format('H:i:s') }}</div>
                    @if($sig->entry_open)
                      <div style="font-size: 11px; color: #2D9D6B; margin-top: 2px;"><span class="live-dot"></span> {{ round($sig->entry_mins_left) }} min left to enter</div>
                    @else
                      <div style="font-size: 11px; color: #D04545; margin-top: 2px;">✗ Entry window closed</div>
                    @endif
                  @else
                    <div style="font-size: 12px; color: #888; margin-top: 6px;">Not set</div>
                  @endif
                </div>

                <div style="padding: 16px; background: rgba(96,165,250,0.06); border: 1px solid rgba(96,165,250,0.2); border-radius: 10px;">
                  <div style="font-size: 10px; color: #60A5FA; text-transform: uppercase; letter-spacing: 0.16em;"><i class="ti ti-logout"></i> Exit By</div>
                  @if($sig->exit_recommended_by)
                    <div style="font-family: 'Geist Mono', monospace; font-size: 16px; color: #fff; margin-top: 6px;">{{ \Carbon\Carbon::parse($sig->exit_recommended_by)->format('H:i:s') }}</div>
                    <div style="font-size: 11px; color: #888; margin-top: 2px;">Hold max until · or TP/SL hit</div>
                  @else
                    <div style="font-size: 12px; color: #888; margin-top: 6px;">Not set</div>
                  @endif
                </div>

                <div style="padding: 16px; background: rgba(196,174,124,0.06); border: 1px solid var(--gold-border); border-radius: 10px;">
                  <div style="font-size: 10px; color: var(--gold-bright); text-transform: uppercase; letter-spacing: 0.16em;"><i class="ti ti-bulb"></i> Guidance</div>
                  <div style="font-size: 12px; color: #ddd; margin-top: 6px; line-height: 1.5;">{{ $sig->guidance ?? 'No guidance available' }}</div>
                </div>
              </div>

              <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">

                {{-- LAYER 1 --}}
                <div class="si-layer-card" style="border-left: 3px solid var(--gold-bright);">
                  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <div>
                      <div style="font-family: 'Fraunces', serif; font-size: 14px; color: var(--gold-bright);"><i class="ti ti-compass"></i> Layer 1 · Direction</div>
                      <div style="font-size: 10px; color: #6E695D; margin-top: 2px;">Multi-timeframe alignment</div>
                    </div>
                    @if($dir)
                    <div style="text-align: right;">
                      <div style="font-family: 'Geist Mono', monospace; font-size: 22px; color: {{ ($dir['score'] ?? 0) >= 70 ? '#2D9D6B' : 'var(--warning)' }}; line-height: 1;">{{ round($dir['score'] ?? 0) }}</div>
                      <div style="font-size: 9px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.14em;">Score</div>
                    </div>
                    @endif
                  </div>
                  @if($dir)
                  <div>
                    @foreach(($dir['timeframes'] ?? []) as $tf => $tfData)
                      @php
                        $trendCls = isset($tfData['available']) && $tfData['available']
                          ? ('si-tf-' . strtolower($tfData['trend'] ?? 'neutral'))
                          : 'si-tf-unavail';
                      @endphp
                      <div class="si-tf-row {{ $trendCls }}">
                        <span style="font-weight: 600; color: #fff;">{{ $tf }}</span>
                        @if(isset($tfData['available']) && $tfData['available'])
                          <span style="color: {{ ($tfData['trend'] ?? '') === 'BULLISH' ? '#2D9D6B' : (($tfData['trend'] ?? '') === 'BEARISH' ? '#D04545' : '#888') }};">
                            {{ $tfData['trend'] ?? 'N/A' }} · RSI {{ $tfData['rsi_14'] ?? '?' }}
                          </span>
                        @else
                          <span style="color: #555;">{{ $tfData['candles'] ?? 0 }}/{{ $tfData['required'] ?? 0 }} candles</span>
                        @endif
                      </div>
                    @endforeach
                  </div>
                  @endif
                </div>

                {{-- LAYER 2 --}}
                <div class="si-layer-card" style="border-left: 3px solid #2D9D6B;">
                  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <div>
                      <div style="font-family: 'Fraunces', serif; font-size: 14px; color: #2D9D6B;"><i class="ti ti-target"></i> Layer 2 · Entry</div>
                      <div style="font-size: 10px; color: #6E695D; margin-top: 2px;">Entry timing quality</div>
                    </div>
                    @if($entry)
                    <div style="text-align: right;">
                      <div style="font-family: 'Geist Mono', monospace; font-size: 22px; color: {{ ($entry['score'] ?? 0) >= 70 ? '#2D9D6B' : 'var(--warning)' }}; line-height: 1;">{{ $entry['score'] ?? 0 }}</div>
                      <div style="font-size: 9px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.14em;">Score</div>
                    </div>
                    @endif
                  </div>
                  @if($entry)
                  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px;">
                    <div style="padding: 8px 10px; background: rgba(0,0,0,0.3); border-radius: 6px;">
                      <div style="font-size: 9px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.14em;">ATR distance</div>
                      <div style="font-family: 'Geist Mono', monospace; font-size: 14px; color: #fff; margin-top: 2px;">{{ $entry['atr_multiple'] ?? 0 }}×</div>
                    </div>
                    <div style="padding: 8px 10px; background: rgba(0,0,0,0.3); border-radius: 6px;">
                      <div style="font-size: 9px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.14em;">RSI</div>
                      <div style="font-family: 'Geist Mono', monospace; font-size: 14px; color: #fff; margin-top: 2px;">{{ $entry['rsi'] ?? '?' }}</div>
                    </div>
                  </div>
                  <div>
                    @foreach(($entry['reasons'] ?? []) as $reason)
                      <div style="font-size: 11px; color: #ccc; padding: 4px 0; display: flex; gap: 8px; align-items: center;">
                        <i class="ti ti-check" style="color: #2D9D6B; font-size: 13px;"></i>
                        {{ $reason }}
                      </div>
                    @endforeach
                  </div>
                  @endif
                </div>

                {{-- LAYER 3 --}}
                <div class="si-layer-card" style="border-left: 3px solid #60A5FA;">
                  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <div>
                      <div style="font-family: 'Fraunces', serif; font-size: 14px; color: #60A5FA;"><i class="ti ti-flag"></i> Layer 3 · Targets</div>
                      <div style="font-size: 10px; color: #6E695D; margin-top: 2px;">SL & TP placement</div>
                    </div>
                    @if($targets)
                    <div style="text-align: right;">
                      <div style="font-family: 'Geist Mono', monospace; font-size: 22px; color: #60A5FA; line-height: 1;">1:{{ number_format($targets['rr_ratio'] ?? 0, 1) }}</div>
                      <div style="font-size: 9px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.14em;">Risk:Reward</div>
                    </div>
                    @endif
                  </div>
                  @if($targets)
                  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px;">
                    <div style="padding: 10px; background: rgba(208,69,69,0.06); border-radius: 6px; border: 1px solid rgba(208,69,69,0.18);">
                      <div style="font-size: 9px; color: #D04545; text-transform: uppercase; letter-spacing: 0.14em;">Risk</div>
                      <div style="font-family: 'Geist Mono', monospace; font-size: 16px; color: #D04545; margin-top: 2px;">${{ number_format($targets['risk_dollars'] ?? 0, 2) }}</div>
                    </div>
                    <div style="padding: 10px; background: rgba(45,157,107,0.06); border-radius: 6px; border: 1px solid rgba(45,157,107,0.18);">
                      <div style="font-size: 9px; color: #2D9D6B; text-transform: uppercase; letter-spacing: 0.14em;">Reward</div>
                      <div style="font-family: 'Geist Mono', monospace; font-size: 16px; color: #2D9D6B; margin-top: 2px;">${{ number_format($targets['reward_dollars'] ?? 0, 2) }}</div>
                    </div>
                  </div>
                  <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #888; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.04);">
                    SL: {{ str_replace('_', ' ', $targets['sl_method'] ?? '') }} · TP: {{ str_replace('_', ' ', $targets['tp_method'] ?? '') }}
                  </div>
                  @endif
                </div>

                {{-- LAYER 5 --}}
                <div class="si-layer-card" style="border-left: 3px solid #8B7FE0;">
                  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <div>
                      <div style="font-family: 'Fraunces', serif; font-size: 14px; color: #8B7FE0;"><i class="ti ti-shield-check"></i> Layer 5 · Validation</div>
                      <div style="font-size: 10px; color: #6E695D; margin-top: 2px;">Pre-flight safety checks</div>
                    </div>
                    <i class="ti ti-circle-check" style="font-size: 32px; color: #2D9D6B;"></i>
                  </div>
                  @if($val)
                  <div style="margin-bottom: 12px;">
                    @foreach(($val['checks_passed'] ?? []) as $check)
                      <div style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; margin: 3px 4px 3px 0; background: rgba(45,157,107,0.08); border: 1px solid rgba(45,157,107,0.18); border-radius: 999px; font-size: 10px; color: #2D9D6B; font-family: 'Geist Mono', monospace; text-transform: uppercase; letter-spacing: 0.06em;">
                        <i class="ti ti-check" style="font-size: 12px;"></i> {{ str_replace('_', ' ', $check) }}
                      </div>
                    @endforeach
                  </div>
                  <div style="padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.04); font-size: 11px; color: #888;">
                    All safety checks passed · signal cleared for distribution
                  </div>
                  @endif
                </div>

              </div>

              {{-- PRICE JOURNEY · MFE / MAE --}}
              @if(isset($sig->journey))
              <div style="margin-top: 20px; padding: 20px; background: rgba(0,0,0,0.3); border-radius: 10px;">
                <div style="font-family: 'Fraunces', serif; font-size: 14px; color: var(--gold-bright); margin-bottom: 4px;"><i class="ti ti-route"></i> Price Journey</div>
                <div style="font-size: 10px; color: #6E695D; margin-bottom: 14px;">Entry ke baad price kahan tak gaya</div>
                @if($sig->journey['available'])
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                  <div style="padding: 14px; background: rgba(45,157,107,0.06); border: 1px solid rgba(45,157,107,0.2); border-radius: 8px;">
                    <div style="font-size: 9px; color: #2D9D6B; text-transform: uppercase; letter-spacing: 0.14em;">Max Favourable · MFE</div>
                    <div style="font-family: 'Geist Mono', monospace; font-size: 20px; color: #2D9D6B; margin-top: 4px;">+${{ $sig->journey['mfe_dollars'] }}</div>
                    <div style="font-size: 10px; color: #888; margin-top: 2px;">price {{ $sig->journey['mfe_price'] }} · TP ka {{ $sig->journey['mfe_pct_of_tp'] }}% tak</div>
                  </div>
                  <div style="padding: 14px; background: rgba(208,69,69,0.06); border: 1px solid rgba(208,69,69,0.2); border-radius: 8px;">
                    <div style="font-size: 9px; color: #D04545; text-transform: uppercase; letter-spacing: 0.14em;">Max Adverse · MAE</div>
                    <div style="font-family: 'Geist Mono', monospace; font-size: 20px; color: #D04545; margin-top: 4px;">-${{ $sig->journey['mae_dollars'] }}</div>
                    <div style="font-size: 10px; color: #888; margin-top: 2px;">price {{ $sig->journey['mae_price'] }} · SL ka {{ $sig->journey['mae_pct_of_sl'] }}% tak</div>
                  </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 12px;">
                  <div style="padding: 8px 10px; background: rgba(0,0,0,0.3); border-radius: 6px;">
                    <div style="font-size: 9px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.14em;">TP Hit</div>
                    <div style="font-size: 12px; color: {{ $sig->journey['tp_hit'] ? '#2D9D6B' : '#888' }}; margin-top: 2px;">{{ $sig->journey['tp_hit'] ? 'Yes · ' . \Carbon\Carbon::parse($sig->journey['tp_hit_at'])->format('H:i:s') : 'No' }}</div>
                  </div>
                  <div style="padding: 8px 10px; background: rgba(0,0,0,0.3); border-radius: 6px;">
                    <div style="font-size: 9px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.14em;">SL Hit</div>
                    <div style="font-size: 12px; color: {{ $sig->journey['sl_hit'] ? '#D04545' : '#888' }}; margin-top: 2px;">{{ $sig->journey['sl_hit'] ? 'Yes · ' . \Carbon\Carbon::parse($sig->journey['sl_hit_at'])->format('H:i:s') : 'No' }}</div>
                  </div>
                  <div style="padding: 8px 10px; background: rgba(0,0,0,0.3); border-radius: 6px;">
                    <div style="font-size: 9px; color: #6E695D; text-transform: uppercase; letter-spacing: 0.14em;">Duration</div>
                    <div style="font-size: 12px; color: #fff; margin-top: 2px;">{{ $sig->journey['duration_min'] }} min</div>
                  </div>
                </div>
                <div style="font-size: 10px; color: #555; margin-top: 10px;">{{ $sig->journey['tick_count'] }} ticks analyzed · avg spread {{ $sig->journey['avg_spread'] }} pips</div>
                @else
                <div style="font-size: 12px; color: #888;">{{ $sig->journey['reason'] ?? 'Journey data unavailable' }}</div>
                @endif
              </div>
              @endif

            </div>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>

<script>
function showBreakdown(id) {
  const row = document.getElementById('breakdown-' + id);
  const ico = document.getElementById('ico-' + id);
  if (row.style.display === 'none' || !row.style.display) {
    document.querySelectorAll('[id^="breakdown-"]').forEach(r => r.style.display = 'none');
    document.querySelectorAll('[id^="ico-"]').forEach(i => { i.classList.remove('ti-chevron-up'); i.classList.add('ti-chevron-down'); });
    row.style.display = 'table-row';
    ico.classList.remove('ti-chevron-down');
    ico.classList.add('ti-chevron-up');
  } else {
    row.style.display = 'none';
    ico.classList.remove('ti-chevron-up');
    ico.classList.add('ti-chevron-down');
  }
}
</script>

@endsection