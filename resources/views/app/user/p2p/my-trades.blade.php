@extends('app.layouts.authenticated')

@section('title', 'My P2P Trades')
@section('page-title', 'My Trades')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>My Trades</h1>
    <p style="color: var(--text-secondary);">Active and completed P2P trades</p>
  </div>
  <a href="{{ route('app.user.p2p.marketplace') }}" class="form-button" style="width: auto; padding: 10px 20px;">Marketplace</a>
</div>

<div class="card">
  @if($trades->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">🔄</div>
      <p style="margin-top: 12px;">No trades yet</p>
      <a href="{{ route('app.user.p2p.marketplace') }}" class="form-button" style="width: auto; padding: 10px 24px; display: inline-block; margin-top: 16px;">Browse Offers</a>
    </div>
  @else
  <div style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Reference</th>
          <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Counterparty</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">My Role</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Amount</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Total INR</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Status</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">When</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Action</th>
        </tr>
      </thead>
      <tbody>
        @foreach($trades as $trade)
        @php
          $isMaker = $trade->maker_user_id === $userId;
          $counterparty = $isMaker ? $trade->taker_name : $trade->maker_name;
          // Determine if user is buyer or seller
          $isBuyer = ($trade->trade_type === 'buy' && !$isMaker) || ($trade->trade_type === 'sell' && $isMaker);
          $myRole = $isBuyer ? 'BUYER' : 'SELLER';
        @endphp
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $trade->reference }}</td>
          <td style="padding: 10px;">{{ $counterparty }}</td>
          <td style="padding: 10px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $isBuyer ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' }}; color: {{ $isBuyer ? 'var(--success)' : 'var(--error)' }};">
              {{ $myRole }}
            </span>
          </td>
          <td style="padding: 10px; text-align: right;">{{ number_format($trade->amount_usc) }} USC</td>
          <td style="padding: 10px; text-align: right; color: var(--gold);">₹{{ number_format($trade->total_inr_paise / 100, 2) }}</td>
          <td style="padding: 10px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $trade->status === 'completed' ? 'rgba(16,185,129,0.1)' : ($trade->status === 'disputed' || $trade->status === 'cancelled' ? 'rgba(239,68,68,0.1)' : 'rgba(245,158,11,0.1)') }}; color: {{ $trade->status === 'completed' ? 'var(--success)' : ($trade->status === 'disputed' || $trade->status === 'cancelled' ? 'var(--error)' : 'var(--warning)') }};">
              {{ strtoupper(str_replace('_', ' ', $trade->status)) }}
            </span>
          </td>
          <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($trade->created_at)->diffForHumans() }}</td>
          <td style="padding: 10px; text-align: center;">
            <a href="{{ route('app.user.p2p.trade-detail', $trade->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 4px 12px; border-radius: 4px; text-decoration: none; font-size: 11px;">View</a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection
