@extends('app.layouts.authenticated')
@section('title', 'Signal Detail')
@section('page-title', 'Signal Analysis')

@section('content')

@php
  $isBuy = $signal->direction === 'BUY';
  $dirColor = $isBuy ? '#2D9D6B' : '#D04545';
  $conf = ($signal->confidence ?? 0) * 100;
  $da = $context['direction_analysis'] ?? null;
  $ea = $context['entry_analysis'] ?? null;
  $ta = $context['targets_analysis'] ?? null;
@endphp

<div style="margin-bottom: 16px;">
  <a href="{{ route('app.admin.signals') }}" style="font-size: 12px; color: var(--text-muted); text-decoration: none;">
    <i class="ti ti-arrow-left"></i> Back to Signals
  </a>
</div>

{{-- HEADER --}}
<div class="card" style="margin-bottom: 16px;">
  <div style="display: flex; justify-content: space-between; align-items: flex-start;">
    <div>
      <span style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; color: {{ $dirColor }}; background: {{ $isBuy ? 'rgba(45,157,107,0.12)' : 'rgba(208,69,69,0.12)' }};">
        <i class="ti ti-{{ $isBuy ? 'arrow-up-right' : 'arrow-down-right' }}"></i> {{ $signal->direction }}
      </span>
      <span style="font-family: 'Geist Mono', monospace; font-size: 13px; color: var(--text); margin-left: 10px;">{{ $signal->signal_id }}</span>
      <span style="font-size: 11px; color: var(--text-muted); margin-left: 8px;">{{ $setupLabel }}</span>
    </div>
    <div style="text-align: right;">
      <div style="font-size: 22px; font-weight: 700; font-family: 'Geist Mono', monospace; color: {{ $conf >= 80 ? '#2D9D6B' : ($conf >= 70 ? '#F59E0B' : '#888') }};">{{ round($conf) }}%</div>
      <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em;">confidence</div>
    </div>
  </div>
  <div style="margin-top: 12px; font-size: 11px; color: var(--text-muted);">
    Status: <strong style="color: var(--text);">{{ ucfirst($signal->status) }}</strong>
    &middot; Outcome: <strong style="color: var(--text);">{{ str_replace('_', ' ', ucfirst($signal->outcome)) }}</strong>
    &middot; {{ \Carbon\Carbon::parse($signal->signal_time)->format('d M Y, H:i') }}
  </div>
</div>

{{-- LEVELS --}}
<div class="card" style="margin-bottom: 16px;">
  <div style="font-size: 10px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em; margin-bottom: 10px;">Price Levels</div>
  <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px;">
    <div><div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase;">Entry</div><div style="font-family: 'Geist Mono', monospace; font-size: 15px; color: var(--text);">${{ number_format($signal->entry_price, 2) }}</div></div>
    <div><div style="font-size: 9px; color: #D04545; text-transform: uppercase;">Stop Loss</div><div style="font-family: 'Geist Mono', monospace; font-size: 15px; color: #D04545;">${{ number_format($signal->sl_price, 2) }}</div></div>
    <div><div style="font-size: 9px; color: #2D9D6B; text-transform: uppercase;">Take Profit</div><div style="font-family: 'Geist Mono', monospace; font-size: 15px; color: #2D9D6B;">${{ number_format($signal->tp_price, 2) }}</div></div>
    <div><div style="font-size: 9px; color: var(--gold-bright); text-transform: uppercase;">R:R</div><div style="font-family: 'Geist Mono', monospace; font-size: 15px; color: var(--gold-bright);">1:{{ number_format($signal->rr_ratio, 1) }}</div></div>
  </div>
</div>

{{-- PRICE JOURNEY (MFE / MAE) --}}
<div class="card" style="margin-bottom: 16px;">
  <div style="font-size: 10px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em; margin-bottom: 10px;">Price Journey · entry ke baad</div>
  @if($journey['available'])
    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px;">
      <div style="padding: 12px; background: rgba(45,157,107,0.06); border-radius: 8px; border: 1px solid rgba(45,157,107,0.18);">
        <div style="font-size: 9px; color: #2D9D6B; text-transform: uppercase; letter-spacing: 0.1em;">Max Favourable (MFE)</div>
        <div style="font-family: 'Geist Mono', monospace; font-size: 18px; color: #2D9D6B; margin-top: 4px;">+${{ $journey['mfe_dollars'] }}</div>
        <div style="font-size: 10px; color: var(--text-muted); margin-top: 2px;">price {{ $journey['mfe_price'] }} · TP ka {{ $journey['mfe_pct_of_tp'] }}% tak gaya</div>
      </div>
      <div style="padding: 12px; background: rgba(208,69,69,0.06); border-radius: 8px; border: 1px solid rgba(208,69,69,0.18);">
        <div style="font-size: 9px; color: #D04545; text-transform: uppercase; letter-spacing: 0.1em;">Max Adverse (MAE)</div>
        <div style="font-family: 'Geist Mono', monospace; font-size: 18px; color: #D04545; margin-top: 4px;">-${{ $journey['mae_dollars'] }}</div>
        <div style="font-size: 10px; color: var(--text-muted); margin-top: 2px;">price {{ $journey['mae_price'] }} · SL ka {{ $journey['mae_pct_of_sl'] }}% tak gaya</div>
      </div>
    </div>
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 12px;">
      <div><div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase;">TP Hit</div>
        <div style="font-size: 12px; color: {{ $journey['tp_hit'] ? '#2D9D6B' : 'var(--text-muted)' }};">
          {{ $journey['tp_hit'] ? 'Yes · ' . \Carbon\Carbon::parse($journey['tp_hit_at'])->format('H:i:s') : 'No' }}
        </div>
      </div>
      <div><div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase;">SL Hit</div>
        <div style="font-size: 12px; color: {{ $journey['sl_hit'] ? '#D04545' : 'var(--text-muted)' }};">
          {{ $journey['sl_hit'] ? 'Yes · ' . \Carbon\Carbon::parse($journey['sl_hit_at'])->format('H:i:s') : 'No' }}
        </div>
      </div>
      <div><div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase;">Duration</div>
        <div style="font-size: 12px; color: var(--text);">{{ $journey['duration_min'] }} min</div>
      </div>
    </div>
    <div style="font-size: 10px; color: var(--text-faint); margin-top: 10px;">
      {{ $journey['tick_count'] }} ticks analyzed · avg spread {{ $journey['avg_spread'] }} pips
    </div>
  @else
    <div style="font-size: 12px; color: var(--text-muted); padding: 10px 0;">
      {{ $journey['reason'] ?? 'Journey data unavailable' }}
    </div>
  @endif
</div>

{{-- WHY THIS SIGNAL — 5-layer breakdown --}}
@if($da)
<div class="card" style="margin-bottom: 16px;">
  <div style="font-size: 10px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em; margin-bottom: 10px;">Why This Signal · 5-layer analysis</div>

  <div style="font-size: 11px; color: var(--text-secondary); margin-bottom: 10px;">
    Direction score: <strong style="color: var(--text);">{{ $da['score'] ?? '—' }}</strong>
    &middot; {{ $da['bullish_count'] ?? 0 }} bullish / {{ $da['bearish_count'] ?? 0 }} bearish
    (of {{ $da['total_available'] ?? 0 }} timeframes)
  </div>

  @if(!empty($da['timeframes']))
  <table style="width: 100%; border-collapse: collapse; font-size: 11px;">
    <thead>
      <tr style="color: var(--text-faint); text-transform: uppercase; font-size: 9px;">
        <th style="text-align: left; padding: 6px;">TF</th>
        <th style="text-align: left; padding: 6px;">Trend</th>
        <th style="text-align: right; padding: 6px;">RSI</th>
        <th style="text-align: right; padding: 6px;">ATR</th>
        <th style="text-align: right; padding: 6px;">EMA20</th>
        <th style="text-align: right; padding: 6px;">EMA50</th>
      </tr>
    </thead>
    <tbody>
      @foreach($da['timeframes'] as $tfName => $tf)
        @if(!empty($tf['available']))
        <tr style="border-top: 1px solid var(--border-soft);">
          <td style="padding: 6px; font-family: 'Geist Mono', monospace; color: var(--text);">{{ $tfName }}</td>
          <td style="padding: 6px; color: {{ ($tf['trend'] ?? '') === 'BULLISH' ? '#2D9D6B' : (($tf['trend'] ?? '') === 'BEARISH' ? '#D04545' : 'var(--text-muted)') }};">{{ $tf['trend'] ?? '—' }}</td>
          <td style="padding: 6px; text-align: right; font-family: 'Geist Mono', monospace;">{{ $tf['rsi_14'] ?? '—' }}</td>
          <td style="padding: 6px; text-align: right; font-family: 'Geist Mono', monospace;">{{ $tf['atr_14'] ?? '—' }}</td>
          <td style="padding: 6px; text-align: right; font-family: 'Geist Mono', monospace;">{{ $tf['ema_20'] ?? '—' }}</td>
          <td style="padding: 6px; text-align: right; font-family: 'Geist Mono', monospace;">{{ $tf['ema_50'] ?? '—' }}</td>
        </tr>
        @endif
      @endforeach
    </tbody>
  </table>
  @endif

  @if($ea && !empty($ea['reasons']))
  <div style="margin-top: 12px;">
    <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase;">Entry reasons</div>
    <ul style="margin: 6px 0 0; padding-left: 18px; font-size: 11px; color: var(--text-secondary);">
      @foreach($ea['reasons'] as $r)
        <li>{{ $r }}</li>
      @endforeach
    </ul>
  </div>
  @endif

  @if($ta)
  <div style="margin-top: 12px; font-size: 11px; color: var(--text-secondary);">
    SL method: <strong style="color: var(--text);">{{ $ta['sl_method'] ?? '—' }}</strong>
    &middot; TP method: <strong style="color: var(--text);">{{ $ta['tp_method'] ?? '—' }}</strong>
    &middot; Swing H/L: {{ $ta['swing_high'] ?? '—' }} / {{ $ta['swing_low'] ?? '—' }}
  </div>
  @endif
</div>
@else
<div class="card" style="margin-bottom: 16px;">
  <div style="font-size: 12px; color: var(--text-muted);">Analysis data unavailable for this signal (older format).</div>
</div>
@endif

{{-- PATTERN --}}
@if($pattern)
<div class="card">
  <div style="font-size: 10px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em; margin-bottom: 8px;">Pattern History</div>
  <div style="font-family: 'Geist Mono', monospace; font-size: 11px; color: var(--text-muted);">{{ $pattern->pattern_signature }}</div>
  <div style="margin-top: 8px; font-size: 12px; color: var(--text-secondary);">
    {{ $pattern->total_occurrences }} trades &middot;
    <span style="color: #2D9D6B;">{{ $pattern->wins }}W</span> /
    <span style="color: #D04545;">{{ $pattern->losses }}L</span> &middot;
    Win rate <strong style="color: var(--text);">{{ round($pattern->win_rate) }}%</strong>
  </div>
</div>
@endif

@endsection