@extends('app.layouts.authenticated')

@section('title', 'Dispute · ' . $dispute->reference)
@section('page-title', 'Dispute Resolution')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.p2p.disputes') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Disputes</a>
  <h1 style="margin-top: 8px;">{{ $dispute->reference }}</h1>
  <p style="color: var(--text-secondary);">Trade: {{ $dispute->trade_reference }} · {{ str_replace('_', ' ', strtoupper($dispute->reason)) }}</p>
</div>

{{-- Dispute Banner --}}
<div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, {{ in_array($dispute->status, ['open', 'under_review']) ? 'rgba(245,158,11,0.1)' : 'rgba(16,185,129,0.1)' }} 100%); margin-bottom: 24px;">
  <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px;">
    <div>
      <div class="stat-label">Dispute Status</div>
      <div style="font-size: 22px; color: {{ in_array($dispute->status, ['open', 'under_review']) ? 'var(--warning)' : 'var(--success)' }};">
        {{ strtoupper(str_replace('_', ' ', $dispute->status)) }}
      </div>
    </div>
    <div>
      <div class="stat-label">Trade Amount</div>
      <div style="font-size: 28px; color: var(--gold); font-family: 'Cormorant Garamond';">${{ number_format($dispute->trade_amount / 100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Total INR</div>
      <div style="font-size: 22px;">₹{{ number_format($dispute->trade_total_inr / 100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Reason</div>
      <div style="font-size: 16px; margin-top: 8px; color: var(--error);">{{ str_replace('_', ' ', strtoupper($dispute->reason)) }}</div>
    </div>
  </div>
</div>

{{-- Parties --}}
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
  <div class="card">
    <h3>Maker (Offer Creator)</h3>
    <p style="font-size: 18px; color: var(--gold); margin-top: 8px;">{{ $dispute->maker_name }}</p>
  </div>
  <div class="card">
    <h3>Taker (Trade Initiator)</h3>
    <p style="font-size: 18px; color: var(--gold); margin-top: 8px;">{{ $dispute->taker_name }}</p>
  </div>
</div>

{{-- Description --}}
<div class="card" style="margin-bottom: 16px;">
  <h3>Dispute Description</h3>
  <p style="margin-top: 12px; padding: 16px; background: var(--bg); border-radius: 6px;">
    <strong>Raised by:</strong> {{ $dispute->raised_by_name }}<br>
    <strong>Description:</strong> {{ $dispute->description }}<br>
    @if($dispute->trade_status === 'disputed')
    <strong>Payment UTR:</strong> {{ $dispute->payment_utr ?? 'Not provided' }}<br>
    @endif
    <strong>Raised:</strong> {{ \Carbon\Carbon::parse($dispute->created_at)->format('M j, Y · g:i A') }}
  </p>
</div>

{{-- Resolution Actions --}}
@if(in_array($dispute->status, ['open', 'under_review']))
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
  <div class="card" style="border: 1px solid rgba(16,185,129,0.3);">
    <h3 style="color: var(--success);">Resolve in Buyer's Favor</h3>
    <p style="color: var(--text-secondary); font-size: 13px; margin-top: 8px;">
      Buyer receives USDT (minus 0.5% fee)<br>
      Seller loses USDT amount
    </p>
    
    <form method="POST" action="{{ route('app.admin.p2p.dispute.resolve', $dispute->id) }}" style="margin-top: 16px;">
      @csrf
      <input type="hidden" name="resolution" value="buyer">
      <div class="form-group">
        <label class="form-label">Admin Notes (required)</label>
        <textarea name="notes" class="form-input" rows="3" placeholder="Reason for ruling in buyer's favor" required></textarea>
      </div>
      <button type="submit" onclick="return confirm('Confirm: Buyer wins · USDT transferred')" class="form-button" style="background: var(--success); border-color: var(--success);">✓ Rule for Buyer</button>
    </form>
  </div>
  
  <div class="card" style="border: 1px solid rgba(239,68,68,0.3);">
    <h3 style="color: var(--error);">Resolve in Seller's Favor</h3>
    <p style="color: var(--text-secondary); font-size: 13px; margin-top: 8px;">
      Seller's USDT unlocked back to balance<br>
      Trade cancelled · no transfer
    </p>
    
    <form method="POST" action="{{ route('app.admin.p2p.dispute.resolve', $dispute->id) }}" style="margin-top: 16px;">
      @csrf
      <input type="hidden" name="resolution" value="seller">
      <div class="form-group">
        <label class="form-label">Admin Notes (required)</label>
        <textarea name="notes" class="form-input" rows="3" placeholder="Reason for ruling in seller's favor" required></textarea>
      </div>
      <button type="submit" onclick="return confirm('Confirm: Seller wins · trade cancelled')" class="form-button" style="background: var(--error); border-color: var(--error);">✗ Rule for Seller</button>
    </form>
  </div>
</div>
@else
<div class="card">
  <h3>Resolution History</h3>
  <p style="margin-top: 12px;">
    <strong>Status:</strong> {{ strtoupper(str_replace('_', ' ', $dispute->status)) }}<br>
    @if($dispute->resolved_at)
    <strong>Resolved:</strong> {{ \Carbon\Carbon::parse($dispute->resolved_at)->format('M j, Y · g:i A') }}<br>
    @endif
    @if($dispute->admin_resolution)
    <strong>Notes:</strong> {{ $dispute->admin_resolution }}
    @endif
  </p>
</div>
@endif
@endsection
