@extends('app.layouts.authenticated')

@section('title', 'Active Positions · MT5')
@section('page-title', 'Active Aurum Positions')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>Active Positions</h1>
    <p style="color: var(--text-secondary);">Live P&L · Real-time tick-based · Updates every 1s</p>
  </div>
  <div style="display: flex; gap: 12px;">
    <a href="{{ route('app.admin.mt5.index') }}" class="form-button" style="width: auto; padding: 10px 20px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold);">← Live MT5</a>
    <a href="{{ route('app.admin.mt5.history') }}" class="form-button" style="width: auto; padding: 10px 20px;">History →</a>
  </div>
</div>

{{-- Summary --}}
<div class="card" style="margin-bottom: 24px; background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
  <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px;">
    <div>
      <div class="stat-label">Open Positions</div>
      <div style="font-size: 32px; color: var(--gold); font-family: 'Cormorant Garamond', serif;" id="pos-count">
        {{ $activePositions->count() }}
      </div>
    </div>
    <div>
      <div class="stat-label">Total Floating P&L</div>
      <div style="font-size: 32px; font-family: 'Cormorant Garamond', serif;" id="total-pnl">
        ${{ number_format($totalFloatingPnl, 2) }}
      </div>
    </div>
    <div>
      <div class="stat-label">Latest Price</div>
      <div style="font-size: 22px; color: var(--gold); margin-top: 10px;" id="latest-price">—</div>
      <div style="font-size: 11px; color: var(--text-muted);" id="latest-spread">—</div>
    </div>
    <div>
      <div class="stat-label">Last Update</div>
      <div style="font-size: 18px; color: var(--text-secondary); margin-top: 10px;" id="last-update">Just now</div>
    </div>
  </div>
</div>

@if($activePositions->count() === 0)
<div class="card" id="empty-state" style="text-align: center; padding: 60px 20px;">
  <div style="font-size: 48px; opacity: 0.3;">📊</div>
  <h2 style="margin-top: 16px; color: var(--text-secondary);">No Active Positions</h2>
  <p style="color: var(--text-muted); margin-top: 8px;">Place an order to start tracking</p>
  <a href="{{ route('app.admin.mt5.order.new') }}" class="form-button" style="width: auto; padding: 12px 24px; display: inline-block; margin-top: 20px;">+ New Order</a>
</div>
@endif

<div class="card" id="positions-container" style="{{ $activePositions->count() === 0 ? 'display: none;' : '' }}">
  <h2>Open Positions</h2>
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Ticket</th>
          <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Symbol</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Direction</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Lot</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Open</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Current</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">SL</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">TP</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Pips</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">P&L</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Time</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Action</th>
        </tr>
      </thead>
      <tbody id="positions-tbody">
        @foreach($activePositions as $pos)
        <tr style="border-bottom: 1px solid var(--border);" data-ticket="{{ $pos->mt5_ticket }}">
          <td style="padding: 10px; font-family: monospace;">{{ $pos->mt5_ticket }}</td>
          <td style="padding: 10px;">{{ $pos->symbol }}</td>
          <td style="padding: 10px; text-align: center;">
            <span class="dir-badge" style="padding: 3px 10px; border-radius: 50px; font-size: 10px; letter-spacing: 0.1em; background: {{ $pos->direction === 'BUY' ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' }}; color: {{ $pos->direction === 'BUY' ? 'var(--success)' : 'var(--error)' }};">
              {{ $pos->direction }}
            </span>
          </td>
          <td style="padding: 10px; text-align: right;">{{ $pos->lot_size }}</td>
          <td class="open-price" style="padding: 10px; text-align: right;" data-value="{{ $pos->open_price }}">{{ number_format($pos->open_price, 2) }}</td>
          <td class="current-price" style="padding: 10px; text-align: right; color: var(--gold);">—</td>
          <td style="padding: 10px; text-align: right; color: var(--error);">{{ $pos->sl_price ? number_format($pos->sl_price, 2) : '—' }}</td>
          <td style="padding: 10px; text-align: right; color: var(--success);">{{ $pos->tp_price ? number_format($pos->tp_price, 2) : '—' }}</td>
          <td class="pnl-pips" style="padding: 10px; text-align: right;">—</td>
          <td class="pnl-amount" style="padding: 10px; text-align: right; font-weight: 500;">—</td>
          <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">
            {{ \Carbon\Carbon::parse($pos->opened_at)->diffForHumans() }}
          </td>
          <td style="padding: 10px; text-align: center;">
            <form action="{{ route('app.admin.mt5.position.close') }}" method="POST" style="display: inline;">
              @csrf
              <input type="hidden" name="mt5_ticket" value="{{ $pos->mt5_ticket }}">
              <button type="submit" onclick="return confirm('Close position #{{ $pos->mt5_ticket }}?')" style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: var(--error); padding: 4px 12px; border-radius: 4px; cursor: pointer; font-size: 11px;">
                Close
              </button>
            </form>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection

@section('scripts')
<script>
let prevPnls = {};

function updatePositions() {
  fetch('{{ route("app.admin.mt5.positions.live-data") }}', {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(r => r.json())
  .then(data => {
    // Update count
    document.getElementById('pos-count').textContent = data.count;
    
    // Update total P&L with color
    const pnlEl = document.getElementById('total-pnl');
    const totalPnl = parseFloat(data.total_pnl);
    pnlEl.textContent = (totalPnl >= 0 ? '+$' : '-$') + Math.abs(totalPnl).toLocaleString('en-US', {minimumFractionDigits: 2});
    pnlEl.style.color = totalPnl >= 0 ? 'var(--success)' : 'var(--error)';
    
    // Update latest price display
    if (data.latest_tick) {
      const bid = parseFloat(data.latest_tick.bid);
      const ask = parseFloat(data.latest_tick.ask);
      const spread = parseFloat(data.latest_tick.spread_pips);
      
      document.getElementById('latest-price').innerHTML = 
        '<span style="color: var(--error);">' + bid.toFixed(2) + '</span> / ' +
        '<span style="color: var(--success);">' + ask.toFixed(2) + '</span>';
      document.getElementById('latest-spread').textContent = 'Spread: ' + spread.toFixed(1) + ' pips';
    }
    
    // Update last update time
    document.getElementById('last-update').textContent = new Date().toLocaleTimeString();
    
    // Update each position row
    if (data.positions && data.positions.length > 0) {
      document.getElementById('positions-container').style.display = '';
      
      data.positions.forEach(pos => {
        const row = document.querySelector('tr[data-ticket="' + pos.mt5_ticket + '"]');
        if (!row) return;
        
        const currentPrice = parseFloat(pos.current_price);
        const pnlPips = parseFloat(pos.floating_pnl_pips);
        const pnlAmount = parseFloat(pos.floating_pnl);
        
        // Current price
        const cpEl = row.querySelector('.current-price');
        cpEl.textContent = currentPrice.toFixed(2);
        
        // Pips
        const pipsEl = row.querySelector('.pnl-pips');
        pipsEl.textContent = (pnlPips > 0 ? '+' : '') + pnlPips.toFixed(1);
        pipsEl.style.color = pnlPips >= 0 ? 'var(--success)' : 'var(--error)';
        
        // P&L amount with flash on change
        const pnlEl = row.querySelector('.pnl-amount');
        const ticket = pos.mt5_ticket;
        const prev = prevPnls[ticket];
        
        pnlEl.textContent = (pnlAmount >= 0 ? '+$' : '-$') + Math.abs(pnlAmount).toFixed(2);
        pnlEl.style.color = pnlAmount >= 0 ? 'var(--success)' : 'var(--error)';
        
        if (prev !== undefined && pnlAmount !== prev) {
          pnlEl.style.transition = 'background 0.3s';
          pnlEl.style.background = pnlAmount > prev ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)';
          setTimeout(() => { pnlEl.style.background = 'transparent'; }, 500);
        }
        prevPnls[ticket] = pnlAmount;
      });
    }
    
    // Check if any positions added/removed (reload)
    const currentRows = document.querySelectorAll('#positions-tbody tr').length;
    if (currentRows !== data.count) {
      setTimeout(() => location.reload(), 1000);
    }
  })
  .catch(err => console.error('Update error:', err));
}

// Initial load
updatePositions();

// Update every 1 second (matches tick frequency)
setInterval(updatePositions, 1000);
</script>
@endsection
