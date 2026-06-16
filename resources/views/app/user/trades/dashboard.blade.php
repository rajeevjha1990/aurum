@extends('app.layouts.authenticated')
@section('title', 'Trade · XAUUSD')
@section('page-title', 'Trade')

@section('content')

{{-- ═══════════════════════ HEADER STRIP ═══════════════════════ --}}
<div style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 18px; margin-bottom: 18px;">
  
  {{-- LIVE PRICE CARD --}}
  <div class="price-card">
    <div style="display: flex; justify-content: space-between; align-items: start;">
      <div>
        <div class="price-symbol">XAUUSD</div>
        <div class="num-xs t-muted" style="margin-top: 4px;">gold spot · M15</div>
      </div>
      @if($currentPrice && (time() - strtotime($currentPrice['time'] ?? '')) < 300)
        <span class="pill pill-buy">
          <span class="live-dot"></span> live
        </span>
      @else
        <span class="pill" style="background: rgba(208,69,69,0.12); color: var(--error-bright);">market closed</span>
      @endif
    </div>

    @if($currentPrice)
    <div style="display: flex; align-items: baseline; gap: 18px; margin: 14px 0 0;">
      <div class="price-main t-buy">${{ number_format($currentPrice['ask'], 2) }}</div>
    </div>

    <div style="display: flex; gap: 22px; margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border-soft);">
      <div>
        <div class="num num-sm">${{ number_format($currentPrice['bid'], 2) }}</div>
        <div class="num-xs t-muted">bid</div>
      </div>
      <div>
        <div class="num num-sm">${{ number_format($currentPrice['ask'], 2) }}</div>
        <div class="num-xs t-muted">ask</div>
      </div>
      <div>
        <div class="num num-sm">{{ number_format($currentPrice['spread'], 2) }}</div>
        <div class="num-xs t-muted">spread</div>
      </div>
    </div>
    @else
    <div style="padding: 16px 0; text-align: center; color: var(--text-muted); font-size: 13px;">
      Waiting for market data
    </div>
    @endif
  </div>

  {{-- WALLET / ACCOUNT CARD --}}
  <div class="card" style="padding: 0;">
    <div class="card-header">
      <span class="card-title">Wallet</span>
      <span class="num-xs t-muted">USC native</span>
    </div>
    <div style="padding: 16px 18px; display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
      <div>
        <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">balance</div>
        <div class="num num-md">{{ number_format($wallet->balance_usc ?? 0) }} <span class="num-xs t-muted">USC</span></div>
      </div>
      <div>
        <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">available</div>
        <div class="num num-md t-buy">{{ number_format(($wallet->balance_usc ?? 0) - ($wallet->locked_usc ?? 0)) }} <span class="num-xs t-muted">USC</span></div>
      </div>
      <div>
        <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">locked</div>
        <div class="num num-md">{{ number_format($wallet->locked_usc ?? 0) }} <span class="num-xs t-muted">USC</span></div>
      </div>
      <div>
        <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">open p&l</div>
        <div class="num num-md {{ $floatingPnl >= 0 ? 't-buy' : 't-sell' }}">{{ $floatingPnl >= 0 ? '+' : '' }}{{ number_format($floatingPnl) }} <span class="num-xs t-muted">USC</span></div>
      </div>
    </div>
  </div>
</div>

{{-- ═══════════════════════ DAILY STATS ═══════════════════════ --}}
@if($dailyStats)
<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 18px;">
  <div class="stat-card">
    <div class="stat-label">trades today</div>
    <div class="stat-value">{{ $dailyStats->trades_count ?? 0 }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">today p&l</div>
    <div class="stat-value {{ ($dailyStats->total_pnl_usc ?? 0) >= 0 ? 't-buy' : 't-sell' }}">{{ ($dailyStats->total_pnl_usc ?? 0) >= 0 ? '+' : '' }}{{ number_format($dailyStats->total_pnl_usc ?? 0) }}</div>
    <div class="stat-extra">USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">fees paid</div>
    <div class="stat-value t-warn">{{ number_format($dailyStats->fees_paid_usc ?? 0) }}</div>
    <div class="stat-extra">USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">projected balance</div>
    <div class="stat-value">{{ number_format($projectedBalance ?? 0) }}</div>
    <div class="stat-extra">USC after open closes</div>
  </div>
</div>
@endif

{{-- ═══════════════════════ MAIN GRID · ORDER FORM + OPEN TRADES ═══════════════════════ --}}
<div style="display: grid; grid-template-columns: 380px 1fr; gap: 18px; margin-bottom: 18px;">

  {{-- ORDER ENTRY CARD --}}
  <div class="card" style="padding: 0;">
    <div class="card-header">
      <span class="card-title">Place order</span>
      <span class="num-xs t-muted">admin approval</span>
    </div>

    @if(!$currentPrice || (time() - strtotime($currentPrice['time'] ?? '')) > 300)
      <div style="padding: 24px 18px; text-align: center;">
        <i class="ti ti-alert-triangle" style="font-size: 32px; color: var(--warning);"></i>
        <p style="margin-top: 8px; color: var(--warning); font-size: 13px;">Market closed</p>
        <p style="margin-top: 4px; color: var(--text-muted); font-size: 11px;">Cannot place trades right now</p>
      </div>
    @else
      <form method="POST" action="{{ route('app.user.trade.submit-order') }}" style="padding: 18px;">
        @csrf

        {{-- BUY/SELL big toggle --}}
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 18px;">
          <button type="button" id="buy-btn" onclick="setDirection('buy')" class="btn" style="padding: 14px; background: var(--success); color: white; font-size: 15px; font-weight: 600; letter-spacing: 0.04em;">
            <i class="ti ti-arrow-up-right"></i> BUY
          </button>
          <button type="button" id="sell-btn" onclick="setDirection('sell')" class="btn btn-outline" style="padding: 14px; font-size: 15px; font-weight: 600; letter-spacing: 0.04em; color: var(--error-bright); border-color: var(--error); opacity: 0.55;">
            <i class="ti ti-arrow-down-right"></i> SELL
          </button>
        </div>
        <input type="hidden" name="order_type" id="order-type" value="buy">

        {{-- VOLUME --}}
        <div style="margin-bottom: 14px;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
            <span class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">volume</span>
            <span class="num-xs t-muted">~$10/pip per lot</span>
          </div>
          <input type="number" name="lot_size" class="form-input" id="lot-input" value="0.01" step="0.01" min="0.01" max="1.00" required oninput="calcRisk()" style="font-size: 22px; font-weight: 500; text-align: center; padding: 12px; font-family: 'Geist Mono', monospace;">
          <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; margin-top: 6px;">
            <button type="button" class="btn btn-outline" onclick="setLot(0.01)" style="padding: 5px; font-size: 10px;">0.01</button>
            <button type="button" class="btn btn-outline" onclick="setLot(0.05)" style="padding: 5px; font-size: 10px;">0.05</button>
            <button type="button" class="btn btn-outline" onclick="setLot(0.10)" style="padding: 5px; font-size: 10px;">0.10</button>
            <button type="button" class="btn btn-outline" onclick="setLot(0.25)" style="padding: 5px; font-size: 10px;">0.25</button>
          </div>
        </div>

        {{-- SL / TP --}}
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 14px;">
          <div>
            <div class="num-xs t-sell" style="text-transform: uppercase; letter-spacing: 0.14em; margin-bottom: 6px;">stop loss</div>
            <input type="number" name="sl_price" id="sl-input" class="form-input" step="0.01" placeholder="{{ number_format($currentPrice['ask'] - 5, 2) }}" oninput="calcRisk()" style="font-family: 'Geist Mono', monospace; border-color: var(--error); color: var(--error-bright);">
          </div>
          <div>
            <div class="num-xs t-buy" style="text-transform: uppercase; letter-spacing: 0.14em; margin-bottom: 6px;">take profit</div>
            <input type="number" name="tp_price" id="tp-input" class="form-input" step="0.01" placeholder="{{ number_format($currentPrice['ask'] + 10, 2) }}" oninput="calcRisk()" style="font-family: 'Geist Mono', monospace; border-color: var(--success); color: var(--success-bright);">
          </div>
        </div>

        {{-- RISK PREVIEW --}}
        <div style="padding: 12px 14px; background: var(--bg); border-radius: 8px; margin-bottom: 14px;">
          <div style="display: grid; gap: 6px; font-size: 12px;">
            <div style="display: flex; justify-content: space-between;">
              <span class="t-muted">Margin required</span>
              <span class="num t-gold" id="margin-display">~2,300 USC</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span class="t-muted">Risk if SL hit</span>
              <span class="num t-sell" id="risk-display">−</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span class="t-muted">Reward if TP hit</span>
              <span class="num t-buy" id="reward-display">+</span>
            </div>
            <div style="display: flex; justify-content: space-between; padding-top: 6px; border-top: 1px solid var(--border-soft);">
              <span class="t-muted">Risk : Reward</span>
              <span class="num t-buy" id="rr-display">1 : —</span>
            </div>
          </div>
        </div>

        <button type="submit" id="place-btn" class="btn" style="width: 100%; padding: 14px; background: var(--success); color: white; font-size: 14px; font-weight: 600; letter-spacing: 0.06em;">
          <i class="ti ti-send"></i> PLACE BUY ORDER
        </button>

        <div class="num-xs t-muted" style="text-align: center; margin-top: 10px; line-height: 1.5;">
          <i class="ti ti-shield-check" style="vertical-align: -1px; color: var(--success);"></i>
          Waits for admin approval before MT5
        </div>
      </form>
    @endif
  </div>

  {{-- OPEN TRADES TABLE --}}
  <div class="card" style="padding: 0;">
    <div class="card-header">
      <span class="card-title">Open positions</span>
      <span class="num-xs t-muted">{{ $openTrades->count() }} active</span>
    </div>

    @if($openTrades->count() === 0)
      <div style="padding: 60px 20px; text-align: center;">
        <i class="ti ti-chart-line" style="font-size: 48px; color: var(--text-faint);"></i>
        <p style="margin-top: 12px; color: var(--text-muted); font-size: 13px;">No open positions</p>
        <p style="margin-top: 4px; color: var(--text-faint); font-size: 11px;">Place an order to start trading</p>
      </div>
    @else
    <div style="overflow-x: auto;">
      <table>
        <thead>
          <tr>
            <th>Opened</th>
            <th>Direction</th>
            <th>Entry</th>
            <th>Lot</th>
            <th>Current</th>
            <th style="text-align: right;">Floating P&L</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach($openTrades as $trade)
          <tr data-trade-id="{{ $trade->id }}">
          
            <td class="num num-xs t-muted">{{ \Carbon\Carbon::parse($trade->opened_at)->format('H:i:s') }}</td>
            <td><span class="pill {{ $trade->trade_type === 'buy' ? 'pill-buy' : 'pill-sell' }}">{{ strtoupper($trade->trade_type) }}</span></td>
            <td class="num">${{ number_format($trade->entry_price, 2) }}</td>
            <td class="num">{{ $trade->lot_size }}</td>
            <td class="num">${{ number_format($trade->current_price ?? 0, 2) }}</td>
            <td class="num {{ $trade->floating_pnl_usc >= 0 ? 't-buy' : 't-sell' }}" style="text-align: right; font-weight: 500;">
              {{ $trade->floating_pnl_usc >= 0 ? '+' : '' }}{{ number_format($trade->floating_pnl_usc) }} USC
            </td>
            <td style="text-align: right;">
              <button type="button" onclick="openModifyModal({{ $trade->id }}, {{ $trade->trade_type === 'buy' ? 'true' : 'false' }}, {{ $trade->entry_price }}, {{ $trade->current_price ?? $trade->entry_price }}, {{ $trade->sl_price ?? 'null' }}, {{ $trade->tp_price ?? 'null' }})" class="btn btn-outline" style="padding: 4px 12px; font-size: 11px; margin-right: 4px;">
                <i class="ti ti-edit"></i> Modify
              </button>
              <form method="POST" action="{{ route('app.user.trade.close', $trade->id) }}" style="display: inline;">
                @csrf
                <button type="submit" onclick="return confirm('Close this position?')" class="btn btn-outline" style="padding: 4px 12px; font-size: 11px;">
                  <i class="ti ti-x"></i> Close
                </button>
              </form>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </div>
</div>

{{-- ═══════════════════════ PENDING ORDERS ═══════════════════════ --}}
@if($pendingOrders->count() > 0)
<div class="card" style="padding: 0; margin-bottom: 18px;">
  <div class="card-header">
    <span class="card-title">Pending approval</span>
    <span class="num-xs t-warn">{{ $pendingOrders->count() }} awaiting</span>
  </div>
  <div style="overflow-x: auto;">
    <table>
      <thead>
        <tr>
          <th>Submitted</th>
          <th>Direction</th>
          <th>Lot</th>
          <th>SL → TP</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        @foreach($pendingOrders as $order)
        <tr>
          <td class="num num-xs t-muted">{{ \Carbon\Carbon::parse($order->created_at)->diffForHumans() }}</td>
          <td><span class="pill {{ $order->order_type === 'buy' ? 'pill-buy' : 'pill-sell' }}">{{ strtoupper($order->order_type) }}</span></td>
          <td class="num">{{ $order->lot_size }}</td>
          <td class="num num-xs"><span class="t-sell">{{ $order->sl_price ? '$' . number_format($order->sl_price, 2) : '—' }}</span> / <span class="t-buy">{{ $order->tp_price ? '$' . number_format($order->tp_price, 2) : '—' }}</span></td>
          <td><span class="pill pill-warn">{{ strtoupper(str_replace('_', ' ', $order->approval_status)) }}</span></td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

{{-- ═══════════════════════ CLOSED TRADES TODAY ═══════════════════════ --}}
@if($closedTrades->count() > 0)
<div class="card" style="padding: 0;">
  <div class="card-header">
    <span class="card-title">Closed today</span>
    <span class="num-xs t-muted">{{ $closedTrades->count() }} trades</span>
  </div>
  <div style="overflow-x: auto;">
    <table>
      <thead>
        <tr>
          <th>Closed</th>
          <th>Direction</th>
          <th>Entry → Exit</th>
          <th>Lot</th>
          <th style="text-align: right;">Net P&L</th>
        </tr>
      </thead>
      <tbody>
        @foreach($closedTrades as $trade)
        <tr>
          <td class="num num-xs t-muted">{{ \Carbon\Carbon::parse($trade->closed_at)->format('H:i:s') }}</td>
          <td><span class="pill {{ $trade->trade_type === 'buy' ? 'pill-buy' : 'pill-sell' }}">{{ strtoupper($trade->trade_type) }}</span></td>
          <td class="num num-xs">${{ number_format($trade->entry_price, 2) }} → ${{ number_format($trade->exit_price, 2) }}</td>
          <td class="num">{{ $trade->lot_size }}</td>
          <td class="num {{ $trade->net_pnl_usc >= 0 ? 't-buy' : 't-sell' }}" style="text-align: right; font-weight: 500;">
            {{ $trade->net_pnl_usc >= 0 ? '+' : '' }}{{ number_format($trade->net_pnl_usc) }} USC
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

{{-- ═══════════════════════ SETTINGS LINK ═══════════════════════ --}}
<div style="margin-top: 18px; padding: 14px 18px; background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <div class="num num-sm">Trade settings</div>
    <div class="num-xs t-muted" style="margin-top: 2px;">
      Auto-trade: <span class="{{ $settings && $settings->auto_trade_enabled ? 't-buy' : 't-muted' }}">{{ $settings && $settings->auto_trade_enabled ? 'ON' : 'OFF' }}</span>
      · Margin call: {{ $settings ? number_format($settings->margin_call_threshold_usc ?? 50000) : '50,000' }} USC
      · Daily limit: {{ $settings ? number_format($settings->max_daily_loss_usc ?? 100000) : '100,000' }} USC
    </div>
  </div>
  <a href="{{ route('app.user.profile') }}" class="btn btn-outline" style="padding: 6px 14px; font-size: 12px;">
    <i class="ti ti-settings"></i> Settings
  </a>
</div>

<script>
const currentBid = {{ $currentPrice ? $currentPrice['bid'] : 0 }};
const currentAsk = {{ $currentPrice ? $currentPrice['ask'] : 0 }};
const CONTRACT_SIZE = 100;
const LEVERAGE = 100;

let direction = 'buy';

function setDirection(dir) {
  direction = dir;
  document.getElementById('order-type').value = dir;
  const buyBtn = document.getElementById('buy-btn');
  const sellBtn = document.getElementById('sell-btn');
  const placeBtn = document.getElementById('place-btn');
  
  if (dir === 'buy') {
    buyBtn.style.background = 'var(--success)';
    buyBtn.style.color = 'white';
    buyBtn.style.opacity = '1';
    buyBtn.className = 'btn';
    sellBtn.className = 'btn btn-outline';
    sellBtn.style.background = 'transparent';
    sellBtn.style.color = 'var(--error-bright)';
    sellBtn.style.opacity = '0.55';
    placeBtn.innerHTML = '<i class="ti ti-send"></i> PLACE BUY ORDER';
    placeBtn.style.background = 'var(--success)';
  } else {
    sellBtn.style.background = 'var(--error)';
    sellBtn.style.color = 'white';
    sellBtn.style.opacity = '1';
    sellBtn.className = 'btn';
    buyBtn.className = 'btn btn-outline';
    buyBtn.style.background = 'transparent';
    buyBtn.style.color = 'var(--success-bright)';
    buyBtn.style.opacity = '0.55';
    placeBtn.innerHTML = '<i class="ti ti-send"></i> PLACE SELL ORDER';
    placeBtn.style.background = 'var(--error)';
  }
  
  calcRisk();
}

function setLot(value) {
  document.getElementById('lot-input').value = value;
  calcRisk();
}

function calcRisk() {
  const lot = parseFloat(document.getElementById('lot-input').value) || 0;
  const slPrice = parseFloat(document.getElementById('sl-input').value) || 0;
  const tpPrice = parseFloat(document.getElementById('tp-input').value) || 0;
  const entryPrice = direction === 'buy' ? currentAsk : currentBid;
  
  // Margin: (price * contract * lot) / leverage * 100 (USC)
  const margin = ((entryPrice * CONTRACT_SIZE * lot) / LEVERAGE) * 100;
  document.getElementById('margin-display').textContent = '~' + Math.round(margin).toLocaleString() + ' USC';
  
  let riskUsc = 0, rewardUsc = 0;
  
  if (slPrice > 0 && entryPrice > 0) {
    const slDiff = direction === 'buy' ? (entryPrice - slPrice) : (slPrice - entryPrice);
    riskUsc = Math.round(slDiff * CONTRACT_SIZE * lot * 100);
    document.getElementById('risk-display').textContent = '−' + Math.abs(riskUsc).toLocaleString() + ' USC';
  } else {
    document.getElementById('risk-display').textContent = '−';
  }
  
  if (tpPrice > 0 && entryPrice > 0) {
    const tpDiff = direction === 'buy' ? (tpPrice - entryPrice) : (entryPrice - tpPrice);
    rewardUsc = Math.round(tpDiff * CONTRACT_SIZE * lot * 100);
    document.getElementById('reward-display').textContent = '+' + Math.abs(rewardUsc).toLocaleString() + ' USC';
  } else {
    document.getElementById('reward-display').textContent = '+';
  }
  
  if (riskUsc > 0 && rewardUsc > 0) {
    const rr = (rewardUsc / riskUsc).toFixed(2);
    document.getElementById('rr-display').textContent = '1 : ' + rr;
  } else {
    document.getElementById('rr-display').textContent = '1 : —';
  }
}

document.addEventListener('DOMContentLoaded', calcRisk);

// LIVE POLLING · Update price, wallet, open trades every 2 seconds
function fmtNum(n) { return new Intl.NumberFormat().format(n); }
function fmtPrice(n) { return '$' + new Intl.NumberFormat('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}).format(n); }

async function updateLiveData() {
  try {
    const res = await fetch('/app/api/user/live', { headers: { 'Accept': 'application/json' } });
    const d = await res.json();
    
    // Update live price card
    document.querySelectorAll('.price-main').forEach(el => { if (d.price) el.textContent = fmtPrice(d.price.ask); });
    
    // Update bid/ask/spread
    const priceCard = document.querySelector('.price-card');
    if (priceCard && d.price) {
      const nums = priceCard.querySelectorAll('.num-sm');
      if (nums[0]) nums[0].textContent = fmtPrice(d.price.bid);
      if (nums[1]) nums[1].textContent = fmtPrice(d.price.ask);
      if (nums[2]) nums[2].textContent = (d.price.ask - d.price.bid).toFixed(2);
    }
    
    // Update each open trade row
    if (d.trades) {
      const currentRowIds = Array.from(document.querySelectorAll('tr[data-trade-id]')).map(r => parseInt(r.getAttribute('data-trade-id')));
      const apiTradeIds = d.trades.map(t => t.id);
      
      // Check if trade count changed (new trade or closed trade) → reload page
      const newTrades = apiTradeIds.filter(id => !currentRowIds.includes(id));
      const removedTrades = currentRowIds.filter(id => !apiTradeIds.includes(id));
      
      if (newTrades.length > 0 || removedTrades.length > 0) {
        console.log('Trade count changed · reloading page');
        window.location.reload();
        return;
      }
      
      // Update existing rows
      d.trades.forEach(t => {
        const row = document.querySelector('tr[data-trade-id="' + t.id + '"]');
        if (row) {
          const tds = row.querySelectorAll('td');
          if (tds[4]) tds[4].textContent = fmtPrice(t.current);
          if (tds[5]) {
            tds[5].textContent = (t.pnl >= 0 ? '+' : '') + fmtNum(t.pnl) + ' USC';
            tds[5].className = 'num ' + (t.pnl >= 0 ? 't-buy' : 't-sell');
            tds[5].style.textAlign = 'right';
            tds[5].style.fontWeight = '500';
          }
        }
      });
    }
  } catch (e) { console.error('Live update failed', e); }
}
setInterval(updateLiveData, 2000);
</script>


{{-- MODIFY SL/TP MODAL --}}
<div id="modifyModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); z-index: 9999; align-items: center; justify-content: center;">
  <div class="card" style="width: 420px; padding: 24px; background: var(--bg-card); border: 1px solid var(--gold-border);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
      <h3 style="font-family: 'Fraunces', serif; font-size: 22px; margin: 0; color: var(--gold-bright);">Modify SL/TP</h3>
      <button onclick="closeModifyModal()" style="background: transparent; border: 0; color: var(--text-muted); font-size: 20px; cursor: pointer;">×</button>
    </div>
    
    <form id="modifyForm" method="POST" action="">
      @csrf
      <div style="background: var(--bg-soft); padding: 12px; border-radius: 6px; margin-bottom: 16px;">
        <div class="num-xs t-muted">Current trade</div>
        <div id="modify-info" class="num num-md" style="margin-top: 4px;"></div>
      </div>
      
      <div style="margin-bottom: 14px;">
        <label class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">Stop Loss</label>
        <input type="number" name="sl_price" id="modify-sl" step="0.01" class="form-input" style="margin-top: 4px;" placeholder="e.g. 4500.00">
        <div class="num-xs t-muted" style="margin-top: 4px;">Leave empty to remove SL</div>
      </div>
      
      <div style="margin-bottom: 18px;">
        <label class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">Take Profit</label>
        <input type="number" name="tp_price" id="modify-tp" step="0.01" class="form-input" style="margin-top: 4px;" placeholder="e.g. 4600.00">
        <div class="num-xs t-muted" style="margin-top: 4px;">Leave empty to remove TP</div>
      </div>
      
      <div style="display: flex; gap: 10px;">
        <button type="button" onclick="closeModifyModal()" class="btn btn-outline" style="flex: 1;">Cancel</button>
        <button type="submit" class="btn" style="flex: 1; background: var(--gold-bright); color: #0E0E0E;">Update SL/TP</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModifyModal(tradeId, isBuy, entry, current, currentSl, currentTp) {
  const modal = document.getElementById('modifyModal');
  const form = document.getElementById('modifyForm');
  form.action = '/app/user/trade/trades/' + tradeId + '/modify';
  
  document.getElementById('modify-info').textContent = (isBuy ? 'BUY' : 'SELL') + ' @ $' + entry.toFixed(2) + ' · Current $' + current.toFixed(2);
  document.getElementById('modify-sl').value = currentSl || '';
  document.getElementById('modify-tp').value = currentTp || '';
  
  modal.style.display = 'flex';
}

function closeModifyModal() {
  document.getElementById('modifyModal').style.display = 'none';
}
</script>


@endsection
