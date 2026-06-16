@extends('app.layouts.authenticated')
@section('title', 'P2P Trade · ' . $trade->reference)
@section('page-title', 'Trade: ' . $trade->reference)

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.p2p') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to P2P Dashboard</a>
  <h1 style="margin-top: 8px;">Trade: {{ $trade->reference }}</h1>
</div>

<div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
  <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px;">
    <div>
      <div class="stat-label">Amount</div>
      <div style="font-size: 28px; color: var(--gold); font-family: 'Cormorant Garamond';">${{ number_format($trade->amount_usc / 100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Price</div>
      <div style="font-size: 28px; font-family: 'Cormorant Garamond';">₹{{ number_format($trade->price_inr, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Total INR</div>
      <div style="font-size: 28px; color: var(--success); font-family: 'Cormorant Garamond';">₹{{ number_format($trade->total_inr_paise / 100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Status</div>
      <div style="font-size: 20px; margin-top: 8px; color: {{ $trade->status === 'completed' ? 'var(--success)' : ($trade->status === 'disputed' ? 'var(--error)' : 'var(--warning)') }};">
        {{ strtoupper(str_replace('_', ' ', $trade->status)) }}
      </div>
    </div>
  </div>
</div>

<div class="card" style="margin-top: 16px;">
  <h3>Trade Details</h3>
  <table style="width: 100%; margin-top: 12px; font-size: 13px;">
    <tr><td style="padding: 8px; color: var(--text-secondary);">Maker (Offer Creator):</td><td style="padding: 8px;">{{ $trade->maker_name }} · {{ $trade->maker_email }}</td></tr>
    <tr><td style="padding: 8px; color: var(--text-secondary);">Taker (Trade Initiator):</td><td style="padding: 8px;">{{ $trade->taker_name }} · {{ $trade->taker_email }}</td></tr>
    <tr><td style="padding: 8px; color: var(--text-secondary);">Trade Type (Taker):</td><td style="padding: 8px;">{{ strtoupper($trade->trade_type) }} USDT</td></tr>
    <tr><td style="padding: 8px; color: var(--text-secondary);">Payment Method:</td><td style="padding: 8px;">{{ strtoupper($trade->payment_method) }}</td></tr>
    <tr><td style="padding: 8px; color: var(--text-secondary);">Payment Details:</td><td style="padding: 8px; font-family: monospace;">{{ $trade->payment_details ?? '—' }}</td></tr>
    @if($trade->payment_utr)
    <tr><td style="padding: 8px; color: var(--text-secondary);">Payment UTR:</td><td style="padding: 8px; font-family: monospace;">{{ $trade->payment_utr }}</td></tr>
    @endif
    <tr><td style="padding: 8px; color: var(--text-secondary);">Created:</td><td style="padding: 8px;">{{ \Carbon\Carbon::parse($trade->created_at)->format('M j, Y · g:i A') }}</td></tr>
    @if($trade->payment_deadline)
    <tr><td style="padding: 8px; color: var(--text-secondary);">Payment Deadline:</td><td style="padding: 8px;">{{ \Carbon\Carbon::parse($trade->payment_deadline)->format('M j, Y · g:i A') }}</td></tr>
    @endif
    @if($trade->completed_at)
    <tr><td style="padding: 8px; color: var(--text-secondary);">Completed:</td><td style="padding: 8px; color: var(--success);">{{ \Carbon\Carbon::parse($trade->completed_at)->format('M j, Y · g:i A') }}</td></tr>
    @endif
  </table>
</div>

@if($disputes->count() > 0)
<div class="card" style="margin-top: 16px; border: 1px solid rgba(239,68,68,0.3);">
  <h3 style="color: var(--error);">Disputes ({{ $disputes->count() }})</h3>
  @foreach($disputes as $dispute)
  <div style="margin-top: 12px; padding: 12px; border-radius: 6px; background: var(--bg);">
    <strong>{{ $dispute->reference }}</strong> · {{ str_replace('_', ' ', strtoupper($dispute->reason)) }}<br>
    <small style="color: var(--text-secondary);">{{ $dispute->description }}</small>
  </div>
  @endforeach
</div>
@endif
@endsection
