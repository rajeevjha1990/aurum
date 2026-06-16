@extends('app.layouts.authenticated')

@section('title', 'Live MT5 · Aurum Admin')
@section('page-title', 'Live MT5 Dashboard')

@section('content')
<div style="margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>MT5 Live Trading</h1>
    <p style="color: var(--text-secondary);">Real-time data from Exness · XAUUSDc</p>
  </div>
  <div style="display: flex; gap: 12px;">
    <a href="{{ route('app.admin.mt5.order.new') }}" class="form-button" style="width: auto; padding: 10px 20px;">+ New Order</a>
    <a href="{{ route('app.admin.mt5.orders') }}" class="form-button" style="width: auto; padding: 10px 20px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold);">Orders</a>
  </div>
</div>

{{-- Connection Status --}}
<div class="card" style="margin-bottom: 24px; display: flex; align-items: center; gap: 16px;">
  <div id="status-indicator" style="width: 14px; height: 14px; border-radius: 50%; background: {{ $isAlive ? 'var(--success)' : 'var(--error)' }}; box-shadow: 0 0 12px {{ $isAlive ? 'var(--success)' : 'var(--error)' }};"></div>
  <div>
    <div style="font-weight: 500; font-size: 18px;" id="status-text">
      {{ $isAlive ? 'EA Connected · Live' : 'EA Disconnected' }}
    </div>
    <div style="color: var(--text-secondary); font-size: 13px;" id="status-detail">
      @if($latestHeartbeat)
        Last heartbeat: <span id="heartbeat-ago">{{ $secondsSinceHeartbeat }}s ago</span> · 
        Symbol: {{ $latestHeartbeat->symbol ?? 'XAUUSDc' }} · 
        EA v{{ $latestHeartbeat->ea_version ?? '1.0' }}
      @else
        No heartbeat received yet
      @endif
    </div>
  </div>
</div>

{{-- Live Price Card --}}
<div class="card" style="margin-bottom: 24px; background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
  <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; align-items: center;">
    <div>
      <div class="stat-label">Symbol</div>
      <div style="font-size: 22px; color: var(--gold); font-family: 'Cormorant Garamond', serif;">{{ $latestTick->symbol ?? 'XAUUSDc' }}</div>
    </div>
    <div>
      <div class="stat-label">Bid (Sell at)</div>
      <div style="font-size: 32px; color: var(--error); font-weight: 500;" id="live-bid">
        {{ $latestTick ? number_format($latestTick->bid, 2) : '—' }}
      </div>
    </div>
    <div>
      <div class="stat-label">Ask (Buy at)</div>
      <div style="font-size: 32px; color: var(--success); font-weight: 500;" id="live-ask">
        {{ $latestTick ? number_format($latestTick->ask, 2) : '—' }}
      </div>
    </div>
    <div>
      <div class="stat-label">Spread</div>
      <div style="font-size: 32px; color: var(--gold); font-weight: 500;" id="live-spread">
        {{ $latestTick ? number_format($latestTick->spread_pips, 1) : '—' }}<span style="font-size: 16px;"> pips</span>
      </div>
    </div>
  </div>
  <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border); color: var(--text-secondary); font-size: 12px;">
    Last tick: <span id="tick-time">{{ $latestTick ? $latestTick->tick_time : 'No data' }}</span>
  </div>
</div>

{{-- Account State --}}
<h2 style="margin-bottom: 16px;">Account State</h2>
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Balance</div>
    <div class="stat-value" id="acc-balance">
      ${{ $latestAccount ? number_format($latestAccount->balance, 2) : '—' }}
    </div>
    <div class="stat-extra">{{ $latestAccount->currency ?? 'USD' }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Equity</div>
    <div class="stat-value" id="acc-equity">
      ${{ $latestAccount ? number_format($latestAccount->equity, 2) : '—' }}
    </div>
    <div class="stat-extra">Live</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Free Margin</div>
    <div class="stat-value" id="acc-free-margin">
      ${{ $latestAccount ? number_format($latestAccount->free_margin, 2) : '—' }}
    </div>
    <div class="stat-extra">Available</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Floating P&L</div>
    <div class="stat-value" id="acc-pnl" style="color: {{ ($latestAccount && $latestAccount->floating_pnl >= 0) ? 'var(--success)' : 'var(--error)' }};">
      ${{ $latestAccount ? number_format($latestAccount->floating_pnl, 2) : '—' }}
    </div>
    <div class="stat-extra">Unrealized</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Margin Used</div>
    <div class="stat-value">
      ${{ $latestAccount ? number_format($latestAccount->margin, 2) : '—' }}
    </div>
    <div class="stat-extra">In trades</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Open Positions</div>
    <div class="stat-value" id="acc-positions">
      {{ $latestAccount ? $latestAccount->open_positions_count : '—' }}
    </div>
    <div class="stat-extra">Total (all magic)</div>
  </div>
</div>

{{-- Order Queue Summary --}}
<h2 style="margin-bottom: 16px; margin-top: 24px;">Order Queue</h2>
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Pending Orders</div>
    <div class="stat-value">{{ $pendingOrders }}</div>
    <div class="stat-extra">Awaiting EA</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Today Total</div>
    <div class="stat-value">{{ $todayOrders }}</div>
    <div class="stat-extra">Orders queued</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Today Executed</div>
    <div class="stat-value" style="color: var(--success);">{{ $todayExecuted }}</div>
    <div class="stat-extra">Successfully filled</div>
  </div>
</div>

{{-- Account Details --}}
@if($latestAccount)
<div class="card" style="margin-top: 24px;">
  <h2>Account Details</h2>
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-top: 16px;">
    <div>
      <div style="color: var(--text-secondary); font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 4px;">Login</div>
      <div style="font-family: monospace;">{{ $latestAccount->account_login }}</div>
    </div>
    <div>
      <div style="color: var(--text-secondary); font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 4px;">Broker</div>
      <div>{{ $latestAccount->broker }}</div>
    </div>
    <div>
      <div style="color: var(--text-secondary); font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 4px;">Server</div>
      <div>{{ $latestAccount->server }}</div>
    </div>
    <div>
      <div style="color: var(--text-secondary); font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 4px;">Trade Allowed</div>
      <div>{{ $latestAccount->trade_allowed ? '✓ Yes' : '✗ No' }}</div>
    </div>
  </div>
</div>
@endif
@endsection

@section('scripts')
<script>
// Auto-update live data every 2 seconds
let prevBid = null;
let prevAsk = null;

function updateLiveData() {
  fetch('{{ route("app.admin.mt5.live-data") }}', {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(r => r.json())
  .then(data => {
    // Status indicator
    const indicator = document.getElementById('status-indicator');
    const statusText = document.getElementById('status-text');
    const heartbeatAgo = document.getElementById('heartbeat-ago');
    
    if (data.is_alive) {
      indicator.style.background = 'var(--success)';
      indicator.style.boxShadow = '0 0 12px var(--success)';
      statusText.textContent = 'EA Connected · Live';
    } else {
      indicator.style.background = 'var(--error)';
      indicator.style.boxShadow = '0 0 12px var(--error)';
      statusText.textContent = 'EA Disconnected';
    }
    
    if (heartbeatAgo && data.seconds_since_heartbeat !== null) {
      heartbeatAgo.textContent = data.seconds_since_heartbeat + 's ago';
    }
    
    // Live price
    if (data.tick) {
      const bid = parseFloat(data.tick.bid);
      const ask = parseFloat(data.tick.ask);
      const spread = parseFloat(data.tick.spread_pips);
      
      const bidEl = document.getElementById('live-bid');
      const askEl = document.getElementById('live-ask');
      
      // Color flash on change
      if (prevBid !== null && bid !== prevBid) {
        bidEl.style.transition = 'background 0.3s';
        bidEl.style.background = bid > prevBid ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)';
        setTimeout(() => { bidEl.style.background = 'transparent'; }, 500);
      }
      if (prevAsk !== null && ask !== prevAsk) {
        askEl.style.transition = 'background 0.3s';
        askEl.style.background = ask > prevAsk ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)';
        setTimeout(() => { askEl.style.background = 'transparent'; }, 500);
      }
      
      bidEl.textContent = bid.toFixed(2);
      askEl.textContent = ask.toFixed(2);
      document.getElementById('live-spread').innerHTML = spread.toFixed(1) + '<span style="font-size: 16px;"> pips</span>';
      document.getElementById('tick-time').textContent = data.tick.tick_time;
      
      prevBid = bid;
      prevAsk = ask;
    }
    
    // Account state
    if (data.account) {
      document.getElementById('acc-balance').textContent = '$' + parseFloat(data.account.balance).toLocaleString('en-US', {minimumFractionDigits: 2});
      document.getElementById('acc-equity').textContent = '$' + parseFloat(data.account.equity).toLocaleString('en-US', {minimumFractionDigits: 2});
      document.getElementById('acc-free-margin').textContent = '$' + parseFloat(data.account.free_margin).toLocaleString('en-US', {minimumFractionDigits: 2});
      
      const pnlEl = document.getElementById('acc-pnl');
      const pnl = parseFloat(data.account.floating_pnl);
      pnlEl.textContent = '$' + pnl.toLocaleString('en-US', {minimumFractionDigits: 2});
      pnlEl.style.color = pnl >= 0 ? 'var(--success)' : 'var(--error)';
      
      document.getElementById('acc-positions').textContent = data.account.open_positions_count;
    }
  })
  .catch(err => console.error('Live update error:', err));
}

// Update every 2 seconds
setInterval(updateLiveData, 2000);
</script>
@endsection
