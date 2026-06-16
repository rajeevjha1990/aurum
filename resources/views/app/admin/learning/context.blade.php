@extends('app.layouts.authenticated')
@section('title', 'Trade Context · ' . ($context->trade_ref ?? '#' . $context->id))
@section('page-title', 'Trade Context Detail')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.learning') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Learning</a>
  <h1 style="margin-top: 8px;">Trade Context · {{ $context->trade_ref ?? '#' . $context->id }}</h1>
</div>

<div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
  <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px;">
    <div>
      <div class="stat-label">User</div>
      <div style="font-size: 16px;">{{ $context->user_name }}</div>
    </div>
    <div>
      <div class="stat-label">Trade</div>
      <div style="font-size: 16px; color: {{ $context->trade_type === 'buy' ? 'var(--success)' : 'var(--error)' }};">{{ strtoupper($context->trade_type ?? '-') }} {{ $context->lot_size ?? '' }}</div>
    </div>
    <div>
      <div class="stat-label">Outcome</div>
      <div style="font-size: 16px; color: {{ $context->trade_outcome === 'win' ? 'var(--success)' : ($context->trade_outcome === 'loss' ? 'var(--error)' : 'var(--gold)') }};">{{ strtoupper($context->trade_outcome ?? 'pending') }}</div>
    </div>
    <div>
      <div class="stat-label">P&L</div>
      <div style="font-size: 16px; color: {{ ($context->trade_pnl_usc ?? 0) >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ number_format($context->trade_pnl_usc ?? 0) }} USC</div>
    </div>
  </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 16px;">
  <div class="card">
    <h3>Indicator Snapshot</h3>
    <pre style="background: var(--bg); padding: 12px; border-radius: 6px; font-size: 11px; margin-top: 8px;">{{ json_encode($context->indicator_snapshot, JSON_PRETTY_PRINT) }}</pre>
  </div>
  
  <div class="card">
    <h3>Market Context</h3>
    <pre style="background: var(--bg); padding: 12px; border-radius: 6px; font-size: 11px; margin-top: 8px;">{{ json_encode($context->market_context, JSON_PRETTY_PRINT) }}</pre>
  </div>
</div>

@if(count($context->detected_patterns) > 0)
<div class="card" style="margin-top: 16px;">
  <h3>Patterns Detected ({{ count($context->detected_patterns) }})</h3>
  <div style="margin-top: 12px;">
    @foreach($context->detected_patterns as $p)
    <span style="display: inline-block; padding: 6px 12px; background: var(--gold-soft); border: 1px solid var(--gold-border); border-radius: 4px; margin: 4px; font-size: 12px;">{{ $p }}</span>
    @endforeach
  </div>
</div>
@endif
@endsection
