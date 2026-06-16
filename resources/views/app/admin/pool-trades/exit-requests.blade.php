@extends('app.layouts.authenticated')
@section('title', 'Exit Requests')
@section('page-title', 'Pool Exit Requests')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.pool-trades') }}" style="color: var(--text-secondary);">← Back to Pool Trades</a>
  <h1 style="margin-top: 8px;">⚡ Exit Requests</h1>
  <p style="color: var(--text-secondary);">Users requesting to close their virtual share before pool exit</p>
</div>

<div style="display: flex; gap: 8px; margin-bottom: 16px;">
  <a href="?status=pending" class="btn {{ $status === 'pending' ? '' : 'btn-outline' }}" style="padding: 8px 16px; text-decoration: none;">Pending</a>
  <a href="?status=approved_buyout" class="btn {{ $status === 'approved_buyout' ? '' : 'btn-outline' }}" style="padding: 8px 16px; text-decoration: none;">Bought Out</a>
  <a href="?status=denied" class="btn {{ $status === 'denied' ? '' : 'btn-outline' }}" style="padding: 8px 16px; text-decoration: none;">Denied</a>
</div>

@if(session('success'))
<div style="background: rgba(45,157,107,0.1); border: 1px solid var(--success); color: var(--success); padding: 12px; border-radius: 6px; margin-bottom: 16px;">
  {{ session('success') }}
</div>
@endif

@if(count($requests) === 0)
<div class="card">
  <div style="text-align: center; padding: 60px; color: var(--text-secondary);">
    <div style="font-size: 48px; opacity: 0.3;">✓</div>
    <p style="margin-top: 12px;">No {{ $status }} exit requests</p>
  </div>
</div>
@else

@foreach($requests as $r)
<div class="card" style="margin-bottom: 16px; {{ $r->status === 'pending' ? 'border: 2px solid var(--warning); background: rgba(245,158,11,0.04);' : '' }}">
  <div style="display: flex; justify-content: space-between; align-items: start;">
    <div style="flex: 1;">
      <div style="display: flex; gap: 10px; align-items: center;">
        <span style="font-family: monospace; font-size: 11px; color: var(--text-muted);">{{ $r->reference }}</span>
        @if($r->status === 'pending')
        <span class="pill pill-warn">⚡ PENDING</span>
        @elseif($r->status === 'approved_buyout')
        <span class="pill pill-buy">✓ BOUGHT OUT</span>
        @elseif($r->status === 'denied')
        <span class="pill pill-sell">DENIED</span>
        @endif
      </div>
      
      <h3 style="margin-top: 8px;">{{ $r->user_name }} wants to exit</h3>
      <p style="margin-top: 4px; color: var(--text-muted);">Pool: {{ $r->pool_reference }} · {{ strtoupper($r->pool_direction) }} {{ $r->pool_lot }} lot @ ${{ number_format($r->pool_entry, 2) }}</p>
      
      @if($r->reason)
      <p style="margin-top: 8px; padding: 8px 12px; background: var(--bg); border-radius: 4px; font-size: 13px;"><strong>Reason:</strong> {{ $r->reason }}</p>
      @endif
    </div>
    <div style="text-align: right;">
      <small style="color: var(--text-muted);">{{ \Carbon\Carbon::parse($r->created_at)->diffForHumans() }}</small>
    </div>
  </div>
  
  <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: 12px; padding: 12px; background: var(--bg); border-radius: 6px;">
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase;">virtual lot</div>
      <div style="font-family: monospace; margin-top: 4px;">{{ $r->virtual_lot }}</div>
    </div>
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase;">margin locked</div>
      <div style="font-family: monospace; margin-top: 4px;">{{ number_format($r->margin_locked_usc) }} USC</div>
    </div>
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase;">floating P&L</div>
      <div style="font-family: monospace; margin-top: 4px; color: {{ $r->floating_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ $r->floating_pnl_usc >= 0 ? '+' : '' }}{{ number_format($r->floating_pnl_usc) }} USC</div>
    </div>
    <div>
      <div style="font-size: 10px; color: var(--text-muted); text-transform: uppercase;">share value</div>
      <div style="font-family: monospace; margin-top: 4px; color: var(--gold);">{{ number_format($r->share_value_at_request_usc) }} USC</div>
    </div>
  </div>
  
  @if($r->status === 'pending')
  <div style="margin-top: 16px; display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
    <form method="POST" action="{{ route('app.admin.pool-trades.buyout', $r->id) }}">
      @csrf
      <input type="text" name="response" class="form-input" placeholder="Note for user (optional)" style="margin-bottom: 8px;">
      <button type="submit" onclick="return confirm('Buy out {{ $r->user_name }}? Will close their virtual trade and credit wallet.')" class="form-button" style="margin: 0;">✓ Buy Out (Close their share only)</button>
    </form>
    <form method="POST" action="{{ route('app.admin.pool-trades.deny-exit', $r->id) }}">
      @csrf
      <input type="text" name="response" class="form-input" placeholder="Reason for denial (required)" required style="margin-bottom: 8px;">
      <button type="submit" style="background: rgba(208,69,69,0.1); border: 1px solid var(--error); color: var(--error); padding: 10px; border-radius: 6px; cursor: pointer; width: 100%;">✗ Deny Exit</button>
    </form>
  </div>
  @elseif($r->admin_response)
  <div style="margin-top: 12px; padding: 8px 12px; background: var(--bg); border-radius: 4px; font-size: 12px;">
    <strong>Admin response:</strong> {{ $r->admin_response }}
  </div>
  @endif
</div>
@endforeach

@endif

@endsection
