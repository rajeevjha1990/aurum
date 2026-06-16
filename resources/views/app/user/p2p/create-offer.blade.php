@extends('app.layouts.authenticated')

@section('title', 'Create P2P Offer')
@section('page-title', 'Create P2P Offer')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.user.p2p.marketplace') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Marketplace</a>
  <h1 style="margin-top: 8px;">Create New Offer</h1>
  <p style="color: var(--text-secondary);">List your USC for sale or post a buy request</p>
</div>

{{-- Balance Info --}}
<div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%); margin-bottom: 24px;">
  <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
    <div>
      <div class="stat-label">Wallet Balance</div>
      <div style="font-size: 24px; color: var(--gold); font-family: 'Cormorant Garamond';">{{ number_format($balance['balance_usc']) }} USC</div>
      <div style="font-size: 11px; color: var(--text-muted);">≈ ${{ number_format($balance['balance_usc']/100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Locked (in offers)</div>
      <div style="font-size: 24px; margin-top: 4px;">{{ number_format($balance['locked_usc']) }} USC</div>
    </div>
    <div>
      <div class="stat-label">Available</div>
      <div style="font-size: 24px; color: var(--success); font-family: 'Cormorant Garamond';">{{ number_format($balance['balance_usc'] - $balance['locked_usc']) }} USC</div>
    </div>
  </div>
</div>

<div class="card">
  <form method="POST" action="{{ route('app.user.p2p.store-offer') }}">
    @csrf
    
    <div class="form-group">
      <label class="form-label">Offer Type</label>
      <select name="type" class="form-input" required onchange="document.getElementById('type-help').textContent = this.value === 'sell' ? 'You give USC · receive INR' : 'You give INR · receive USC';">
        <option value="sell">SELL USC (you have USC · need INR)</option>
        <option value="buy">BUY USC (you have INR · need USC)</option>
      </select>
      <small id="type-help" style="color: var(--text-muted); font-size: 12px;">You give USC · receive INR</small>
    </div>
    
    <div class="form-group">
      <label class="form-label">Amount (USC)</label>
      <input type="number" name="amount_usc" class="form-input" min="{{ $minTrade }}" max="{{ $maxTrade }}" step="1" value="100000" required>
      <small style="color: var(--text-muted); font-size: 12px;">
        Min: {{ number_format($minTrade) }} USC (${{ $minTrade/100 }}) · 
        Max: {{ number_format($maxTrade) }} USC (${{ $maxTrade/100 }})
      </small>
    </div>
    
    <div class="form-group">
      <label class="form-label">Min Trade Size (USC)</label>
      <input type="number" name="min_trade_usc" class="form-input" min="{{ $minTrade }}" step="1" value="{{ $minTrade }}">
      <small style="color: var(--text-muted); font-size: 12px;">Minimum amount per individual trade (allows partial fills)</small>
    </div>
    
    <div class="form-group">
      <label class="form-label">Price (₹ per USC)</label>
      <input type="number" name="price_per_usc_inr" class="form-input" min="{{ $minPrice }}" max="{{ $maxPrice }}" step="0.001" value="0.835" required>
      <small style="color: var(--text-muted); font-size: 12px;">
        Allowed range: ₹{{ $minPrice }} - ₹{{ $maxPrice }} per USC
        (₹{{ $minPrice * 100 }} - ₹{{ $maxPrice * 100 }} per $1)
      </small>
    </div>
    
    <div class="form-group">
      <label class="form-label">Payment Method</label>
      <select name="payment_method" class="form-input" required>
        <option value="upi">UPI</option>
        <option value="bank_transfer">Bank Transfer</option>
        <option value="imps">IMPS</option>
        <option value="neft">NEFT</option>
        <option value="cash">Cash</option>
      </select>
    </div>
    
    <div class="form-group">
      <label class="form-label">Payment Details</label>
      <input type="text" name="payment_details" class="form-input" placeholder="UPI ID, account number, or instructions" required maxlength="500">
      <small style="color: var(--text-muted); font-size: 12px;">e.g. yourname@upi · or account number with IFSC</small>
    </div>
    
    <div class="form-group">
      <label class="form-label">Terms (Optional)</label>
      <textarea name="terms" class="form-input" rows="3" maxlength="1000" placeholder="Any specific terms · e.g. 'Available 9 AM - 8 PM only'"></textarea>
    </div>
    
    <button type="submit" class="form-button">Create Offer</button>
  </form>
</div>

<div class="card" style="margin-top: 16px; background: rgba(245,158,11,0.05); border: 1px solid rgba(245,158,11,0.2);">
  <h3 style="color: var(--warning);">⚠ Important</h3>
  <ul style="margin-top: 12px; color: var(--text-secondary); font-size: 13px; line-height: 1.6;">
    <li>For SELL offers: USC will be locked in escrow until trade completes</li>
    <li>For BUY offers: You commit to pay INR to seller</li>
    <li>Payment timeout: {{ $timeout }} minutes after match</li>
    <li>Platform fee: 0.5% (deducted on trade completion)</li>
    <li>You can cancel offer anytime if no active trades</li>
  </ul>
</div>
@endsection
