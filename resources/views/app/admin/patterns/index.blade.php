@extends('app.layouts.authenticated')
@section('title', 'Pattern Strategy')
@section('page-title', 'Pattern Strategy')
@section('content')

<div style="margin-bottom: 24px;">
  <h1>🧬 Pattern Strategy Registry</h1>
  <p style="color: var(--text-secondary);">Tier &amp; status config · live stats from signal patterns · journey numbers Phase 7 se auto-fill honge</p>
</div>

@if(session('success'))
<div style="background: rgba(16,185,129,0.15); border: 1px solid var(--success, #10b981); color: var(--success, #10b981); padding: 10px 16px; border-radius: 6px; margin-bottom: 16px; font-size: 13px;">
  {{ session('success') }}
</div>
@endif

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Patterns</div>
    <div class="stat-value">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Active</div>
    <div class="stat-value" style="color: var(--success, #10b981);">{{ $stats['active'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Banned</div>
    <div class="stat-value" style="color: var(--danger, #ef4444);">{{ $stats['banned'] }}</div>
  </div>
</div>

<div style="overflow-x: auto; margin-top: 24px;">
<table style="width: 100%; border-collapse: collapse; font-size: 13px;">
  <thead>
    <tr style="text-align: left; color: var(--text-secondary); border-bottom: 1px solid rgba(255,255,255,0.1);">
      <th style="padding: 10px;">Pattern</th>
      <th style="padding: 10px;">Live Stats</th>
      <th style="padding: 10px;">Now (banned_only)</th>
      <th style="padding: 10px;">If Full</th>
      <th style="padding: 10px;">Tier</th>
      <th style="padding: 10px;">Status</th>
      <th style="padding: 10px;">Gate 1 %</th>
      <th style="padding: 10px;">Gate 2 %</th>
      <th style="padding: 10px;">Min N</th>
      <th style="padding: 10px;"></th>
    </tr>
  </thead>
  <tbody>
    @foreach($rows as $r)
    <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
      <form method="POST" action="{{ route('app.admin.patterns.update', $r->cfg->id) }}">
        @csrf
        <td style="padding: 10px; font-family: monospace; font-size: 12px;">{{ $r->cfg->pattern_signature }}</td>
        <td style="padding: 10px; white-space: nowrap;">
          n={{ $r->n }} ·
          <span style="color: var(--success, #10b981);">W{{ $r->wins }}</span>/<span style="color: var(--danger, #ef4444);">L{{ $r->losses }}</span>
          @if($r->wr !== null) · {{ $r->wr }}%@endif
        </td>
        <td style="padding: 10px; white-space: nowrap;">
          @if($r->v_banned['allow'])
            <span style="color: var(--success, #10b981);">ALLOW</span>
          @else
            <span style="color: var(--danger, #ef4444);">BLOCK</span>
          @endif
          <span style="color: var(--text-secondary); font-size: 11px;">{{ $r->v_banned['reason'] }}</span>
        </td>
        <td style="padding: 10px; white-space: nowrap;">
          @if($r->v_full['allow'])
            <span style="color: var(--success, #10b981);">ALLOW</span>
          @else
            <span style="color: var(--danger, #ef4444);">BLOCK</span>
          @endif
          <span style="color: var(--text-secondary); font-size: 11px;">{{ $r->v_full['reason'] }}@if($r->v_full['gate2_wr'] !== null) (g2={{ $r->v_full['gate2_wr'] }}%)@endif</span>
        </td>
        <td style="padding: 10px;">
          <select name="tier" style="background: var(--bg-input, #1a1a1a); color: inherit; border: 1px solid rgba(255,255,255,0.15); border-radius: 4px; padding: 4px;">
            @foreach(['king','strong','marginal','observe','death'] as $t)
            <option value="{{ $t }}" @if($r->cfg->tier === $t) selected @endif>{{ $t }}</option>
            @endforeach
          </select>
        </td>
        <td style="padding: 10px;">
          <select name="status" style="background: var(--bg-input, #1a1a1a); color: inherit; border: 1px solid rgba(255,255,255,0.15); border-radius: 4px; padding: 4px;">
            @foreach(['active','cooling_off','banned','new'] as $st)
            <option value="{{ $st }}" @if($r->cfg->status === $st) selected @endif>{{ $st }}</option>
            @endforeach
          </select>
        </td>
        <td style="padding: 10px;"><input type="number" step="0.01" name="gate_1_threshold" value="{{ $r->cfg->gate_1_threshold }}" style="width: 70px; background: var(--bg-input, #1a1a1a); color: inherit; border: 1px solid rgba(255,255,255,0.15); border-radius: 4px; padding: 4px;"></td>
        <td style="padding: 10px;"><input type="number" step="0.01" name="gate_2_threshold" value="{{ $r->cfg->gate_2_threshold }}" style="width: 70px; background: var(--bg-input, #1a1a1a); color: inherit; border: 1px solid rgba(255,255,255,0.15); border-radius: 4px; padding: 4px;"></td>
        <td style="padding: 10px;"><input type="number" name="min_sample_size" value="{{ $r->cfg->min_sample_size }}" style="width: 55px; background: var(--bg-input, #1a1a1a); color: inherit; border: 1px solid rgba(255,255,255,0.15); border-radius: 4px; padding: 4px;"></td>
        <td style="padding: 10px;"><button type="submit" style="background: var(--gold); color: #000; border: none; padding: 6px 14px; border-radius: 4px; font-size: 12px; cursor: pointer;">Save</button></td>
      </form>
    </tr>
    @endforeach
  </tbody>
</table>
</div>

<p style="color: var(--text-secondary); font-size: 12px; margin-top: 16px;">
  ⚠️ Live stats purane + naye data ka mix hain. Phase 1 fix ke baad ka clean data jama hone par yeh reliable honge.
</p>

@endsection
