@extends('app.layouts.authenticated')
@section('title', 'Signal Journal')
@section('page-title', 'Signal Decision Journal')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>📓 Signal Journal</h1>
  <p style="color: var(--text-secondary);">Every system decision · auto-logged · behind-the-scenes view</p>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-label">Total Events (24h)</div><div class="stat-value" style="color: var(--gold);">{{ $stats['total_events'] }}</div></div>
  <div class="stat-card"><div class="stat-label">Signals Generated</div><div class="stat-value" style="color: var(--success);">{{ $stats['signals_generated'] }}</div></div>
  <div class="stat-card"><div class="stat-label">Signals Skipped</div><div class="stat-value">{{ $stats['signals_skipped'] }}</div></div>
  <div class="stat-card"><div class="stat-label">Approved</div><div class="stat-value" style="color: var(--success);">{{ $stats['signals_approved'] }}</div></div>
  <div class="stat-card"><div class="stat-label">Rejected</div><div class="stat-value" style="color: var(--error);">{{ $stats['signals_rejected'] }}</div></div>
  <div class="stat-card"><div class="stat-label">Distributed</div><div class="stat-value">{{ $stats['signals_distributed'] }}</div></div>
  <div class="stat-card"><div class="stat-label">Wins</div><div class="stat-value" style="color: var(--success);">{{ $stats['wins'] }}</div></div>
  <div class="stat-card"><div class="stat-label">Losses</div><div class="stat-value" style="color: var(--error);">{{ $stats['losses'] }}</div></div>
</div>

<div class="card" style="margin-top: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Event Type</label>
      <select name="event_type" class="form-input">
        <option value="">All</option>
        @foreach(['signal_generated', 'signal_skipped', 'signal_rejected', 'signal_approved', 'signal_distributed', 'signal_outcome', 'pattern_weight_changed'] as $t)
        <option value="{{ $t }}" {{ ($filters['event_type'] ?? '') === $t ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $t)) }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label class="form-label">Signal ID</label>
      <input type="number" name="signal_id" class="form-input" value="{{ $filters['signal_id'] ?? '' }}">
    </div>
    <div>
      <label class="form-label">Outcome</label>
      <select name="outcome" class="form-input">
        <option value="">All</option>
        <option value="win" {{ ($filters['outcome'] ?? '') === 'win' ? 'selected' : '' }}>Win</option>
        <option value="loss" {{ ($filters['outcome'] ?? '') === 'loss' ? 'selected' : '' }}>Loss</option>
      </select>
    </div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Filter</button>
  </form>
</div>

<div class="card" style="margin-top: 24px;">
  <h2>Journal Entries ({{ count($entries) }})</h2>
  @if(count($entries) === 0)
    <div style="text-align: center; padding: 60px; color: var(--text-secondary);">
      <div style="font-size: 64px; opacity: 0.3;">📓</div>
      <p style="margin-top: 16px;">No journal entries yet</p>
      <p style="font-size: 12px;">Auto-populates when signals fire</p>
    </div>
  @else
  <div style="margin-top: 16px;">
    @foreach($entries as $e)
    <div style="padding: 14px; background: var(--bg); border-radius: 6px; margin-bottom: 8px; border-left: 3px solid {{ in_array($e->event_type, ['signal_generated', 'signal_approved']) ? 'var(--success)' : (in_array($e->event_type, ['signal_rejected']) ? 'var(--error)' : 'var(--gold)') }};">
      <div style="display: flex; justify-content: space-between; align-items: center;">
        <div style="flex: 1;">
          <div style="display: flex; gap: 12px; align-items: center;">
            <span style="font-family: monospace; font-size: 10px; color: var(--text-muted);">{{ $e->reference }}</span>
            <span style="padding: 2px 8px; border-radius: 4px; background: var(--bg-card); font-size: 10px; color: var(--gold);">{{ strtoupper(str_replace('_', ' ', $e->event_type)) }}</span>
            @if($e->signal_id)<span style="font-size: 11px; color: var(--text-secondary);">Signal #{{ $e->signal_id }}</span>@endif
            @if($e->confidence)<span style="font-size: 11px;">{{ $e->confidence }}%</span>@endif
          </div>
          <p style="margin-top: 6px; font-size: 13px;">{{ $e->description }}</p>
        </div>
        <div style="text-align: right;">
          <small style="color: var(--text-muted);">{{ \Carbon\Carbon::parse($e->event_time)->diffForHumans() }}</small><br>
          <a href="{{ route('app.admin.signal-journal.show', $e->id) }}" style="margin-top: 4px; display: inline-block; padding: 2px 8px; background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); border-radius: 4px; text-decoration: none; font-size: 10px;">Detail</a>
        </div>
      </div>
    </div>
    @endforeach
  </div>
  @endif
</div>
@endsection
