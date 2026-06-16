@extends('app.layouts.authenticated')
@section('title', 'Signal Groups')
@section('page-title', 'Signal Groups')

@section('content')

<div style="display: flex; gap: 8px; margin-bottom: 14px;">
  <a href="{{ route('app.admin.signal-groups', ['view' => 'sig']) }}"
     style="padding: 6px 14px; border-radius: 999px; font-size: 11px; font-weight: 700; text-decoration: none; font-family: 'Geist Mono', monospace;
            background: {{ ($viewName ?? 'sig') === 'sig' ? 'var(--gold-bright)' : 'rgba(255,255,255,0.06)' }};
            color: {{ ($viewName ?? 'sig') === 'sig' ? '#111' : 'var(--text-muted)' }};">Pattern Signature</a>
  <a href="{{ route('app.admin.signal-groups', ['view' => 'sub']) }}"
     style="padding: 6px 14px; border-radius: 999px; font-size: 11px; font-weight: 700; text-decoration: none; font-family: 'Geist Mono', monospace;
            background: {{ ($viewName ?? 'sig') === 'sub' ? 'var(--gold-bright)' : 'rgba(255,255,255,0.06)' }};
            color: {{ ($viewName ?? 'sig') === 'sub' ? '#111' : 'var(--text-muted)' }};">Sub-Category</a>
</div>

<div style="font-size: 12px; color: var(--text-muted); margin-bottom: 18px;">
  @if(($viewName ?? 'sig') === 'sub')
    Signals sub-category (direction + structure) ke hisaab se group — brain isi tarah dekhta hai.
  @else
    Signals pattern-signature ke hisaab se group. Har group ka avg MFE/MAE, win rate aur suggested SL range.
  @endif
</div>

@if(count($groups) === 0)
  <div class="card" style="padding: 60px 20px; text-align: center;">
    <i class="ti ti-layers-off" style="font-size: 48px; color: var(--text-faint);"></i>
    <p style="margin-top: 12px; color: var(--text-muted);">No resolved signal groups yet.</p>
  </div>
@else
  @foreach($groups as $g)
  @php
    $diagColors = [
      'strong'          => ['#2D9D6B', 'rgba(45,157,107,0.10)'],
      'healthy'         => ['#60A5FA', 'rgba(96,165,250,0.10)'],
      'sl_too_tight'    => ['#F59E0B', 'rgba(245,158,11,0.10)'],
      'wrong_direction' => ['#D04545', 'rgba(208,69,69,0.10)'],
    ];
    $dc = $diagColors[$g['diagnosis']] ?? $diagColors['healthy'];
  @endphp
  <div class="card" style="margin-bottom: 16px; border-left: 3px solid {{ $dc[0] }};">

    {{-- Header --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--border-soft);">
      <div>
        <div style="display: flex; align-items: center; gap: 8px;">
          <span style="padding: 2px 8px; border-radius: 999px; font-size: 9px; font-weight: 700; font-family: 'Geist Mono', monospace; background: {{ $g['direction'] === 'BUY' ? 'rgba(45,157,107,0.15)' : 'rgba(208,69,69,0.15)' }}; color: {{ $g['direction'] === 'BUY' ? '#2D9D6B' : '#D04545' }};">{{ $g['direction'] }}</span>
          <span style="font-family: 'Geist Mono', monospace; font-size: 12px; color: #fff;">{{ $g['signature'] }}</span>
        </div>
        <div style="font-size: 10px; color: var(--text-faint); margin-top: 4px;">{{ $g['count'] }} resolved signals · {{ $g['wins'] }}W / {{ $g['losses'] }}L</div>
        <div style="display: flex; gap: 14px; margin-top: 6px; font-family: 'Geist Mono', monospace; font-size: 10px;">
          <span style="color: var(--text-faint);">1d:
            <span style="color: {{ $g['win_1d'] === null ? '#888' : ($g['win_1d'] >= 60 ? '#2D9D6B' : ($g['win_1d'] >= 40 ? '#F59E0B' : '#D04545')) }};">{{ $g['win_1d'] === null ? '—' : $g['win_1d'].'%' }}</span>
            <span style="color: var(--text-faint);">({{ $g['signals_1d'] }} signal, {{ $g['resolved_1d'] }} resolved)</span>
          </span>
          <span style="color: var(--text-faint);">L7:
            <span style="color: {{ $g['win_l7'] === null ? '#888' : ($g['win_l7'] >= 60 ? '#2D9D6B' : ($g['win_l7'] >= 40 ? '#F59E0B' : '#D04545')) }};">{{ $g['win_l7'] === null ? '—' : $g['win_l7'].'%' }}</span>
            <span style="color: var(--text-faint);">(last {{ $g['resolved_l7'] }} trades)</span>
          </span>
        </div>
      </div>
      <div style="font-family: 'Geist Mono', monospace; font-size: 20px; color: {{ $g['win_rate'] >= 60 ? '#2D9D6B' : ($g['win_rate'] >= 40 ? '#F59E0B' : '#D04545') }};">
        {{ $g['win_rate'] }}%
      </div>
    </div>

    {{-- MFE / MAE / SL range --}}
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 12px;">
      <div style="padding: 12px; background: rgba(45,157,107,0.06); border-radius: 8px; text-align: center;">
        <div style="font-size: 9px; color: #2D9D6B; text-transform: uppercase; letter-spacing: 0.12em;">Avg MFE</div>
        <div style="font-family: 'Geist Mono', monospace; font-size: 18px; color: #2D9D6B; margin-top: 4px;">${{ $g['avg_mfe'] }}</div>
        <div style="font-size: 9px; color: var(--text-faint);">max profit tak gaya</div>
      </div>
      <div style="padding: 12px; background: rgba(208,69,69,0.06); border-radius: 8px; text-align: center;">
        <div style="font-size: 9px; color: #D04545; text-transform: uppercase; letter-spacing: 0.12em;">Avg MAE</div>
        <div style="font-family: 'Geist Mono', monospace; font-size: 18px; color: #D04545; margin-top: 4px;">${{ $g['avg_mae'] }}</div>
        <div style="font-size: 9px; color: var(--text-faint);">max drawdown</div>
      </div>
      <div style="padding: 12px; background: rgba(196,174,124,0.06); border-radius: 8px; text-align: center;">
        <div style="font-size: 9px; color: var(--gold-bright); text-transform: uppercase; letter-spacing: 0.12em;">Suggested SL</div>
        <div style="font-family: 'Geist Mono', monospace; font-size: 16px; color: var(--gold-bright); margin-top: 4px;">${{ $g['sl_low'] }}–${{ $g['sl_high'] }}</div>
        <div style="font-size: 9px; color: var(--text-faint);">range</div>
      </div>
    </div>
    {{-- First move — market pehle TP ya SL ki taraf gaya --}}
    @if($g['first_total'] > 0)
    <div style="margin-bottom: 12px;">
      <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.12em; margin-bottom: 6px;">
        First Move · signal banne ke baad market pehle kis taraf gaya
      </div>
      <div style="display: flex; height: 28px; border-radius: 6px; overflow: hidden; font-family: 'Geist Mono', monospace; font-size: 11px;">
        <div style="width: {{ $g['first_tp_pct'] }}%; background: rgba(45,157,107,0.25); color: #2D9D6B; display: flex; align-items: center; justify-content: center; min-width: 40px;">
          ↑ TP {{ $g['first_tp_pct'] }}%
        </div>
        <div style="width: {{ $g['first_sl_pct'] }}%; background: rgba(208,69,69,0.25); color: #D04545; display: flex; align-items: center; justify-content: center; min-width: 40px;">
          ↓ SL {{ $g['first_sl_pct'] }}%
        </div>
      </div>
      <div style="font-size: 10px; color: var(--text-faint); margin-top: 4px;">
        {{ $g['first_total'] }} signals · {{ $g['first_tp_pct'] }}% pehle profit ki taraf gaye, {{ $g['first_sl_pct'] }}% pehle loss ki taraf
      </div>
    </div>
    @endif
    {{-- SL Recovery — SL hit ke baad price TP tak gaya kya (what-if) --}}
    @if($g['sl_touch_total'] > 0)
    <div style="margin-bottom: 12px; padding: 10px 14px; background: rgba(0,0,0,0.25); border-radius: 8px;">
      <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.12em; margin-bottom: 6px;">
        SL Recovery · what-if: SL hit ke baad price TP tak gaya kya
      </div>
      <div style="display: flex; align-items: center; gap: 10px;">
        <div style="font-family: 'Geist Mono', monospace; font-size: 18px; color: {{ $g['recovered_pct'] >= 50 ? '#F59E0B' : '#888' }};">
          {{ $g['recovered_pct'] }}%
        </div>
        <div style="font-size: 11px; color: var(--text-secondary); line-height: 1.5;">
          {{ $g['sl_touch_total'] }} signals ne SL chhuआ ·
          <span style="color: #F59E0B;">{{ $g['recovered_ct'] }} mein SL ke baad price TP tak gaya</span>
          @if($g['recovered_pct'] >= 50)
            — SL tight ho sakta hai, chaudा karne se faayda
          @else
            — zyादातर recover nahi hue, SL chaudा karne se kam faayda
          @endif
        </div>
      </div>
    </div>
    @endif

    {{-- Advice --}}
    <div style="padding: 10px 14px; background: {{ $dc[1] }}; border-radius: 8px; font-size: 12px; color: var(--text-secondary); line-height: 1.5;">
      <span style="color: {{ $dc[0] }}; font-weight: 600; text-transform: uppercase; font-size: 10px; letter-spacing: 0.1em;">{{ str_replace('_', ' ', $g['diagnosis']) }}</span>
      <span style="margin-left: 6px;">{{ $g['advice'] }}</span>
    </div>

    {{-- Live/pending signals is group ke --}}
    @if(count($g['live_pending']) > 0)
    <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border-soft);">
      <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.12em; margin-bottom: 6px;">
        <span class="live-dot"></span> Abhi is group ke live signals ({{ count($g['live_pending']) }})
      </div>
      @foreach($g['live_pending'] as $ls)
      <div style="display: flex; justify-content: space-between; font-family: 'Geist Mono', monospace; font-size: 11px; padding: 4px 0; color: var(--text-secondary);">
        <span>{{ $ls['signal_id'] }} · {{ $ls['direction'] }} @ ${{ number_format($ls['entry'], 2) }}</span>
        <span style="color: var(--text-faint);">{{ \Carbon\Carbon::parse($ls['created_at'])->diffForHumans() }}</span>
      </div>
      @endforeach
    </div>
    @endif

  </div>
  @endforeach
@endif

{{-- Naye groups — jinka pattern pehli baar aaya, koi resolved data nahi --}}
@if(count($newGroups) > 0)
<div style="font-family: 'Fraunces', serif; font-size: 15px; color: #fff; margin: 24px 0 12px;">New Groups · abhi tak resolved data nahi</div>
@foreach($newGroups as $ng)
<div class="card" style="margin-bottom: 12px; border-left: 3px solid var(--text-faint);">
  <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
    <span style="padding: 2px 8px; border-radius: 999px; font-size: 9px; font-weight: 700; font-family: 'Geist Mono', monospace; background: {{ $ng['direction'] === 'BUY' ? 'rgba(45,157,107,0.15)' : 'rgba(208,69,69,0.15)' }}; color: {{ $ng['direction'] === 'BUY' ? '#2D9D6B' : '#D04545' }};">{{ $ng['direction'] }}</span>
    <span style="font-family: 'Geist Mono', monospace; font-size: 12px; color: #fff;">{{ $ng['signature'] }}</span>
  </div>
  <div style="font-size: 11px; color: var(--text-faint);">{{ count($ng['live_pending']) }} live signal(s) · pehli baar — resolve hone par stats aayenge</div>
  @foreach($ng['live_pending'] as $ls)
  <div style="font-family: 'Geist Mono', monospace; font-size: 11px; padding: 3px 0; color: var(--text-secondary);">{{ $ls['signal_id'] }} · {{ $ls['direction'] }} @ ${{ number_format($ls['entry'], 2) }}</div>
  @endforeach
</div>
@endforeach
@endif

@endsection
