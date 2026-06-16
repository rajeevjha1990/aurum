@extends('app.layouts.authenticated')
@section('title', 'Signals')
@section('page-title', 'Trading Signals')

@section('content')

<style>
.sig-card { background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 12px; overflow: hidden; transition: all 150ms; }
.sig-card:hover { border-color: var(--gold-border); }
.sig-card-buy { border-left: 3px solid #2D9D6B; }
.sig-card-sell { border-left: 3px solid #D04545; }
.sig-window { padding: 10px 12px; border-radius: 8px; }
.sig-pill { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 999px; font-size: 10px; font-weight: 600; font-family: 'Geist Mono', monospace; letter-spacing: 0.04em; }
.countdown { font-family: 'Geist Mono', monospace; font-weight: 600; }
</style>

{{-- STATS --}}
<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 18px;">
  <div class="stat-card">
    <div class="stat-label">total signals</div>
    <div class="stat-value t-gold">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">active now</div>
    <div class="stat-value t-warn">{{ $stats['active'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">win rate</div>
    <div class="stat-value {{ $stats['win_rate'] >= 60 ? 't-buy' : 't-warn' }}">{{ $stats['win_rate'] }}%</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">wins / losses</div>
    <div class="stat-value"><span class="t-buy">{{ $stats['wins'] }}</span> / <span class="t-sell">{{ $stats['losses'] }}</span></div>
  </div>
</div>

{{-- FILTER --}}
<div class="card" style="margin-bottom: 18px;">
  {{-- Status row --}}
  <div style="display: flex; gap: 8px;">
    <a href="?status=active&setup={{ $setup }}" class="btn {{ $status === 'active' ? '' : 'btn-outline' }}" style="padding: 6px 14px; font-size: 12px;">Active</a>
    <a href="?status=closed&setup={{ $setup }}" class="btn {{ $status === 'closed' ? '' : 'btn-outline' }}" style="padding: 6px 14px; font-size: 12px;">Closed</a>
    <a href="?status=all&setup={{ $setup }}" class="btn {{ $status === 'all' ? '' : 'btn-outline' }}" style="padding: 6px 14px; font-size: 12px;">All</a>
  </div>

  {{-- Setup type row --}}
  <div style="display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap;">
    <span style="font-size: 9px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em; align-self: center; margin-right: 4px;">Setup</span>
    <a href="?status={{ $status }}&setup=all" class="btn {{ $setup === 'all' ? '' : 'btn-outline' }}" style="padding: 5px 12px; font-size: 11px;">All</a>
    @foreach(['trend' => 'Trend', 'reversal' => 'Reversal', 'breakout' => 'Breakout', 'range' => 'Range'] as $key => $lbl)
      <a href="?status={{ $status }}&setup={{ $key }}" class="btn {{ $setup === $key ? '' : 'btn-outline' }}" style="padding: 5px 12px; font-size: 11px;">
        {{ $lbl }}
        @if(($setupCounts[$key] ?? 0) > 0)
          <span style="opacity: 0.6;">({{ $setupCounts[$key] }})</span>
        @endif
      </a>
    @endforeach
  </div>
</div>

{{-- SIGNALS GRID --}}
@if(count($signals) === 0)
  <div class="card" style="padding: 60px 20px; text-align: center;">
    <i class="ti ti-broadcast" style="font-size: 48px; color: var(--text-faint);"></i>
    <p style="margin-top: 12px; color: var(--text-muted);">No signals in this view</p>
  </div>
@else
<div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
  @foreach($signals as $sig)
  @php $conf = ($sig->confidence ?? 0) * 100; @endphp
  <div class="sig-card {{ $sig->direction === 'BUY' ? 'sig-card-buy' : 'sig-card-sell' }}">
    <div style="padding: 18px;">

      {{-- HEADER --}}
      <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 14px;">
        <div>
          <span class="sig-pill" style="background: {{ $sig->direction === 'BUY' ? 'rgba(45,157,107,0.12)' : 'rgba(208,69,69,0.12)' }}; color: {{ $sig->direction === 'BUY' ? '#2D9D6B' : '#D04545' }}; border: 1px solid {{ $sig->direction === 'BUY' ? 'rgba(45,157,107,0.25)' : 'rgba(208,69,69,0.25)' }};">
            <i class="ti ti-{{ $sig->direction === 'BUY' ? 'arrow-up-right' : 'arrow-down-right' }}"></i> {{ $sig->direction }}
          </span>
          <span style="font-family: 'Geist Mono', monospace; font-size: 10px; color: var(--text-muted); margin-left: 8px;">{{ $sig->signal_id }}</span>
        </div>
        <div style="text-align: right;">
          <div class="countdown" style="font-size: 18px; color: {{ $conf >= 80 ? '#2D9D6B' : ($conf >= 70 ? '#F59E0B' : '#888') }};">{{ round($conf) }}%</div>
          <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em;">confidence</div>
        </div>
      </div>

      {{-- PRICE LEVELS --}}
      <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 14px;">
        <div style="padding: 8px; background: rgba(0,0,0,0.2); border-radius: 6px; text-align: center;">
          <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase;">Entry</div>
          <div class="countdown" style="font-size: 13px; color: var(--text);">${{ number_format($sig->entry_price, 2) }}</div>
        </div>
        <div style="padding: 8px; background: rgba(208,69,69,0.06); border-radius: 6px; text-align: center;">
          <div style="font-size: 9px; color: #D04545; text-transform: uppercase;">Stop Loss</div>
          <div class="countdown" style="font-size: 13px; color: #D04545;">${{ number_format($sig->sl_price, 2) }}</div>
        </div>
        <div style="padding: 8px; background: rgba(45,157,107,0.06); border-radius: 6px; text-align: center;">
          <div style="font-size: 9px; color: #2D9D6B; text-transform: uppercase;">Take Profit</div>
          <div class="countdown" style="font-size: 13px; color: #2D9D6B;">${{ number_format($sig->tp_price, 2) }}</div>
        </div>
      </div>

      {{-- ENTRY / EXIT WINDOWS --}}
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px;">
        <div class="sig-window" style="background: rgba(245,158,11,0.06); border: 1px solid rgba(245,158,11,0.18);">
          <div style="font-size: 9px; color: #F59E0B; text-transform: uppercase; letter-spacing: 0.14em;"><i class="ti ti-login"></i> Entry Window</div>
          @if($sig->entry_open)
            <div class="countdown entry-countdown" style="font-size: 14px; color: #2D9D6B; margin-top: 4px;" data-countdown="{{ $sig->entry_valid_until }}">
              {{ $sig->entry_mins_left }}m left
            </div>
            <div class="entry-status" style="font-size: 9px; color: var(--text-muted);">enter now</div>
          @else
            <div style="font-size: 13px; color: #D04545; margin-top: 4px;">Expired</div>
            <div style="font-size: 9px; color: var(--text-muted);">entry expired</div>
          @endif
        </div>

        <div class="sig-window" style="background: rgba(96,165,250,0.06); border: 1px solid rgba(96,165,250,0.18);">
          <div style="font-size: 9px; color: #60A5FA; text-transform: uppercase; letter-spacing: 0.14em;"><i class="ti ti-logout"></i> Exit By</div>
          @if($sig->exit_recommended_by)
            <div class="countdown" style="font-size: 14px; color: #fff; margin-top: 4px;">
              {{ \Carbon\Carbon::parse($sig->exit_recommended_by)->format('H:i') }}
            </div>
            <div style="font-size: 9px; color: var(--text-muted);">or TP/SL hit</div>
          @else
            <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">&mdash;</div>
          @endif
        </div>
      </div>

      {{-- GUIDANCE --}}
      @if($sig->guidance)
      <div style="padding: 10px 12px; background: rgba(196,174,124,0.05); border-radius: 8px; border: 1px solid var(--gold-border); margin-bottom: 12px;">
        <div style="font-size: 9px; color: var(--gold-bright); text-transform: uppercase; letter-spacing: 0.14em;"><i class="ti ti-bulb"></i> Trade Guidance</div>
        <div style="font-size: 11px; color: var(--text-secondary); margin-top: 4px; line-height: 1.5;">{{ $sig->guidance }}</div>
      </div>
      @endif

      {{-- PATTERN STATS --}}
      @if($sig->pattern_stats)
      @php $ps = $sig->pattern_stats; @endphp
      <div style="padding: 10px 12px; background: rgba(0,0,0,0.25); border-radius: 8px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
          <div style="font-size: 9px; color: var(--text-faint); text-transform: uppercase; letter-spacing: 0.14em;">
            <i class="ti ti-history"></i> Pattern History
          </div>
          <div class="countdown" style="font-size: 13px; color: {{ $ps->win_rate >= 60 ? '#2D9D6B' : ($ps->win_rate >= 40 ? '#F59E0B' : '#D04545') }};">
            {{ round($ps->win_rate) }}% win
          </div>
        </div>
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; margin-top: 8px;">
          <div style="text-align: center;">
            <div class="countdown" style="font-size: 13px; color: var(--text);">{{ $ps->total_occurrences }}</div>
            <div style="font-size: 8px; color: var(--text-faint); text-transform: uppercase;">trades</div>
          </div>
          <div style="text-align: center;">
            <div class="countdown" style="font-size: 13px; color: #2D9D6B;">{{ $ps->wins }}</div>
            <div style="font-size: 8px; color: var(--text-faint); text-transform: uppercase;">wins</div>
          </div>
          <div style="text-align: center;">
            <div class="countdown" style="font-size: 13px; color: #D04545;">{{ $ps->losses }}</div>
            <div style="font-size: 8px; color: var(--text-faint); text-transform: uppercase;">losses</div>
          </div>
          <div style="text-align: center;">
            <div class="countdown" style="font-size: 13px; color: #2D9D6B;">+{{ $ps->best_pnl_usc }}</div>
            <div style="font-size: 8px; color: var(--text-faint); text-transform: uppercase;">best</div>
          </div>
        </div>
      </div>
      @else
      <div style="padding: 8px 12px; background: rgba(0,0,0,0.2); border-radius: 8px; text-align: center;">
        <span style="font-size: 10px; color: var(--text-faint); font-family: 'Geist Mono', monospace;">NEW PATTERN &middot; no history yet</span>
      </div>
      @endif

    </div>
  </div>
  @endforeach
</div>
@endif

<script>
// Live countdown for entry windows
function updateCountdowns() {
  document.querySelectorAll('[data-countdown]').forEach(el => {
    const target = new Date(el.getAttribute('data-countdown')).getTime();
    const now = new Date().getTime();
    const diff = target - now;

    if (diff <= 0) {
      el.textContent = 'Expired';
      el.style.color = '#D04545';
      const card = el.closest('.sig-window');
      if (card) {
        const statusEl = card.querySelector('.entry-status');
        if (statusEl) statusEl.textContent = 'entry expired';
      }
    } else {
      const mins = Math.floor(diff / 60000);
      const secs = Math.floor((diff % 60000) / 1000);
      el.textContent = mins + 'm ' + secs + 's left';
    }
  });
}
setInterval(updateCountdowns, 1000);
updateCountdowns();
</script>

@endsection