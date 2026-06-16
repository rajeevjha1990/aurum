@extends('app.layouts.authenticated')
@section('title', 'Journal · ' . $entry->reference)
@section('page-title', 'Journal Entry Detail')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.signal-journal') }}" style="color: var(--text-secondary); font-size: 13px;">← Back</a>
  <h1 style="margin-top: 8px;">{{ $entry->reference }}</h1>
  <p style="color: var(--text-secondary);">{{ strtoupper(str_replace('_', ' ', $entry->event_type)) }} · {{ \Carbon\Carbon::parse($entry->event_time)->format('M j · g:i:s A') }}</p>
</div>

<div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
  <h3>{{ $entry->description }}</h3>
</div>

@if($entry->indicators_snapshot)
<div class="card" style="margin-top: 16px;">
  <h3>Indicators</h3>
  <pre style="background: var(--bg); padding: 12px; border-radius: 6px; font-size: 11px; margin-top: 8px;">{{ json_encode($entry->indicators_snapshot, JSON_PRETTY_PRINT) }}</pre>
</div>
@endif

@if($entry->reasoning)
<div class="card" style="margin-top: 16px;">
  <h3>Reasoning</h3>
  <pre style="background: var(--bg); padding: 12px; border-radius: 6px; font-size: 11px; margin-top: 8px;">{{ json_encode($entry->reasoning, JSON_PRETTY_PRINT) }}</pre>
</div>
@endif

@if($entry->metadata)
<div class="card" style="margin-top: 16px;">
  <h3>Metadata</h3>
  <pre style="background: var(--bg); padding: 12px; border-radius: 6px; font-size: 11px; margin-top: 8px;">{{ json_encode($entry->metadata, JSON_PRETTY_PRINT) }}</pre>
</div>
@endif

@if(count($related) > 0)
<div class="card" style="margin-top: 16px;">
  <h3>Related Events (Signal #{{ $entry->signal_id }})</h3>
  <div style="margin-top: 12px;">
    @foreach($related as $r)
    <div style="padding: 12px; background: var(--bg); border-radius: 6px; margin-bottom: 8px;">
      <strong>{{ strtoupper(str_replace('_', ' ', $r->event_type)) }}</strong> · {{ $r->description }}
      <br><small style="color: var(--text-muted);">{{ \Carbon\Carbon::parse($r->event_time)->diffForHumans() }}</small>
    </div>
    @endforeach
  </div>
</div>
@endif
@endsection
