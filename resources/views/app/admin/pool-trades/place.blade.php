@extends('app.layouts.authenticated')
@section('title', 'Place Pool Trade')
@section('page-title', 'Place Manual Pool Trade')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.pool-trades') }}" style="color: var(--text-secondary);">← Back to Pool Trades</a>
  <h1 style="margin-top: 8px;">Manual Pool Trade</h1>
  <p style="color: var(--text-secondary);">Create pool trade without signal · For market conditions where you spot opportunity</p>
</div>

@if(!$compositionNow || $compositionNow['eligible_count'] === 0)
<div class="card" style="background: rgba(239,68,68,0.05); border: 1px solid var(--error);">
  <h3 style="color: var(--error);">⚠ No Eligible Users</h3>
  <p style="margin-top: 8px;">Need users with: auto_trade ON · KYC verified · balance ≥ 10,000 USC</p>
</div>
@else

<div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 24px;">

  {{-- LEFT: Form --}}
  <div class="card">
    <h3>Trade Details</h3>
    
    @if($currentPrice)
    <div style="padding: 12px; background: var(--bg); border-radius: 6px; margin-top: 12px;">
      <div style="font-size: 11px; color: var(--text-muted);">Current Market</div>
      <div style="display: flex; gap: 16px; margin-top: 6px;">
        <div>
          <span style="font-family: monospace;">BID:</span> 
          <span style="color: var(--success); font-family: monospace;">${{ number_format($currentPrice->bid, 2) }}</span>
        </div>
        <div>
          <span style="font-family: monospace;">ASK:</span> 
          <span style="color: var(--error); font-family: monospace;">${{ number_format($currentPrice->ask, 2) }}</span>
        </div>
      </div>
    </div>
    @endif
    
    <form method="POST" action="{{ route('app.admin.pool-trades.place-manual') }}" style="margin-top: 16px;">
      @csrf
      
      <div class="form-group">
        <label class="form-label">Direction</label>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
          <label>
            <input type="radio" name="direction" value="buy" required style="display: none;" id="buy-r" checked>
            <div onclick="document.getElementById('buy-r').checked = true; this.style.background='rgba(45,157,107,0.2)'; document.querySelector('label[for=sell-r] > div').style.background='rgba(45,157,107,0.05)';" style="padding: 14px; background: rgba(45,157,107,0.2); border: 2px solid var(--success); border-radius: 6px; text-align: center; color: var(--success); font-weight: 600; cursor: pointer;">
              BUY
            </div>
          </label>
          <label for="sell-r">
            <input type="radio" name="direction" value="sell" required style="display: none;" id="sell-r">
            <div onclick="document.getElementById('sell-r').checked = true; this.style.background='rgba(208,69,69,0.2)'; document.querySelector('label > div[onclick*=buy-r]').style.background='rgba(45,157,107,0.05)';" style="padding: 14px; background: rgba(208,69,69,0.05); border: 2px solid var(--error); border-radius: 6px; text-align: center; color: var(--error); font-weight: 600; cursor: pointer;">
              SELL
            </div>
          </label>
        </div>
      </div>
      
      <div class="form-group">
        <label class="form-label">Entry Price</label>
        <input type="number" name="entry_price" class="form-input" step="0.01" value="{{ $currentPrice ? number_format($currentPrice->ask, 2, '.', '') : '' }}" required>
      </div>
      
      <div class="form-group">
        <label class="form-label">Stop Loss (optional)</label>
        <input type="number" name="sl_price" class="form-input" step="0.01" placeholder="e.g. {{ $currentPrice ? number_format($currentPrice->ask - 5, 2) : '0' }}">
      </div>
      
      <div class="form-group">
        <label class="form-label">Take Profit (optional)</label>
        <input type="number" name="tp_price" class="form-input" step="0.01" placeholder="e.g. {{ $currentPrice ? number_format($currentPrice->ask + 10, 2) : '0' }}">
      </div>
      
      <button type="submit" onclick="return confirm('Create pool trade proposal for {{ $compositionNow['eligible_count'] }} users · lot {{ $compositionNow['pool_lot_size'] }}?')" class="form-button">
        Create Pool Trade Proposal
      </button>
      <small style="display: block; margin-top: 8px; color: var(--text-muted); font-size: 11px;">After creation: approve → margins locked → place on MT5 → mark executed</small>
    </form>
  </div>
  
  {{-- RIGHT: Composition Preview --}}
  <div class="card">
    <h3>Pool Composition Preview</h3>
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 12px;">
      <div>
        <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.14em;">members</div>
        <div style="font-size: 32px; color: var(--gold); margin-top: 4px;">{{ $compositionNow['eligible_count'] }}</div>
      </div>
      <div>
        <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.14em;">capital</div>
        <div style="font-size: 24px; margin-top: 4px;">{{ number_format($compositionNow['total_capital_usc']) }}</div>
        <div style="font-size: 10px; color: var(--text-muted);">USC</div>
      </div>
      <div>
        <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.14em;">pool lot</div>
        <div style="font-size: 32px; color: var(--success); margin-top: 4px;">{{ $compositionNow['pool_lot_size'] }}</div>
      </div>
    </div>
    
    <table style="margin-top: 20px;">
      <thead>
        <tr>
          <th>User</th>
          <th style="text-align: right;">Available</th>
          <th style="text-align: right;">%</th>
          <th style="text-align: right;">Virtual Lot</th>
          <th style="text-align: right;">Margin</th>
        </tr>
      </thead>
      <tbody>
        @foreach($compositionNow['members'] as $m)
        <tr>
          <td>{{ $m['user_name'] }}</td>
          <td style="text-align: right; font-family: monospace;">{{ number_format($m['available_at_time_usc']) }}</td>
          <td style="text-align: right; font-family: monospace;">{{ $m['share_percent'] }}%</td>
          <td style="text-align: right; font-family: monospace; color: var(--gold);">{{ $m['virtual_lot'] }}</td>
          <td style="text-align: right; font-family: monospace;">{{ number_format($m['margin_locked_usc']) }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
    
    <div style="margin-top: 16px; padding: 12px; background: rgba(245,158,11,0.08); border: 1px solid var(--warning); border-radius: 6px;">
      <strong style="color: var(--warning); font-size: 12px;">⚠ Note:</strong>
      <p style="font-size: 12px; margin-top: 4px; color: var(--text-secondary);">Composition is snapshot at proposal time · Margins locked on approval · Users notified at execution</p>
    </div>
  </div>

</div>

@endif

@endsection
