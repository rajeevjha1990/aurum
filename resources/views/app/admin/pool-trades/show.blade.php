@extends('app.layouts.authenticated')
@section('title', 'Pool Trade · ' . $poolTrade->reference)
@section('page-title', 'Pool Trade Detail')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.pool-trades') }}" style="color: var(--text-secondary);">← Back</a>
  <h1 style="margin-top: 8px;">{{ $poolTrade->reference }}</h1>
  <p style="color: var(--text-secondary);">{{ \Carbon\Carbon::parse($poolTrade->created_at)->format('M j, Y · g:i:s A') }}</p>
</div>

@if($errors->any())
<div style="background: rgba(239,68,68,0.1); border: 1px solid var(--error); color: var(--error); padding: 12px; border-radius: 6px; margin-bottom: 16px;">
  @foreach($errors->all() as $err) <div>{{ $err }}</div> @endforeach
</div>
@endif

@if(session('success'))
<div style="background: rgba(45,157,107,0.1); border: 1px solid var(--success); color: var(--success); padding: 12px; border-radius: 6px; margin-bottom: 16px;">
  {{ session('success') }}
</div>
@endif

{{-- TRADE OVERVIEW --}}
<div class="card">
  <h3>Trade Overview</h3>
  <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 16px; margin-top: 16px;">
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase;">direction</div>
      <div style="margin-top: 6px;"><span class="pill {{ $poolTrade->direction === 'buy' ? 'pill-buy' : 'pill-sell' }}">{{ strtoupper($poolTrade->direction) }}</span></div>
    </div>
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase;">lot</div>
      <div style="font-family: monospace; font-size: 18px; margin-top: 4px;">{{ $poolTrade->lot_size }}</div>
    </div>
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase;">entry</div>
      <div style="font-family: monospace; font-size: 18px; margin-top: 4px;">${{ number_format($poolTrade->entry_price, 2) }}</div>
    </div>
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase;">SL</div>
      <div style="font-family: monospace; font-size: 18px; margin-top: 4px; color: var(--error);">{{ $poolTrade->sl_price ? '$' . number_format($poolTrade->sl_price, 2) : '—' }}</div>
    </div>
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase;">TP</div>
      <div style="font-family: monospace; font-size: 18px; margin-top: 4px; color: var(--success);">{{ $poolTrade->tp_price ? '$' . number_format($poolTrade->tp_price, 2) : '—' }}</div>
    </div>
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase;">status</div>
      <div style="margin-top: 6px;">
        @if($poolTrade->status === 'pending_approval')
          <span class="pill pill-warn">PENDING</span>
        @elseif($poolTrade->status === 'approved')
          <span class="pill" style="background: rgba(96,165,250,0.15); color: #60A5FA;">APPROVED · Magic {{ $poolTrade->magic_number }}</span>
        @elseif($poolTrade->status === 'open')
          <span class="pill pill-buy"><span class="live-dot"></span> OPEN · Ticket {{ $poolTrade->mt5_ticket }}</span>
        @elseif($poolTrade->status === 'closed')
          <span class="pill" style="background: rgba(107,114,128,0.15); color: var(--text-muted);">CLOSED</span>
        @else
          <span class="pill pill-sell">{{ strtoupper($poolTrade->status) }}</span>
        @endif
      </div>
    </div>
  </div>
</div>

{{-- ADMIN ACTIONS --}}
@if($poolTrade->status === 'pending_approval')
<div class="card" style="margin-top: 16px; background: rgba(245,158,11,0.05); border: 1px solid var(--warning);">
  <h3 style="color: var(--warning);">⚡ Admin Action Required</h3>
  <p style="margin-top: 8px;">Approving will lock margins from all {{ $poolTrade->member_count }} members ({{ number_format($poolTrade->total_pool_capital_usc) }} USC total)</p>
  
  <div style="display: flex; gap: 8px; margin-top: 16px;">
    <form method="POST" action="{{ route('app.admin.pool-trades.approve', $poolTrade->id) }}">
      @csrf
      <button type="submit" onclick="return confirm('Approve pool trade · Lock margins?')" class="form-button" style="padding: 12px 24px; width: auto;">✓ APPROVE & LOCK MARGINS</button>
    </form>
    <form method="POST" action="{{ route('app.admin.pool-trades.reject', $poolTrade->id) }}" style="flex: 1; display: flex; gap: 8px;">
      @csrf
      <input type="text" name="reason" class="form-input" placeholder="Rejection reason..." required>
      <button type="submit" style="background: rgba(208,69,69,0.1); border: 1px solid var(--error); color: var(--error); padding: 10px 20px; border-radius: 6px; cursor: pointer;">REJECT</button>
    </form>
  </div>
</div>
@endif

@if($poolTrade->status === 'approved')
<div class="card" style="margin-top: 16px; background: rgba(96,165,250,0.05); border: 1px solid #60A5FA;">
  <h3 style="color: #60A5FA;">📝 Mark As Executed on MT5</h3>
  <p style="margin-top: 8px;">After placing the trade on MT5 manually with magic <strong>{{ $poolTrade->magic_number }}</strong>, enter MT5 ticket here</p>
  
  <form method="POST" action="{{ route('app.admin.pool-trades.mark-executed', $poolTrade->id) }}" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 8px; margin-top: 16px;">
    @csrf
    <input type="number" name="mt5_ticket" class="form-input" placeholder="MT5 Ticket Number" required>
    <input type="number" name="execution_price" class="form-input" step="0.01" placeholder="Actual Execution Price" required value="{{ $poolTrade->entry_price }}">
    <button type="submit" class="form-button" style="padding: 10px 24px; width: auto;">Mark Executed</button>
  </form>
</div>
@endif

@if($poolTrade->status === 'open')
<div class="card" style="margin-top: 16px; background: rgba(208,69,69,0.05); border: 1px solid var(--error);">
  <h3 style="color: var(--error);">Close Pool Trade Manually</h3>
  <p style="margin-top: 8px;">⚠ Only use if MT5 closes outside our system · Use exact close price</p>
  
  <form method="POST" action="{{ route('app.admin.pool-trades.close', $poolTrade->id) }}" style="display: flex; gap: 8px; margin-top: 16px;">
    @csrf
    <input type="number" name="exit_price" class="form-input" step="0.01" placeholder="Exit Price" required style="flex: 1;">
    <button type="submit" onclick="return confirm('Close pool trade and distribute P&L?')" style="background: var(--error); color: white; padding: 10px 24px; border-radius: 6px; border: none; cursor: pointer;">Close & Distribute</button>
  </form>
</div>
@endif

{{-- MEMBERS / VIRTUAL TRADES --}}
<div class="card" style="margin-top: 16px; padding: 0;">
  <div style="padding: 14px 18px; border-bottom: 1px solid var(--border);">
    <h3>Pool Members · {{ $poolTrade->member_count }}</h3>
  </div>
  
  <div style="overflow-x: auto;">
    <table>
      <thead>
        <tr>
          <th>User</th>
          <th style="text-align: right;">Balance at Time</th>
          <th style="text-align: right;">Share %</th>
          <th style="text-align: right;">Virtual Lot</th>
          <th style="text-align: right;">Margin Locked</th>
          @if($virtualTrades->count() > 0)
          <th style="text-align: right;">Floating P&L</th>
          <th style="text-align: right;">Net P&L</th>
          <th>Status</th>
          @endif
        </tr>
      </thead>
      <tbody>
        @foreach($members as $m)
        @php
          $vt = $virtualTrades->where('aurum_user_id', $m['user_id'])->first();
        @endphp
        <tr>
          <td>{{ $m['user_name'] }}</td>
          <td style="text-align: right; font-family: monospace;">{{ number_format($m['balance_at_time_usc']) }}</td>
          <td style="text-align: right; font-family: monospace;">{{ $m['share_percent'] }}%</td>
          <td style="text-align: right; font-family: monospace;">{{ $m['virtual_lot'] }}</td>
          <td style="text-align: right; font-family: monospace;">{{ number_format($m['margin_locked_usc']) }}</td>
          @if($virtualTrades->count() > 0 && $vt)
          <td style="text-align: right; font-family: monospace; color: {{ $vt->floating_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ $vt->floating_pnl_usc >= 0 ? '+' : '' }}{{ number_format($vt->floating_pnl_usc) }}</td>
          <td style="text-align: right; font-family: monospace; color: {{ ($vt->net_pnl_usc ?? 0) >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ ($vt->net_pnl_usc ?? 0) >= 0 ? '+' : '' }}{{ number_format($vt->net_pnl_usc ?? 0) }}</td>
          <td><span class="pill" style="font-size: 10px; background: rgba(107,114,128,0.15); color: var(--text-secondary);">{{ strtoupper($vt->status ?? '—') }}</span></td>
          @endif
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

@endsection
