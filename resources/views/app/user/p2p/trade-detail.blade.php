@extends('app.layouts.authenticated')

@section('title', 'Trade · ' . $trade->reference)
@section('page-title', 'Trade Details')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.user.p2p.my-trades') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to My Trades</a>
  <h1 style="margin-top: 8px;">{{ $trade->reference }}</h1>
  <p style="color: var(--text-secondary);">Your role: <strong style="color: var(--gold);">{{ strtoupper($role) }}</strong></p>
</div>

{{-- Status Banner --}}
<div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, {{ $trade->status === 'completed' ? 'rgba(16,185,129,0.1)' : ($trade->status === 'disputed' || $trade->status === 'cancelled' ? 'rgba(239,68,68,0.1)' : 'rgba(245,158,11,0.1)') }} 100%); margin-bottom: 24px;">
  <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 20px;">
    <div>
      <div class="stat-label">Status</div>
      <div style="font-size: 22px; color: {{ $trade->status === 'completed' ? 'var(--success)' : ($trade->status === 'disputed' || $trade->status === 'cancelled' ? 'var(--error)' : 'var(--warning)') }}; margin-top: 4px;">
        {{ strtoupper(str_replace('_', ' ', $trade->status)) }}
      </div>
    </div>
    <div>
      <div class="stat-label">Amount</div>
      <div style="font-size: 22px; color: var(--gold); font-family: 'Cormorant Garamond';">{{ number_format($trade->amount_usc) }} USC</div>
    </div>
    <div>
      <div class="stat-label">Total INR</div>
      <div style="font-size: 22px; font-family: 'Cormorant Garamond';">₹{{ number_format($trade->total_inr_paise / 100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Price</div>
      <div style="font-size: 18px; margin-top: 4px;">₹{{ number_format($trade->price_inr, 4) }}/USC</div>
    </div>
  </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
  <div class="card">
    <h3>Trade Details</h3>
    <table style="width: 100%; margin-top: 12px; font-size: 13px;">
      <tr><td style="padding: 6px; color: var(--text-secondary);">Counterparty:</td><td style="padding: 6px;">{{ $role === 'buyer' ? $trade->maker_name . ' (Seller)' : ($role === 'seller' && $trade->trade_type === 'buy' ? $trade->maker_name . ' (Buyer)' : $trade->taker_name) }}</td></tr>
      <tr><td style="padding: 6px; color: var(--text-secondary);">Payment Method:</td><td style="padding: 6px;">{{ strtoupper($trade->payment_method) }}</td></tr>
      <tr><td style="padding: 6px; color: var(--text-secondary);">Payment Details:</td><td style="padding: 6px; font-family: monospace;">{{ $trade->payment_details }}</td></tr>
      @if($trade->payment_deadline)
      <tr><td style="padding: 6px; color: var(--text-secondary);">Deadline:</td><td style="padding: 6px; color: var(--warning);">{{ \Carbon\Carbon::parse($trade->payment_deadline)->format('M j · g:i A') }}</td></tr>
      @endif
      @if($trade->payment_utr)
      <tr><td style="padding: 6px; color: var(--text-secondary);">UTR:</td><td style="padding: 6px; font-family: monospace;">{{ $trade->payment_utr }}</td></tr>
      @endif
    </table>
  </div>
  
  <div>
    {{-- Buyer actions --}}
    @if($role === 'buyer' && $trade->status === 'awaiting_payment')
    <div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
      <h3>I've Paid INR</h3>
      <p style="font-size: 13px; color: var(--text-secondary); margin-top: 8px;">After paying ₹{{ number_format($trade->total_inr_paise / 100, 2) }} via {{ strtoupper($trade->payment_method) }} to seller</p>
      <form method="POST" action="{{ route('app.user.p2p.mark-payment', $trade->id) }}" style="margin-top: 16px;">
        @csrf
        <div class="form-group">
          <label class="form-label">UTR / Transaction ID (Optional)</label>
          <input type="text" name="utr" class="form-input" placeholder="Reference number from payment app">
        </div>
        <button type="submit" onclick="return confirm('Confirm: I have paid the seller')" class="form-button">✓ Mark Payment Sent</button>
      </form>
    </div>
    @endif
    
    {{-- Seller actions --}}
    @if($role === 'seller' && in_array($trade->status, ['awaiting_payment', 'payment_marked']))
    <div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, rgba(16,185,129,0.1) 100%);">
      <h3>Release USC</h3>
      @if($trade->status === 'payment_marked')
        <div style="margin-top: 8px; padding: 12px; background: rgba(16,185,129,0.1); border-radius: 6px;">
          <strong>✓ Buyer claims payment sent</strong><br>
          @if($trade->payment_utr)
            UTR: <code>{{ $trade->payment_utr }}</code><br>
          @endif
          Check your bank/UPI · then release USC
        </div>
      @else
        <p style="font-size: 13px; color: var(--text-secondary); margin-top: 8px;">Only release after verifying INR received in your account</p>
      @endif
      
      <form method="POST" action="{{ route('app.user.p2p.release', $trade->id) }}" style="margin-top: 16px;">
        @csrf
        <button type="submit" onclick="return confirm('Release {{ number_format($trade->amount_usc) }} USC to buyer? Cannot undo.')" class="form-button" style="background: var(--success); border-color: var(--success);">✓ Release USC</button>
      </form>
    </div>
    @endif
    
    {{-- Dispute option (during active trade) --}}
    @if(in_array($trade->status, ['awaiting_payment', 'payment_marked']))
    <div class="card" style="margin-top: 16px; border: 1px solid rgba(239,68,68,0.3);">
      <h3 style="color: var(--error);">Raise Dispute</h3>
      <p style="font-size: 12px; color: var(--text-secondary); margin-top: 8px;">Only if there's a problem · admin will review</p>
      <form method="POST" action="{{ route('app.user.p2p.raise-dispute', $trade->id) }}" style="margin-top: 12px;">
        @csrf
        <div class="form-group">
          <label class="form-label">Reason</label>
          <select name="reason" class="form-input" required>
            <option value="payment_not_received">Payment not received</option>
            <option value="wrong_amount">Wrong amount</option>
            <option value="fake_proof">Fake proof</option>
            <option value="partial_payment">Partial payment</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-input" rows="2" required></textarea>
        </div>
        <button type="submit" onclick="return confirm('Raise dispute? Trade will pause for admin review.')" style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: var(--error); padding: 8px 16px; border-radius: 4px; cursor: pointer; width: 100%;">⚠ Raise Dispute</button>
      </form>
    </div>
    @endif
    
    @if($trade->status === 'completed')
    <div class="card" style="background: rgba(16,185,129,0.05); border: 1px solid rgba(16,185,129,0.3);">
      <h3 style="color: var(--success);">✓ Trade Completed</h3>
      <p style="margin-top: 8px; font-size: 13px;">
        Completed at {{ \Carbon\Carbon::parse($trade->completed_at)->format('M j · g:i A') }}<br>
        @if($role === 'buyer')
          You received USC in your wallet
        @else
          USC transferred to buyer · You received INR offline
        @endif
      </p>
    </div>
    @endif
  </div>
</div>
@endsection
