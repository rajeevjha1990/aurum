@extends('app.layouts.authenticated')
@section('head')
<meta http-equiv="refresh" content="60">
@endsection
@section('title', 'Signal Readiness')
@section('page-title', 'Signal Readiness')

@section('content')

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
  <div style="font-size: 12px; color: var(--text-muted);">Live status — abhi signal banega ya nahi, kis liye nahi. (Page har 60 sec auto-refresh)</div>
  <div style="display: flex; gap: 8px;">
    <a href="/ml-status.html" target="_blank" style="padding: 8px 16px; font-size: 11px; font-weight: 600; font-family: 'Geist Mono', monospace; background: rgba(212,175,55,0.12); color: var(--gold-bright); border: 1px solid rgba(212,175,55,0.4); border-radius: 6px; text-decoration: none; text-transform: uppercase;">
      🤖 ML Readiness
    </a>
    <a href="{{ route('app.admin.signal-readiness') }}" style="padding: 8px 16px; font-size: 11px; font-weight: 600; font-family: 'Geist Mono', monospace; background: var(--gold-bright); color: #0e0e0e; border-radius: 6px; text-decoration: none; text-transform: uppercase;">
      <i class="ti ti-refresh"></i> Refresh
    </a>
  </div>
</div>

{{-- BIG STATUS --}}
<div class="card" style="margin-bottom: 16px; text-align: center; padding: 28px; border: 1px solid {{ $isReady ? 'rgba(45,157,107,0.4)' : 'rgba(245,158,11,0.3)' }};">
  @if($isReady)
    <div style="font-family: 'Fraunces', serif; font-size: 24px; color: #2D9D6B;">✓ SIGNAL READY</div>
    <div style="font-size: 13px; color: var(--text-secondary); margin-top: 6px;">
      Agle cron-check pe <strong style="color: {{ ($report['direction'] ?? '') === 'BUY' ? '#2D9D6B' : '#D04545' }};">{{ $report['direction'] ?? '?' }}</strong> signal ban sakta hai
    </div>
  @else
    <div style="font-family: 'Fraunces', serif; font-size: 24px; color: #F59E0B;">⏳ NOT READY</div>
    <div style="font-size: 13px; color: var(--text-secondary); margin-top: 6px;">
      Abhi signal nahi banega — wajah: <strong style="color: #F59E0B;">{{ $reason }}</strong>
    </div>
  @endif
  @if($latestPrice)
  <div style="font-family: 'Geist Mono', monospace; font-size: 12px; color: var(--text-faint); margin-top: 10px;">
    XAUUSD ${{ number_format($latestPrice, 2) }} · {{ \Carbon\Carbon::parse($tickTime)->diffForHumans() }}
  </div>
  @endif
</div>

{{-- 5 LAYER PROGRESS --}}
<div class="card" style="margin-bottom: 16px;">
  <div style="font-size: 10px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em; margin-bottom: 12px;">5-Layer Check — signal kahan tak pohcha</div>
  @foreach($layers as $key => $L)
  @php
    $c = $L['state'] === 'pass' ? '#2D9D6B' : ($L['state'] === 'fail' ? '#D04545' : '#6E695D');
    $icon = $L['state'] === 'pass' ? 'ti-circle-check' : ($L['state'] === 'fail' ? 'ti-circle-x' : 'ti-circle');
  @endphp
  <div style="display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border-soft);">
    <i class="ti {{ $icon }}" style="font-size: 22px; color: {{ $c }};"></i>
    <div style="flex: 1;">
      <div style="font-size: 13px; color: {{ $L['state'] === 'pending' ? 'var(--text-faint)' : '#fff' }};">{{ $L['name'] }}</div>
      <div style="font-size: 10px; color: var(--text-faint);">{{ $L['desc'] }}</div>
    </div>
    <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: {{ $c }}; text-transform: uppercase;">
      {{ $L['state'] === 'pass' ? 'PASS' : ($L['state'] === 'fail' ? 'RUKA YAHAN' : '—') }}
    </div>
  </div>
  @endforeach
</div>

{{-- TIMEFRAME BREAKDOWN --}}
@if($dir && isset($dir['timeframes']))
<div class="card">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
    <div style="font-size: 10px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em;">Timeframe Trend — abhi</div>
    <div style="font-family: 'Geist Mono', monospace; font-size: 11px; color: var(--text-secondary);">
      Bullish: {{ $dir['bullish_count'] ?? 0 }} · Bearish: {{ $dir['bearish_count'] ?? 0 }} · Score: {{ $dir['score'] ?? 0 }}
    </div>
  </div>

  {{-- Market jhukav — BUY/SELL chance --}}
  @php
    $bc = $dir['bullish_count'] ?? 0; $brc = $dir['bearish_count'] ?? 0;
    $tot = $bc + $brc;
    $buyPct = $tot > 0 ? round($bc / $tot * 100) : 50;
    $sellPct = 100 - $buyPct;
  @endphp
  <div style="margin-bottom: 12px;">
    <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.12em; margin-bottom: 6px;">Abhi market ka jhukav — signal bana to kis type ka</div>
    <div style="display: flex; height: 30px; border-radius: 6px; overflow: hidden; font-family: 'Geist Mono', monospace; font-size: 11px;">
      <div style="width: {{ max($buyPct, 12) }}%; background: rgba(45,157,107,0.3); color: #2D9D6B; display: flex; align-items: center; justify-content: center;">BUY {{ $buyPct }}%</div>
      <div style="width: {{ max($sellPct, 12) }}%; background: rgba(208,69,69,0.3); color: #D04545; display: flex; align-items: center; justify-content: center;">SELL {{ $sellPct }}%</div>
    </div>
    <div style="font-size: 10px; color: var(--text-faint); margin-top: 4px;">
      @if($buyPct > $sellPct)
        Market BUY ki taraf jhuk raha — agar align hua to BUY signal
      @elseif($sellPct > $buyPct)
        Market SELL ki taraf jhuk raha — agar align hua to SELL signal
      @else
        Barabar — abhi koi disha nahi, isliye signal nahi ban raha
      @endif
    </div>
  </div>

  @foreach($dir['timeframes'] as $tf => $d)
  <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 10px; margin-bottom: 4px; border-radius: 6px; background: rgba(0,0,0,0.25); font-family: 'Geist Mono', monospace; font-size: 11px;">
    <span style="font-weight: 600; color: #fff;">{{ $tf }}</span>
    @if(!empty($d['available']))
      <span style="color: {{ ($d['trend'] ?? '') === 'BULLISH' ? '#2D9D6B' : (($d['trend'] ?? '') === 'BEARISH' ? '#D04545' : '#888') }};">
        {{ $d['trend'] ?? 'N/A' }} · RSI {{ $d['rsi_14'] ?? '?' }}
      </span>
    @else
      <span style="color: #555;">{{ $d['candles'] ?? 0 }}/{{ $d['required'] ?? 0 }} candles — data kam</span>
    @endif
  </div>
  @endforeach
  <div style="font-size: 11px; color: var(--text-faint); margin-top: 8px; line-height: 1.5;">
    Signal tabhi banega jab timeframes ek disha mein align hon (sab bullish/neutral → BUY, sab bearish/neutral → SELL). Ek bhi ulta → Direction conflict.
  </div>
</div>
@endif
{{-- ABHI LIVE GROUPS — yeh block ho rahe (same-group-block) --}}
@if(isset($liveGroups) && count($liveGroups) > 0)
<div class="card" style="margin-bottom: 16px;">
  <div style="font-size: 10px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em; margin-bottom: 10px;">
    Abhi Live Groups — in groups ka naya signal block hoga
  </div>
  @foreach($liveGroups as $lg)
  <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 10px; margin-bottom: 4px; border-radius: 6px; background: rgba(245,158,11,0.06); border: 1px solid rgba(245,158,11,0.2); font-family: 'Geist Mono', monospace; font-size: 11px;">
    <span style="color: #F59E0B;">⏳ {{ $lg->pattern_signature }}</span>
    <span style="color: var(--text-faint);">{{ $lg->direction }} · live signal {{ $lg->signal_id }}</span>
  </div>
  @endforeach
  <div style="font-size: 10px; color: var(--text-faint); margin-top: 6px;">
    In groups ka ek signal already live hai — agla signal tabhi banega jab yeh resolve ho.
  </div>
</div>
@endif

{{-- RECENT SIGNALS — haal ke 8, group ke saath --}}
@if(isset($recentSignals) && count($recentSignals) > 0)
<div class="card" style="margin-bottom: 16px;">
  <div style="font-size: 10px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em; margin-bottom: 10px;">
    Recent Signals — haal ke signals kis group ke the
  </div>
  @foreach($recentSignals as $rs)
  @php
    $oc = $rs->outcome ?? 'pending';
    $ocColor = in_array($oc, ['tp_hit','expired_in_profit','win']) ? '#2D9D6B'
             : (in_array($oc, ['sl_hit','expired_in_loss','loss']) ? '#D04545'
             : ($oc === 'pending' ? '#F59E0B' : '#888'));
    $ocLabel = $oc === 'pending' ? 'LIVE' : strtoupper(str_replace('_',' ',$oc));
  @endphp
  <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 10px; margin-bottom: 4px; border-radius: 6px; background: rgba(0,0,0,0.25); font-family: 'Geist Mono', monospace; font-size: 11px;">
    <span style="color: var(--text-secondary);">
      {{ $rs->direction }} · {{ $rs->pattern_signature ?? 'no-group' }}
    </span>
    <span style="color: {{ $ocColor }};">{{ $ocLabel }}</span>
  </div>
  @endforeach
</div>
@endif

@endsection