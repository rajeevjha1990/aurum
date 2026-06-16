@extends('app.layouts.authenticated')

@section('title', 'User Trade Queue · Aurum Admin')
@section('page-title', 'User Trade Approval Queue')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>User Trade Queue</h1>
    <p style="color: var(--text-secondary);">Review and approve user trade requests · Manual MT5 execution</p>
  </div>
  
  {{-- Auto-Approve Toggle --}}
  <form method="POST" action="{{ route('app.admin.user-trades.toggle-auto') }}">
    @csrf
    <button type="submit" class="form-button" style="width: auto; padding: 10px 20px; background: {{ $autoApproveEnabled ? 'rgba(16,185,129,0.15)' : 'var(--bg-card)' }}; border: 1px solid {{ $autoApproveEnabled ? 'var(--success)' : 'var(--gold-border)' }}; color: {{ $autoApproveEnabled ? 'var(--success)' : 'var(--gold)' }};">
      {{ $autoApproveEnabled ? '🟢 AUTO-APPROVE ON' : '⚪ AUTO-APPROVE OFF' }}
    </button>
  </form>
</div>

{{-- Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Pending Approval</div>
    <div class="stat-value" style="color: var(--warning);">{{ $stats['pending_approval'] }}</div>
    <div class="stat-extra">Need action</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Awaiting Execution</div>
    <div class="stat-value" style="color: var(--gold);">{{ $stats['awaiting_execution'] }}</div>
    <div class="stat-extra">Approved · place on MT5</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Executed Today</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['today_executed'] }}</div>
    <div class="stat-extra">Active trades</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Rejected Today</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['today_rejected'] }}</div>
  </div>
</div>

{{-- Pending Approval --}}
<div class="card" style="margin-top: 24px; {{ $pendingOrders->count() > 0 ? 'border: 2px solid var(--warning);' : '' }}">
  <h2>⏳ Pending Approval ({{ $pendingOrders->count() }})</h2>
  <p style="color: var(--text-secondary); font-size: 13px;">User submitted · waiting for admin decision</p>
  
  @if($pendingOrders->count() === 0)
    <div style="text-align: center; padding: 30px; color: var(--text-secondary);">
      <p>No orders awaiting approval</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left;">Reference</th>
            <th style="padding: 10px; text-align: left;">User</th>
            <th style="padding: 10px; text-align: center;">Type</th>
            <th style="padding: 10px; text-align: right;">Lot</th>
            <th style="padding: 10px; text-align: right;">Margin</th>
            <th style="padding: 10px; text-align: center;">Magic #</th>
            <th style="padding: 10px; text-align: right;">When</th>
            <th style="padding: 10px; text-align: center;">Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($pendingOrders as $order)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $order->reference }}</td>
            <td style="padding: 10px;">{{ $order->user_name }}<br><small style="color: var(--text-muted);">{{ $order->user_email }}</small></td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 4px 10px; border-radius: 50px; font-size: 11px; background: {{ $order->order_type === 'buy' ? 'rgba(16,185,129,0.15)' : 'rgba(239,68,68,0.15)' }}; color: {{ $order->order_type === 'buy' ? 'var(--success)' : 'var(--error)' }};">
                {{ strtoupper($order->order_type) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right; color: var(--gold);">{{ $order->lot_size }}</td>
            <td style="padding: 10px; text-align: right;">{{ number_format($order->margin_required_usc) }} USC<br><small style="color: var(--text-muted);">${{ number_format($order->margin_required_usc/100, 2) }}</small></td>
            <td style="padding: 10px; text-align: center; font-family: monospace; font-size: 10px;">{{ $order->magic_number }}</td>
            <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($order->queued_at)->diffForHumans() }}</td>
            <td style="padding: 10px; text-align: center;">
              <form action="{{ route('app.admin.user-trades.approve', $order->id) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" onclick="return confirm('Approve this trade?')" style="background: rgba(16,185,129,0.15); border: 1px solid var(--success); color: var(--success); padding: 4px 12px; border-radius: 4px; cursor: pointer; font-size: 11px; margin-right: 4px;">✓ Approve</button>
              </form>
              <form action="{{ route('app.admin.user-trades.reject', $order->id) }}" method="POST" style="display: inline;" onsubmit="return confirmReject(this);">
                @csrf
                <input type="hidden" name="notes" value="Rejected by admin">
                <button type="submit" style="background: rgba(239,68,68,0.15); border: 1px solid var(--error); color: var(--error); padding: 4px 12px; border-radius: 4px; cursor: pointer; font-size: 11px;">✗ Reject</button>
              </form>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>

{{-- Awaiting Execution --}}
<div class="card" style="margin-top: 24px; {{ $approvedAwaitingExec->count() > 0 ? 'border: 2px solid var(--gold);' : '' }}">
  <h2>🎯 Awaiting MT5 Execution ({{ $approvedAwaitingExec->count() }})</h2>
  <p style="color: var(--text-secondary); font-size: 13px;">Approved · place these on MT5 with the magic number · then enter ticket here</p>
  
  @if($approvedAwaitingExec->count() === 0)
    <div style="text-align: center; padding: 30px; color: var(--text-secondary);">
      <p>No trades pending MT5 placement</p>
    </div>
  @else
    @foreach($approvedAwaitingExec as $order)
    <div style="margin-top: 16px; padding: 16px; background: var(--bg); border-radius: 8px; border: 1px solid var(--gold-border);">
      <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; align-items: center;">
        <div>
          <div class="stat-label">User</div>
          <div>{{ $order->user_name }}</div>
        </div>
        <div>
          <div class="stat-label">Trade</div>
          <div style="color: {{ $order->order_type === 'buy' ? 'var(--success)' : 'var(--error)' }};">
            {{ strtoupper($order->order_type) }} {{ $order->lot_size }} {{ $order->symbol }}
          </div>
        </div>
        <div>
          <div class="stat-label">Magic Number</div>
          <div style="font-family: monospace; color: var(--gold); font-size: 16px;">{{ $order->magic_number }}</div>
        </div>
        <div>
          <div class="stat-label">Margin</div>
          <div>{{ number_format($order->margin_required_usc) }} USC</div>
        </div>
      </div>
      
      <form action="{{ route('app.admin.user-trades.mark-executed', $order->id) }}" method="POST" style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border);">
        @csrf
        <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: end;">
          <div>
            <label class="form-label">MT5 Ticket # (after OrderSend)</label>
            <input type="number" name="mt5_ticket" class="form-input" placeholder="e.g. 12345678" required>
          </div>
          <div>
            <label class="form-label">Execution Price</label>
            <input type="number" name="execution_price" class="form-input" step="0.01" placeholder="e.g. 4540.50" required>
          </div>
          <button type="submit" class="form-button" style="padding: 14px 20px;">Mark Executed</button>
        </div>
      </form>
      
      <small style="color: var(--text-muted); margin-top: 8px; display: block;">
        Approved at: {{ \Carbon\Carbon::parse($order->approved_at)->format('M j · g:i A') }}
        @if($order->approval_notes) · Notes: {{ $order->approval_notes }} @endif
      </small>
    </div>
    @endforeach
  @endif
</div>

{{-- Recent Executed --}}
@if($recentExecuted->count() > 0)
<div class="card" style="margin-top: 24px;">
  <h2>Recent Executed Trades</h2>
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 10px; text-align: left;">Reference</th>
          <th style="padding: 10px; text-align: left;">User</th>
          <th style="padding: 10px; text-align: center;">Trade</th>
          <th style="padding: 10px; text-align: right;">MT5 Ticket</th>
          <th style="padding: 10px; text-align: right;">Price</th>
          <th style="padding: 10px; text-align: center;">Magic</th>
          <th style="padding: 10px; text-align: right;">Executed</th>
        </tr>
      </thead>
      <tbody>
        @foreach($recentExecuted as $order)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $order->reference }}</td>
          <td style="padding: 10px;">{{ $order->user_name }}</td>
          <td style="padding: 10px; text-align: center; color: {{ $order->order_type === 'buy' ? 'var(--success)' : 'var(--error)' }};">{{ strtoupper($order->order_type) }} {{ $order->lot_size }}</td>
          <td style="padding: 10px; text-align: right; font-family: monospace;">{{ $order->mt5_ticket }}</td>
          <td style="padding: 10px; text-align: right; color: var(--gold);">${{ number_format($order->execution_price, 2) }}</td>
          <td style="padding: 10px; text-align: center; font-family: monospace; font-size: 10px;">{{ $order->magic_number }}</td>
          <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($order->executed_at)->diffForHumans() }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

<script>
function confirmReject(form) {
  const notes = prompt('Reason for rejection (will be shown to user):');
  if (!notes || notes.trim() === '') return false;
  form.querySelector('input[name="notes"]').value = notes;
  return confirm('Reject this trade with reason: "' + notes + '"?');
}
</script>
@endsection
