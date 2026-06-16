@extends('app.layouts.authenticated')

@section('title', 'P2P Marketplace')
@section('page-title', 'P2P Marketplace')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>P2P Marketplace</h1>
    <p style="color: var(--text-secondary);">Buy/Sell USC for INR · Price range ₹{{ $priceMin }} - ₹{{ $priceMax }} per USC</p>
  </div>
  <div style="display: flex; gap: 8px;">
    <a href="{{ route('app.user.p2p.my-offers') }}" class="form-button" style="width: auto; padding: 10px 20px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold);">My Offers</a>
    <a href="{{ route('app.user.p2p.my-trades') }}" class="form-button" style="width: auto; padding: 10px 20px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold);">My Trades</a>
    <a href="{{ route('app.user.p2p.create-offer') }}" class="form-button" style="width: auto; padding: 10px 20px;">+ Create Offer</a>
  </div>
</div>

{{-- Filters --}}
<div class="card" style="margin-bottom: 24px;">
  <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Type</label>
      <select name="type" class="form-input">
        <option value="all" {{ $filterType === 'all' ? 'selected' : '' }}>All</option>
        <option value="sell" {{ $filterType === 'sell' ? 'selected' : '' }}>I want to BUY USC (sellers)</option>
        <option value="buy" {{ $filterType === 'buy' ? 'selected' : '' }}>I want to SELL USC (buyers)</option>
      </select>
    </div>
    <div>
      <label class="form-label">Payment Method</label>
      <select name="method" class="form-input">
        <option value="all" {{ $filterMethod === 'all' ? 'selected' : '' }}>All</option>
        <option value="upi" {{ $filterMethod === 'upi' ? 'selected' : '' }}>UPI</option>
        <option value="bank_transfer" {{ $filterMethod === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
        <option value="imps" {{ $filterMethod === 'imps' ? 'selected' : '' }}>IMPS</option>
        <option value="neft" {{ $filterMethod === 'neft' ? 'selected' : '' }}>NEFT</option>
        <option value="cash" {{ $filterMethod === 'cash' ? 'selected' : '' }}>Cash</option>
      </select>
    </div>
    <div></div>
    <button type="submit" class="form-button" style="padding: 14px 20px;">Apply Filter</button>
  </form>
</div>

{{-- Offers Grid --}}
@if($offers->count() === 0)
<div class="card" style="text-align: center; padding: 60px 20px;">
  <div style="font-size: 48px; opacity: 0.3;">🛒</div>
  <h2 style="margin-top: 16px; color: var(--text-secondary);">No Offers Available</h2>
  <p style="color: var(--text-muted); margin-top: 8px;">Be the first to create an offer!</p>
  <a href="{{ route('app.user.p2p.create-offer') }}" class="form-button" style="width: auto; padding: 12px 24px; display: inline-block; margin-top: 20px;">+ Create Offer</a>
</div>
@else
<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 16px;">
  @foreach($offers as $offer)
  <div class="card" style="position: relative;">
    {{-- Type Badge --}}
    <div style="position: absolute; top: 16px; right: 16px;">
      <span style="padding: 4px 12px; border-radius: 50px; font-size: 11px; letter-spacing: 0.1em; background: {{ $offer->type === 'sell' ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)' }}; color: {{ $offer->type === 'sell' ? 'var(--success)' : 'var(--error)' }};">
        {{ $offer->type === 'sell' ? 'SELLING USC' : 'BUYING USC' }}
      </span>
    </div>
    
    {{-- Maker Info --}}
    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
      <div style="width: 40px; height: 40px; border-radius: 50%; background: var(--gold-soft); display: flex; align-items: center; justify-content: center; color: var(--gold); font-weight: bold;">
        {{ strtoupper(substr($offer->maker_name, 0, 1)) }}
      </div>
      <div>
        <div style="font-weight: 500;">{{ $offer->maker_name }}</div>
        <div style="font-size: 11px; color: var(--text-secondary);">
          @if($offer->total_trades)
            {{ $offer->total_trades }} trades · {{ $offer->completion_rate }}% completed
          @else
            New trader
          @endif
        </div>
      </div>
    </div>
    
    {{-- Price --}}
    <div style="padding: 12px; background: var(--bg); border-radius: 8px; margin-bottom: 12px;">
      <div style="font-size: 12px; color: var(--text-secondary);">Price per USC</div>
      <div style="font-size: 28px; color: var(--gold); font-family: 'Cormorant Garamond';">₹{{ number_format($offer->price_per_usdt_inr, 4) }}</div>
      <div style="font-size: 11px; color: var(--text-muted);">≈ ₹{{ number_format($offer->price_per_usdt_inr * 100, 2) }} per $1</div>
    </div>
    
    {{-- Stats --}}
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px;">
      <div>
        <div style="font-size: 11px; color: var(--text-secondary);">Available</div>
        <div style="font-size: 14px; color: var(--gold);">{{ number_format($offer->available_usc) }} USC</div>
      </div>
      <div>
        <div style="font-size: 11px; color: var(--text-secondary);">Min - Max</div>
        <div style="font-size: 14px;">{{ number_format($offer->min_trade_usc) }} - {{ number_format($offer->max_trade_usc) }}</div>
      </div>
    </div>
    
    {{-- Payment Method --}}
    <div style="margin-bottom: 16px;">
      <div style="font-size: 11px; color: var(--text-secondary);">Payment Method</div>
      <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; background: var(--bg); color: var(--gold);">
        {{ strtoupper($offer->payment_methods) }}
      </span>
    </div>
    
    {{-- Action --}}
    <a href="{{ route('app.user.p2p.view-offer', $offer->id) }}" class="form-button" style="display: block; text-align: center; text-decoration: none;">
      {{ $offer->type === 'sell' ? 'Buy USC' : 'Sell USC' }} →
    </a>
  </div>
  @endforeach
</div>
@endif
@endsection
