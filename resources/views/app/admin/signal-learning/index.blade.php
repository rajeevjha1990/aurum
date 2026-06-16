@extends('app.layouts.authenticated')
@section('title', 'Signal Learning')
@section('page-title', 'Signal Learning')

@section('content')

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
  <div style="font-size: 12px; color: var(--text-muted);">Daily "kya seekha" — signal performance se roz ka learning</div>
  <form method="POST" action="{{ route('app.admin.signal-learning.run') }}">
    @csrf
    <button type="submit" style="padding: 8px 16px; font-size: 11px; font-weight: 600; font-family: 'Geist Mono', monospace; background: var(--gold-bright); color: #0e0e0e; border: 0; border-radius: 6px; cursor: pointer; text-transform: uppercase; letter-spacing: 0.04em;">
      <i class="ti ti-refresh"></i> Run Today
    </button>
  </form>
</div>

@if(count($reports) === 0)
  <div class="card" style="padding: 60px 20px; text-align: center;">
    <i class="ti ti-brain" style="font-size: 48px; color: var(--text-faint);"></i>
    <p style="margin-top: 12px; color: var(--text-muted);">No learning reports yet. "Run Today" dabao.</p>
  </div>
@else
  @foreach($reports as $r)
  <div class="card" style="margin-bottom: 16px;">
    {{-- Header --}}
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--border-soft);">
      <div style="font-family: 'Fraunces', serif; font-size: 16px; color: #fff;">
        {{ \Carbon\Carbon::parse($r->learning_date)->format('d M Y') }}
      </div>
      <div style="font-family: 'Geist Mono', monospace; font-size: 13px; color: {{ $r->win_rate >= 60 ? '#2D9D6B' : ($r->win_rate >= 40 ? '#F59E0B' : '#D04545') }};">
        {{ $r->win_rate }}% win
      </div>
    </div>

    {{-- Summary stats --}}
    <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin-bottom: 14px;">
      <div style="text-align: center;">
        <div style="font-family: 'Geist Mono', monospace; font-size: 18px; color: var(--gold-bright);">{{ $r->signals_generated }}</div>
        <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase;">Generated</div>
      </div>
      <div style="text-align: center;">
        <div style="font-family: 'Geist Mono', monospace; font-size: 18px; color: #2D9D6B;">{{ $r->wins }}</div>
        <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase;">Wins</div>
      </div>
      <div style="text-align: center;">
        <div style="font-family: 'Geist Mono', monospace; font-size: 18px; color: #D04545;">{{ $r->losses }}</div>
        <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase;">Losses</div>
      </div>
      <div style="text-align: center;">
        <div style="font-family: 'Geist Mono', monospace; font-size: 18px; color: #2D9D6B;">${{ $r->avg_mfe ?? '—' }}</div>
        <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase;">Avg MFE</div>
      </div>
      <div style="text-align: center;">
        <div style="font-family: 'Geist Mono', monospace; font-size: 18px; color: #D04545;">${{ $r->avg_mae ?? '—' }}</div>
        <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase;">Avg MAE</div>
      </div>
    </div>

    {{-- Setup breakdown --}}
    @if(!empty($r->setup_breakdown))
    <div style="margin-bottom: 14px;">
      <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em; margin-bottom: 6px;">Setup Breakdown</div>
      <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        @foreach($r->setup_breakdown as $setup => $d)
        <div style="padding: 6px 12px; background: rgba(0,0,0,0.25); border-radius: 8px; font-size: 11px;">
          <span style="color: var(--text); text-transform: capitalize;">{{ $setup }}</span>
          <span style="color: {{ $d['win_rate'] >= 60 ? '#2D9D6B' : ($d['win_rate'] >= 40 ? '#F59E0B' : '#D04545') }}; font-family: 'Geist Mono', monospace; margin-left: 6px;">{{ $d['win_rate'] }}%</span>
          <span style="color: var(--text-faint); margin-left: 4px;">({{ $d['wins'] }}W/{{ $d['losses'] }}L)</span>
        </div>
        @endforeach
      </div>
    </div>
    @endif

    {{-- Suggestions --}}
    @if(!empty($r->suggestions))
    <div style="padding: 12px 14px; background: rgba(196,174,124,0.05); border-radius: 8px; border: 1px solid var(--gold-border);">
      <div style="font-size: 9px; color: var(--gold-bright); text-transform: uppercase; letter-spacing: 0.14em; margin-bottom: 8px;">
        <i class="ti ti-bulb"></i> Suggestions for Next Day
      </div>
      @foreach($r->suggestions as $s)
        <div style="font-size: 12px; color: var(--text-secondary); padding: 3px 0; line-height: 1.5;">{{ $s }}</div>
      @endforeach
    </div>
    @endif
  </div>
  @endforeach
@endif

@endsection
