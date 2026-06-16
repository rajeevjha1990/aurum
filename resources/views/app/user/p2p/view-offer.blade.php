@extends('app.layouts.authenticated')

@section('title', 'View Offer')
@section('page-title', 'Offer Details')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.user.p2p.marketplace') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Marketplace</a>
  <h1 style="margin-top: 8px;">{{ $offer->reference }}</h1>
  <p style="color: var(--text-secondary);">
    {{ $offer->type === 'sell' ? 'Buy USC from' : 'Sell USC to' }} <strong>{{ $offer->maker_name }}</strong>
  </p>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 16px;">
  <div>
    {{-- Offer Details --}}
    <div class="card">
      <h3>Offer Details</h3>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 16px;">
        <div>
          <div class="stat-label">Type</div>
          <div style="font-size: 18px; color: {{ $offer->type === 'sell' ? 'var(--success)' : 'var(--error)' }}; margin-top: 4px;">
            {{ $offer->type === 'sell' ? 'SELLING USC' : 'BUYING USC' }}
          </div>
        </div>
        <div>
          <div class="stat-label">Price per USC</div>
          <div style="font-size: 24px; color: var(--gold); font-family: 'Cormorant Garamond';">₹{{ number_format($offer->price_per_usdt_inr, 4) }}</div>
        </div>
        <div>
          <div class="stat-label">Available</div>
          <div style="font-size: 18px;">{{ number_format($offer->available_usc) }} USC</div>
          <small style="color: var(--text-muted);">≈ ${{ number_format($offer->available_usc/100, 2) }}</small>
        </div>
        <div>
          <div class="stat-label">Trade Range</div>
          <div style="font-size: 14px;">{{ number_format($offer->min_trade_usc) }} - {{ number_format($offer->max_trade_usc) }} USC</div>
        </div>
        <div>
          <div class="stat-label">Payment Method</div>
          <div style="font-size: 16px; color: var(--gold);">{{ strtoupper($offer->payment_methods) }}</div>
        </div>
        <div>
          <div class="stat-label">Payment Timeout</div>
          <div style="font-size: 14px;">{{ $offer->time_limit_minutes }} minutes</div>
        </div>
      </div>
      
      @if($offer->terms)
      <div style="margin-top: 20px; padding: 12px; background: var(--bg); border-radius: 6px;">
        <strong>Seller's Terms:</strong>
        <p style="margin-top: 4px; color: var(--text-secondary); font-size: 13px;">{{ $offer->terms }}</p>
      </div>
      @endif
    </div>
    
    {{-- Maker Reputation --}}
    <div class="card" style="margin-top: 16px;">
      <h3>Maker Reputation</h3>
      <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 16px;">
        <div>
          <div class="stat-label">Total Trades</div>
          <div style="font-size: 22px; color: var(--gold);">{{ $offer->total_trades ?? 0 }}</div>
        </div>
        <div>
          <div class="stat-label">Completion Rate</div>
          <div style="font-size: 22px; color: var(--success);">{{ $offer->completion_rate ?? 0 }}%</div>
        </div>
        <div>
          <div class="stat-label">Rating</div>
          <div style="font-size: 22px;">{{ $offer->rating ?? 'N/A' }}</div>
        </div>
      </div>
    </div>
  </div>
  
  <div>
    {{-- Take Offer Form --}}
    <div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%); position: sticky; top: 20px;">
      <h3>Take This Offer</h3>
      
      @php
        // Determine if user buying or selling
        $userBuys = $offer->type === 'sell';
      @endphp
      
      @if(!$userBuys)
        {{-- User would be SELLING USC · check balance --}}
        <div style="margin-top: 12px; padding: 12px; background: var(--bg); border-radius: 6px;">
          <div style="font-size: 12px; color: var(--text-secondary);">Your Available USC</div>
          <div style="font-size: 18px; color: var(--gold);">{{ number_format($balance['balance_usc'] - $balance['locked_usc']) }} USC</div>
        </div>
      @endif
      
      <form method="POST" action="{{ route('app.user.p2p.take-offer', $offer->id) }}" style="margin-top: 16px;">
        @csrf
        <div class="form-group">
          <label class="form-label">Amount to Trade (USC)</label>
          <input type="number" name="amount_usc" class="form-input" min="{{ $offer->min_trade_usc }}" max="{{ $offer->available_usc }}" step="1" value="{{ $offer->min_trade_usc }}" required id="amount-input" oninput="updateInr()">
          <small style="color: var(--text-muted); font-size: 12px;">Min: {{ number_format($offer->min_trade_usc) }} · Max: {{ number_format($offer->available_usc) }}</small>
        </div>
        
        <div style="padding: 12px; background: var(--bg); border-radius: 6px; margin-bottom: 16px;">
          <div style="font-size: 12px; color: var(--text-secondary);">Total INR ({{ $userBuys ? 'You pay' : 'You receive' }})</div>
          <div style="font-size: 24px; color: var(--gold); font-family: 'Cormorant Garamond';" id="inr-display">₹{{ number_format($offer->min_trade_usc * $offer->price_per_usdt_inr, 2) }}</div>
        </div>
        
        <button type="submit" class="form-button" onclick="return confirm('Confirm trade for the entered amount?')">
          {{ $userBuys ? 'Buy USC' : 'Sell USC' }} Now
        </button>
      </form>
      
      <div style="margin-top: 16px; padding: 12px; background: rgba(245,158,11,0.05); border-radius: 6px; font-size: 12px; color: var(--text-secondary); line-height: 1.5;">
        @if($userBuys)
          <strong>You'll receive USC after:</strong><br>
          1. Trade starts (escrow locks seller's USC)<br>
          2. You pay INR via {{ strtoupper($offer->payment_methods) }}<br>
          3. You mark payment sent<br>
          4. Seller confirms · USC released (minus 0.5% fee)
        @else
          <strong>Trade flow:</strong><br>
          1. Your USC locked in escrow<br>
          2. Buyer pays you INR via {{ strtoupper($offer->payment_methods) }}<br>
          3. Buyer marks payment sent<br>
          4. You confirm receipt · USC released (minus 0.5% fee)
        @endif
      </div>
    </div>
  </div>
</div>

<script>
const price = {{ $offer->price_per_usdt_inr }};
function updateInr() {
  const amount = parseFloat(document.getElementById('amount-input').value) || 0;
  const inr = amount * price;
  document.getElementById('inr-display').textContent = '₹' + inr.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}
</script>
@endsection
