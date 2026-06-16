@extends('app.layouts.authenticated')

@section('title', 'Orders · MT5')
@section('page-title', 'MT5 Orders')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>Order Queue</h1>
    <p style="color: var(--text-secondary);">Manual trading orders · Aurum magic 20260515</p>
  </div>
  <a href="{{ route('app.admin.mt5.order.new') }}" class="form-button" style="width: auto; padding: 10px 20px;">+ New Order</a>
</div>

{{-- Pending Orders --}}
<div class="card" style="margin-bottom: 24px;">
  <h2>Pending / Sent ({{ count($pendingOrders) }})</h2>
  
  @if(count($pendingOrders) === 0)
    <p style="color: var(--text-secondary); margin-top: 12px;">No pending orders.</p>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary); font-weight: 500;">UUID</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary); font-weight: 500;">Action</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary); font-weight: 500;">Lot</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary); font-weight: 500;">SL</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary); font-weight: 500;">TP</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary); font-weight: 500;">Status</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary); font-weight: 500;">Queued</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary); font-weight: 500;">Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($pendingOrders as $order)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $order->order_uuid }}</td>
            <td style="padding: 10px; color: {{ str_contains($order->action, 'BUY') ? 'var(--success)' : (str_contains($order->action, 'SELL') ? 'var(--error)' : 'var(--gold)') }};">{{ $order->action }}</td>
            <td style="padding: 10px; text-align: right;">{{ $order->lot_size }}</td>
            <td style="padding: 10px; text-align: right;">{{ $order->sl_price ? number_format($order->sl_price, 2) : '—' }}</td>
            <td style="padding: 10px; text-align: right;">{{ $order->tp_price ? number_format($order->tp_price, 2) : '—' }}</td>
            <td style="padding: 10px; text-align: center;">
              <span class="badge {{ $order->status === 'pending' ? 'badge-gold' : '' }}" style="background: {{ $order->status === 'pending' ? 'rgba(245,158,11,0.1)' : 'rgba(59,130,246,0.1)' }}; color: {{ $order->status === 'pending' ? 'var(--warning)' : '#3b82f6' }}; border-color: {{ $order->status === 'pending' ? 'rgba(245,158,11,0.3)' : 'rgba(59,130,246,0.3)' }};">
                {{ strtoupper($order->status) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($order->created_at)->diffForHumans() }}</td>
            <td style="padding: 10px; text-align: center;">
              @if($order->status === 'pending')
              <form action="{{ route('app.admin.mt5.order.cancel', $order->id) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: var(--error); padding: 4px 10px; border-radius: 4px; cursor: pointer; font-size: 11px;">Cancel</button>
              </form>
              @endif
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>

{{-- Recent History --}}
<div class="card">
  <h2>Recent Orders ({{ count($recentOrders) }})</h2>
  
  @if(count($recentOrders) === 0)
    <p style="color: var(--text-secondary); margin-top: 12px;">No completed orders yet.</p>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary); font-weight: 500;">UUID</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary); font-weight: 500;">Action</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary); font-weight: 500;">Lot</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary); font-weight: 500;">Price</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary); font-weight: 500;">Ticket</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary); font-weight: 500;">Result</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary); font-weight: 500;">When</th>
          </tr>
        </thead>
        <tbody>
          @foreach($recentOrders as $order)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $order->order_uuid }}</td>
            <td style="padding: 10px; color: {{ str_contains($order->action, 'BUY') ? 'var(--success)' : (str_contains($order->action, 'SELL') ? 'var(--error)' : 'var(--gold)') }};">{{ $order->action }}</td>
            <td style="padding: 10px; text-align: right;">{{ $order->lot_size }}</td>
            <td style="padding: 10px; text-align: right;">{{ $order->result_price ? number_format($order->result_price, 2) : '—' }}</td>
            <td style="padding: 10px; text-align: right; font-family: monospace; font-size: 11px;">{{ $order->result_ticket ?? '—' }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 3px 10px; border-radius: 50px; font-size: 10px; letter-spacing: 0.1em; text-transform: uppercase; background: {{ $order->status === 'success' ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' }}; color: {{ $order->status === 'success' ? 'var(--success)' : 'var(--error)' }};">
                {{ strtoupper($order->status) }}
              </span>
              @if($order->error_message)
              <div style="font-size: 10px; color: var(--error); margin-top: 4px;">{{ $order->error_message }}</div>
              @endif
            </td>
            <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($order->executed_at ?? $order->created_at)->diffForHumans() }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
