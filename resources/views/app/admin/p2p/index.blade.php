@extends('app.layouts.authenticated')

@section('title', 'P2P Dashboard · Aurum Admin')
@section('page-title', 'P2P Trading Dashboard')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>P2P Trading</h1>
    <p style="color: var(--text-secondary);">Peer-to-peer USDT ↔ INR trading · 0.5% platform fee · KYC required</p>
  </div>
  <div style="display: flex; gap: 8px;">
    <a href="{{ route('app.admin.p2p.offers') }}" class="form-button" style="width: auto; padding: 10px 20px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold);">Offers</a>
    <a href="{{ route('app.admin.p2p.trades') }}" class="form-button" style="width: auto; padding: 10px 20px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold);">Trades</a>
    <a href="{{ route('app.admin.p2p.disputes') }}" class="form-button" style="width: auto; padding: 10px 20px;">Disputes</a>
  </div>
</div>

{{-- Stats Grid --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Open Offers</div>
    <div class="stat-value" style="color: var(--gold);">{{ $stats['open_offers'] }}</div>
    <div class="stat-extra">of {{ $stats['total_offers'] }} total</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Active Trades</div>
    <div class="stat-value" style="color: var(--warning);">{{ $stats['active_trades'] }}</div>
    <div class="stat-extra">In progress</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Completed Trades</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['completed_trades'] }}</div>
    <div class="stat-extra">of {{ $stats['total_trades'] }} total</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Open Disputes</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['open_disputes'] }}</div>
    <div class="stat-extra">Need resolution</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Volume</div>
    <div class="stat-value">${{ number_format($stats['total_volume_usc'] / 100, 2) }}</div>
    <div class="stat-extra">Completed</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Platform Fees</div>
    <div class="stat-value" style="color: var(--gold);">${{ number_format($stats['total_volume_usc'] * 0.005 / 100, 2) }}</div>
    <div class="stat-extra">@ 0.5% rate</div>
  </div>
</div>

{{-- Test P2P Creator --}}
<div class="card" style="margin-top: 24px; background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
  <h2>🧪 Create Test P2P Offer</h2>
  <p style="color: var(--text-secondary); font-size: 13px;">Simulate P2P offer · Test matching flow</p>
  
  <form method="POST" action="{{ route('app.admin.p2p.create-test') }}" style="margin-top: 16px;">
    @csrf
    <div style="display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: 12px; align-items: end;">
      <div>
        <label class="form-label">User (must be KYC verified)</label>
        <select name="user_id" class="form-input" required>
          <option value="">Select user...</option>
          @foreach(\DB::table('aurum_users')->where('is_kyc_verified', 1)->orderBy('name')->get() as $user)
            <option value="{{ $user->id }}">{{ $user->name }} ✓ KYC</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="form-label">Type</label>
        <select name="type" class="form-input">
          <option value="sell">SELL USC</option>
          <option value="buy">BUY USC</option>
        </select>
      </div>
      <div>
        <label class="form-label">Amount (USC)</label>
        <input type="number" name="amount_usc" class="form-input" value="100000" min="1" step="0.01" required>
      </div>
      <div>
        <label class="form-label">Price (₹/USC)</label>
        <input type="number" name="price_per_usc_inr" class="form-input" value="0.835" min="0.01" step="0.01" required>
      </div>
      <div>
        <button type="submit" class="form-button" style="padding: 14px 20px;">+ Create</button>
      </div>
    </div>
    <small style="color: var(--text-muted); font-size: 12px; margin-top: 8px; display: block;">
      Only KYC-verified users shown · SELL offers lock wallet USDT
    </small>
  </form>
</div>

{{-- Recent Offers --}}
<div class="card" style="margin-top: 24px;">
  <h2>Recent Offers ({{ $recentOffers->count() }})</h2>
  
  @if($recentOffers->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">🔁</div>
      <p style="margin-top: 12px;">No P2P offers yet</p>
      <p style="font-size: 12px; margin-top: 8px;">Create test offer above</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Reference</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">User</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Type</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Amount</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Available</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Price (₹)</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Pay Method</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Status</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">When</th>
          </tr>
        </thead>
        <tbody>
          @foreach($recentOffers as $offer)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $offer->reference }}</td>
            <td style="padding: 10px;">{{ $offer->user_name }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $offer->type === 'buy' ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' }}; color: {{ $offer->type === 'buy' ? 'var(--success)' : 'var(--error)' }};">
                {{ strtoupper($offer->type) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right;">{{ number_format($offer->amount_usc) }} USC</td>
            <td style="padding: 10px; text-align: right; color: var(--gold);">{{ number_format($offer->available_usc) }} USC</td>
            <td style="padding: 10px; text-align: right; color: var(--gold); font-weight: 500;">₹{{ number_format($offer->price_per_usdt_inr, 4) }}/USC</td>
            <td style="padding: 10px; text-align: center; color: var(--text-secondary); font-size: 11px;">{{ strtoupper($offer->payment_methods) }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $offer->status === 'open' ? 'rgba(16,185,129,0.1)' : 'rgba(245,158,11,0.1)' }}; color: {{ $offer->status === 'open' ? 'var(--success)' : 'var(--warning)' }};">
                {{ strtoupper($offer->status) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($offer->created_at)->diffForHumans() }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>

{{-- Recent Trades --}}
<div class="card" style="margin-top: 24px;">
  <h2>Recent Trades ({{ $recentTrades->count() }})</h2>
  
  @if($recentTrades->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <p>No trades yet</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Reference</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Maker</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Taker</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Type</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Amount</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Total ₹</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Status</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">When</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($recentTrades as $trade)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $trade->reference }}</td>
            <td style="padding: 10px;">{{ $trade->maker_name }}</td>
            <td style="padding: 10px;">{{ $trade->taker_name }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $trade->trade_type === 'buy' ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' }}; color: {{ $trade->trade_type === 'buy' ? 'var(--success)' : 'var(--error)' }};">
                {{ strtoupper($trade->trade_type) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right;">{{ number_format($trade->amount_usc) }} USC</td>
            <td style="padding: 10px; text-align: right; color: var(--gold);">₹{{ number_format($trade->total_inr_paise / 100, 2) }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $trade->status === 'completed' ? 'rgba(16,185,129,0.1)' : ($trade->status === 'disputed' ? 'rgba(239,68,68,0.1)' : 'rgba(245,158,11,0.1)') }}; color: {{ $trade->status === 'completed' ? 'var(--success)' : ($trade->status === 'disputed' ? 'var(--error)' : 'var(--warning)') }};">
                {{ strtoupper(str_replace('_', ' ', $trade->status)) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($trade->created_at)->diffForHumans() }}</td>
            <td style="padding: 10px; text-align: center;">
              <a href="{{ route('app.admin.p2p.trade-detail', $trade->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 4px 12px; border-radius: 4px; text-decoration: none; font-size: 11px;">View</a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
