@extends('app.layouts.authenticated')

@section('title', 'New Order · MT5')
@section('page-title', 'New Manual Order')

@section('content')
<div style="max-width: 700px; margin: 0 auto;">
  <div style="margin-bottom: 24px;">
    <a href="{{ route('app.admin.mt5.index') }}" style="color: var(--text-secondary);">← Back to Live MT5</a>
  </div>

  {{-- Current Price Reference --}}
  @if($latestTick)
  <div class="card" style="margin-bottom: 24px; background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
      <div>
        <div class="stat-label">Symbol</div>
        <div style="font-size: 20px; color: var(--gold);">{{ $latestTick->symbol }}</div>
      </div>
      <div>
        <div class="stat-label">Bid (SELL at)</div>
        <div style="font-size: 24px; color: var(--error);">{{ number_format($latestTick->bid, 2) }}</div>
      </div>
      <div>
        <div class="stat-label">Ask (BUY at)</div>
        <div style="font-size: 24px; color: var(--success);">{{ number_format($latestTick->ask, 2) }}</div>
      </div>
    </div>
  </div>
  @else
  <div class="alert alert-error">⚠ No live price data. EA may be disconnected. Order placement disabled.</div>
  @endif

  @if($account)
  <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin-bottom: 24px; font-size: 13px;">
    <div class="card" style="padding: 12px;">
      <div style="color: var(--text-secondary);">Free Margin</div>
      <div style="color: var(--gold); font-size: 18px; font-family: 'Cormorant Garamond';">${{ number_format($account->free_margin, 2) }}</div>
    </div>
    <div class="card" style="padding: 12px;">
      <div style="color: var(--text-secondary);">Balance</div>
      <div style="color: var(--gold); font-size: 18px; font-family: 'Cormorant Garamond';">${{ number_format($account->balance, 2) }}</div>
    </div>
    <div class="card" style="padding: 12px;">
      <div style="color: var(--text-secondary);">Equity</div>
      <div style="color: var(--gold); font-size: 18px; font-family: 'Cormorant Garamond';">${{ number_format($account->equity, 2) }}</div>
    </div>
  </div>
  @endif

  {{-- Order Form --}}
  <div class="card">
    <h2>Place Order</h2>
    <p style="color: var(--text-secondary); font-size: 13px; margin-bottom: 24px;">
      Magic: 20260515 · Max lot: 0.10 · Safety: SL required
    </p>

    <form method="POST" action="{{ route('app.admin.mt5.order.place') }}">
      @csrf
      
      <div class="form-group">
        <label class="form-label">Action</label>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
          <label style="display: flex; align-items: center; gap: 10px; padding: 16px; background: var(--bg); border: 2px solid var(--border); border-radius: 8px; cursor: pointer; transition: all 0.2s;" onclick="this.style.borderColor='var(--success)'; this.parentElement.querySelectorAll('label')[1].style.borderColor='var(--border)';">
            <input type="radio" name="action" value="OPEN_BUY" required checked style="accent-color: var(--success);">
            <div>
              <div style="color: var(--success); font-weight: 500; font-size: 16px;">BUY</div>
              <div style="font-size: 12px; color: var(--text-secondary);">Long position · profit when price rises</div>
            </div>
          </label>
          <label style="display: flex; align-items: center; gap: 10px; padding: 16px; background: var(--bg); border: 2px solid var(--border); border-radius: 8px; cursor: pointer;" onclick="this.style.borderColor='var(--error)'; this.parentElement.querySelectorAll('label')[0].style.borderColor='var(--border)';">
            <input type="radio" name="action" value="OPEN_SELL" style="accent-color: var(--error);">
            <div>
              <div style="color: var(--error); font-weight: 500; font-size: 16px;">SELL</div>
              <div style="font-size: 12px; color: var(--text-secondary);">Short position · profit when price falls</div>
            </div>
          </label>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Symbol</label>
        <input type="text" name="symbol" class="form-input" value="XAUUSDc" readonly>
      </div>

      <div class="form-group">
        <label class="form-label">Lot Size (0.01 - 0.10)</label>
        <input type="number" name="lot_size" class="form-input" value="0.01" min="0.01" max="0.10" step="0.01" required>
        <small style="color: var(--text-muted); font-size: 12px;">0.01 = micro lot (recommended for testing)</small>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
        <div class="form-group">
          <label class="form-label">Stop Loss (SL)</label>
          <input type="number" name="sl_price" class="form-input" step="0.01" required>
          <small style="color: var(--text-muted); font-size: 12px;">
            @if($latestTick)
              BUY: below {{ number_format($latestTick->ask, 2) }}<br>
              SELL: above {{ number_format($latestTick->bid, 2) }}
            @endif
          </small>
        </div>
        <div class="form-group">
          <label class="form-label">Take Profit (TP)</label>
          <input type="number" name="tp_price" class="form-input" step="0.01" required>
          <small style="color: var(--text-muted); font-size: 12px;">
            @if($latestTick)
              BUY: above {{ number_format($latestTick->ask, 2) }}<br>
              SELL: below {{ number_format($latestTick->bid, 2) }}
            @endif
          </small>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Comment (optional)</label>
        <input type="text" name="comment" class="form-input" placeholder="Manual test order" maxlength="50">
      </div>

      <div class="alert alert-error" style="background: rgba(245,158,11,0.1); border-color: rgba(245,158,11,0.3); color: var(--warning); margin-bottom: 16px; font-size: 13px;">
        ⚠ REAL MONEY · This order will execute on Exness REAL account. 
        Start with 0.01 lot · verify SL/TP carefully.
      </div>

      <button type="submit" class="form-button" {{ !$latestTick ? 'disabled' : '' }}>
        Queue Order →
      </button>
    </form>
  </div>
</div>
@endsection
