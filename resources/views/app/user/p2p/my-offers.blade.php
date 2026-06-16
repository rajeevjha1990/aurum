@extends('app.layouts.authenticated')

@section('title', 'My P2P Offers')
@section('page-title', 'My Offers')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>My Offers</h1>
    <p style="color: var(--text-secondary);">Your P2P offers · Active and historical</p>
  </div>
  <div style="display: flex; gap: 8px;">
    <a href="{{ route('app.user.p2p.marketplace') }}" class="form-button" style="width: auto; padding: 10px 20px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold);">Marketplace</a>
    <a href="{{ route('app.user.p2p.create-offer') }}" class="form-button" style="width: auto; padding: 10px 20px;">+ New Offer</a>
  </div>
</div>

<div class="card">
  @if($offers->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">📋</div>
      <p style="margin-top: 12px;">You haven't created any offers yet</p>
      <a href="{{ route('app.user.p2p.create-offer') }}" class="form-button" style="width: auto; padding: 10px 24px; display: inline-block; margin-top: 16px;">+ Create First Offer</a>
    </div>
  @else
  <div style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Reference</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Type</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Amount</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Available</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Price</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Method</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Status</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Action</th>
        </tr>
      </thead>
      <tbody>
        @foreach($offers as $offer)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $offer->reference }}</td>
          <td style="padding: 10px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $offer->type === 'sell' ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' }}; color: {{ $offer->type === 'sell' ? 'var(--success)' : 'var(--error)' }};">
              {{ strtoupper($offer->type) }}
            </span>
          </td>
          <td style="padding: 10px; text-align: right;">{{ number_format($offer->amount_usc) }} USC</td>
          <td style="padding: 10px; text-align: right; color: var(--gold);">{{ number_format($offer->available_usc) }} USC</td>
          <td style="padding: 10px; text-align: right;">₹{{ number_format($offer->price_per_usdt_inr, 4) }}</td>
          <td style="padding: 10px; text-align: center; font-size: 11px;">{{ strtoupper($offer->payment_methods) }}</td>
          <td style="padding: 10px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $offer->status === 'open' ? 'rgba(16,185,129,0.1)' : 'rgba(245,158,11,0.1)' }}; color: {{ $offer->status === 'open' ? 'var(--success)' : 'var(--warning)' }};">
              {{ strtoupper($offer->status) }}
            </span>
          </td>
          <td style="padding: 10px; text-align: center;">
            @if($offer->status === 'open')
              <form action="{{ route('app.user.p2p.cancel-offer', $offer->id) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" onclick="return confirm('Cancel this offer? Funds will be unlocked.')" style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: var(--error); padding: 4px 12px; border-radius: 4px; cursor: pointer; font-size: 11px;">Cancel</button>
              </form>
            @endif
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection
