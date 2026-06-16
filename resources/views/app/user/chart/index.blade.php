@extends('app.layouts.authenticated')
@section('title', 'XAUUSD Chart')
@section('page-title', 'XAUUSD Live Chart')

@section('content')

<div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 18px; margin-bottom: 18px;">
  
  <div class="price-card">
    <div style="display: flex; justify-content: space-between; align-items: start;">
      <div>
        <div class="price-symbol">XAUUSD</div>
        <div class="num-xs t-muted" style="margin-top: 4px;">gold spot · <span id="tf-label">M1</span></div>
      </div>
      <span class="pill pill-buy"><span class="live-dot"></span> live</span>
    </div>
    @if($currentPrice)
    <div style="display: flex; align-items: baseline; gap: 18px; margin: 14px 0 0;">
      <div class="price-main t-buy" id="chart-price">${{ number_format($currentPrice->ask, 2) }}</div>
    </div>
    <div style="display: flex; gap: 22px; margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border-soft);">
      <div><div class="num num-sm" id="chart-bid">${{ number_format($currentPrice->bid, 2) }}</div><div class="num-xs t-muted">bid</div></div>
      <div><div class="num num-sm" id="chart-ask">${{ number_format($currentPrice->ask, 2) }}</div><div class="num-xs t-muted">ask</div></div>
      <div><div class="num num-sm" id="chart-spread">{{ number_format($currentPrice->ask - $currentPrice->bid, 2) }}</div><div class="num-xs t-muted">spread</div></div>
    </div>
    @endif
  </div>

  <div class="card" style="padding: 0;">
    <div class="card-header">
      <span class="card-title">Your Open Positions</span>
      <span class="num-xs t-muted">{{ $openTrades->count() }} active</span>
    </div>
    @if($openTrades->count() === 0)
      <div style="padding: 30px 20px; text-align: center;">
        <p style="color: var(--text-muted); font-size: 13px;">No open positions</p>
      </div>
    @else
    <div style="padding: 12px 16px; max-height: 200px; overflow-y: auto;">
      @foreach($openTrades as $t)
      <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid var(--border-soft);">
        <div>
          <span class="pill {{ $t->trade_type === 'buy' ? 'pill-buy' : 'pill-sell' }}" style="font-size: 10px;">{{ strtoupper($t->trade_type) }} {{ $t->lot_size }}</span>
          <span class="num-xs t-muted" style="margin-left: 6px;">@ ${{ number_format($t->entry_price, 2) }}</span>
        </div>
        <span class="num {{ $t->floating_pnl_usc >= 0 ? 't-buy' : 't-sell' }}" style="font-size: 13px;">{{ $t->floating_pnl_usc >= 0 ? '+' : '' }}{{ number_format($t->floating_pnl_usc) }} USC</span>
      </div>
      @endforeach
    </div>
    @endif
  </div>
</div>

{{-- CHART --}}
<div class="card" style="padding: 0;">
  <div class="card-header">
    <span class="card-title">XAUUSD Candlestick Chart</span>
    <div style="display: flex; gap: 6px;" id="tf-buttons">
      <button onclick="setTimeframe('m1')" class="tf-btn active" data-tf="m1">M1</button>
      <button onclick="setTimeframe('m5')" class="tf-btn" data-tf="m5">M5</button>
      <button onclick="setTimeframe('m15')" class="tf-btn" data-tf="m15">M15</button>
      <button onclick="setTimeframe('h1')" class="tf-btn" data-tf="h1">H1</button>
    </div>
  </div>
  <div style="padding: 12px 18px; height: 500px; position: relative; overflow: hidden; box-sizing: border-box;">
    <canvas id="xauusdChart" style="display: block; width: 100% !important; height: 100% !important; max-width: 100%; max-height: 100%;"></canvas>
  </div>
</div>

<style>
.tf-btn {
  padding: 5px 14px;
  font-size: 11px;
  font-family: 'Geist Mono', monospace;
  font-weight: 600;
  border: 1px solid var(--border);
  background: transparent;
  color: var(--text-muted);
  cursor: pointer;
  border-radius: 4px;
  transition: all 150ms;
}
.tf-btn:hover { color: var(--text); border-color: var(--gold-border); }
.tf-btn.active { background: var(--gold-soft); color: var(--gold-bright); border-color: var(--gold-border); }
</style>

<script>
let candles = [];
let currentTF = 'm1';
let isFirstLoad = true;
let yRangeFixed = null;

const tfConfig = {
  'm1':  { minutes: 1, fetch: 60,  label: 'M1' },
  'm5':  { minutes: 5, fetch: 300, label: 'M5' },
  'm15': { minutes: 15, fetch: 900, label: 'M15' },
  'h1':  { minutes: 60, fetch: 1800, label: 'H1' },
};

function setTimeframe(tf) {
  currentTF = tf;
  yRangeFixed = null; // reset range on TF change
  document.querySelectorAll('.tf-btn').forEach(b => b.classList.remove('active'));
  document.querySelector(`[data-tf="${tf}"]`).classList.add('active');
  document.getElementById('tf-label').textContent = tfConfig[tf].label;
  loadChart();
}

async function loadChart() {
  const cfg = tfConfig[currentTF];
  try {
    const res = await fetch(`/app/api/chart/ohlc?minutes=${cfg.fetch}&interval=${cfg.minutes}`);
    const d = await res.json();
    candles = d.candles || [];
    drawCandlestick();
  } catch (e) { console.error(e); }
}

function drawCandlestick() {
  const canvas = document.getElementById('xauusdChart');
  if (!canvas || candles.length === 0) return;
  
  const ctx = canvas.getContext('2d');
  const parent = canvas.parentElement;
  
  // Get parent dimensions BEFORE setting canvas
  const targetW = parent.clientWidth;
  const targetH = parent.clientHeight - 20;
  
  // Set canvas internal resolution to match display size
  if (canvas.width !== targetW) canvas.width = targetW;
  if (canvas.height !== targetH) canvas.height = targetH;
  
  const W = canvas.width;
  const H = canvas.height;
  const padding = { left: 70, right: 20, top: 20, bottom: 40 };
  const chartW = W - padding.left - padding.right;
  const chartH = H - padding.top - padding.bottom;
  
  ctx.clearRect(0, 0, W, H);
  
  // PADDED Y-RANGE · keep current price centered with stable padding
  let actualMin = Infinity, actualMax = -Infinity;
  candles.forEach(c => {
    actualMin = Math.min(actualMin, c.low);
    actualMax = Math.max(actualMax, c.high);
  });
  
  // Round to nearest $5 for stable axis
  const roundTo = 5;
  const paddedMin = Math.floor((actualMin - 2) / roundTo) * roundTo;
  const paddedMax = Math.ceil((actualMax + 2) / roundTo) * roundTo;
  
  const minPrice = paddedMin;
  const maxPrice = paddedMax;
  
  // Grid + Y-axis
  ctx.strokeStyle = 'rgba(196, 174, 124, 0.06)';
  ctx.lineWidth = 1;
  ctx.fillStyle = '#6E695D';
  ctx.font = '10px "Geist Mono", monospace';
  ctx.textAlign = 'right';
  
  const gridLines = 6;
  for (let i = 0; i <= gridLines; i++) {
    const y = padding.top + (chartH / gridLines) * i;
    const price = maxPrice - ((maxPrice - minPrice) / gridLines) * i;
    
    ctx.beginPath();
    ctx.moveTo(padding.left, y);
    ctx.lineTo(W - padding.right, y);
    ctx.stroke();
    
    ctx.fillText('$' + price.toFixed(2), padding.left - 8, y + 3);
  }
  
  // Candles
  const candleW = chartW / candles.length;
  const bodyW = Math.max(2, candleW * 0.7);
  
  candles.forEach((c, i) => {
    const x = padding.left + (candleW * i) + (candleW / 2);
    const yHigh = padding.top + ((maxPrice - c.high) / (maxPrice - minPrice)) * chartH;
    const yLow = padding.top + ((maxPrice - c.low) / (maxPrice - minPrice)) * chartH;
    const yOpen = padding.top + ((maxPrice - c.open) / (maxPrice - minPrice)) * chartH;
    const yClose = padding.top + ((maxPrice - c.close) / (maxPrice - minPrice)) * chartH;
    
    const isBull = c.close >= c.open;
    const color = isBull ? '#2D9D6B' : '#D04545';
    
    ctx.strokeStyle = color;
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(x, yHigh);
    ctx.lineTo(x, yLow);
    ctx.stroke();
    
    ctx.fillStyle = color;
    const bodyTop = Math.min(yOpen, yClose);
    const bodyHeight = Math.max(1, Math.abs(yClose - yOpen));
    ctx.fillRect(x - bodyW/2, bodyTop, bodyW, bodyHeight);
  });
  
  // X-axis labels
  ctx.fillStyle = '#6E695D';
  ctx.textAlign = 'center';
  const labelStep = Math.max(1, Math.floor(candles.length / 8));
  candles.forEach((c, i) => {
    if (i % labelStep === 0 || i === candles.length - 1) {
      const x = padding.left + (candleW * i) + (candleW / 2);
      const timeStr = c.time.substr(11, 5);
      ctx.fillText(timeStr, x, H - padding.bottom + 18);
    }
  });
  
  // Current price line
  const lastCandle = candles[candles.length - 1];
  if (lastCandle) {
    const yCurrent = padding.top + ((maxPrice - lastCandle.close) / (maxPrice - minPrice)) * chartH;
    ctx.strokeStyle = '#C4AE7C';
    ctx.lineWidth = 1;
    ctx.setLineDash([4, 4]);
    ctx.beginPath();
    ctx.moveTo(padding.left, yCurrent);
    ctx.lineTo(W - padding.right, yCurrent);
    ctx.stroke();
    ctx.setLineDash([]);
    
    ctx.fillStyle = '#C4AE7C';
    ctx.textAlign = 'left';
    ctx.font = 'bold 11px "Geist Mono"';
    ctx.fillText('$' + lastCandle.close.toFixed(2), W - padding.right - 60, yCurrent - 4);
  }
}

async function updateLivePrice() {
  try {
    const res = await fetch('/app/api/user/live');
    const d = await res.json();
    if (d.price) {
      document.getElementById('chart-price').textContent = '$' + d.price.ask.toFixed(2);
      document.getElementById('chart-bid').textContent = '$' + d.price.bid.toFixed(2);
      document.getElementById('chart-ask').textContent = '$' + d.price.ask.toFixed(2);
      document.getElementById('chart-spread').textContent = (d.price.ask - d.price.bid).toFixed(2);
    }
  } catch (e) {}
}

loadChart();
setInterval(updateLivePrice, 2000);
setInterval(() => loadChart(), 2000);
window.addEventListener('resize', drawCandlestick);
</script>

@endsection
