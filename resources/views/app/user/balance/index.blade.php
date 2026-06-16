@extends('app.layouts.authenticated')
@section('title', 'Balance')
@section('page-title', 'Wallet & Balance')

@section('content')

{{-- BALANCE OVERVIEW · BIG --}}
<div class="card" style="margin-bottom: 18px; padding: 0; background: linear-gradient(135deg, var(--bg-card) 0%, rgba(196,174,124,0.06) 100%); border: 1px solid var(--gold-border);">
  <div style="padding: 26px 28px;">
    <div style="display: flex; justify-content: space-between; align-items: start;">
      <div>
        <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.18em;">total balance</div>
        <div style="font-family: 'Geist Mono', monospace; font-size: 48px; font-weight: 500; letter-spacing: -0.025em; color: var(--gold-bright); margin-top: 6px; line-height: 1;">
          {{ number_format($wallet->balance_usc ?? 0) }}
        </div>
        <div class="num-sm t-muted" style="margin-top: 4px;">USC · ≈ ${{ number_format(($wallet->balance_usc ?? 0) / 100, 2) }}</div>
      </div>
      
      <div style="text-align: right;">
        <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">available</div>
        <div style="font-family: 'Geist Mono', monospace; font-size: 28px; color: var(--success-bright); margin-top: 4px;">
          {{ number_format(($wallet->balance_usc ?? 0) - ($wallet->locked_usc ?? 0)) }}
        </div>
        <div class="num-xs t-muted">USC</div>
      </div>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-soft);">
      <div>
        <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">locked</div>
        <div class="num num-md" style="margin-top: 4px;">{{ number_format($wallet->locked_usc ?? 0) }}</div>
        <div class="num-xs t-muted">in open trades</div>
      </div>
      <div>
        <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">floating P&L</div>
        <div class="num num-md {{ $floatingPnl >= 0 ? 't-buy' : 't-sell' }}" style="margin-top: 4px;">{{ $floatingPnl >= 0 ? '+' : '' }}{{ number_format($floatingPnl) }}</div>
        <div class="num-xs t-muted">live · unrealized</div>
      </div>
      <div>
        <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">all-time P&L</div>
        <div class="num num-md {{ ($wallet->total_pnl_usc ?? 0) >= 0 ? 't-buy' : 't-sell' }}" style="margin-top: 4px;">{{ ($wallet->total_pnl_usc ?? 0) >= 0 ? '+' : '' }}{{ number_format($wallet->total_pnl_usc ?? 0) }}</div>
        <div class="num-xs t-muted">realized</div>
      </div>
      <div>
        <div class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em;">high water mark</div>
        <div class="num num-md t-gold" style="margin-top: 4px;">{{ number_format($wallet->hwm_balance_usc ?? 0) }}</div>
        <div class="num-xs t-muted">peak balance</div>
      </div>
    </div>
  </div>
</div>

{{-- LIFETIME METRICS --}}
<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 18px;">
  <div class="stat-card">
    <div class="stat-label">total deposited</div>
    <div class="stat-value t-buy">{{ number_format($wallet->total_deposited_usc ?? 0) }}</div>
    <div class="stat-extra">USC lifetime</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">total withdrawn</div>
    <div class="stat-value t-sell">{{ number_format($wallet->total_withdrawn_usc ?? 0) }}</div>
    <div class="stat-extra">USC lifetime</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">fees paid</div>
    <div class="stat-value t-warn">{{ number_format($wallet->total_fees_paid_usc ?? 0) }}</div>
    <div class="stat-extra">USC lifetime</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">net deposits</div>
    @php $netDep = ($wallet->total_deposited_usc ?? 0) - ($wallet->total_withdrawn_usc ?? 0); @endphp
    <div class="stat-value {{ $netDep >= 0 ? 't-buy' : 't-sell' }}">{{ $netDep >= 0 ? '+' : '' }}{{ number_format($netDep) }}</div>
    <div class="stat-extra">in − out</div>
  </div>
</div>

{{-- FILTERS --}}
<div class="card" style="margin-bottom: 18px;">
  <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
    <span class="num-xs t-muted" style="text-transform: uppercase; letter-spacing: 0.14em; margin-right: 8px;">Period:</span>
    <a href="?period=all" class="btn {{ $period === 'all' ? '' : 'btn-outline' }}" style="padding: 6px 12px; font-size: 11px;">All</a>
    <a href="?period=today" class="btn {{ $period === 'today' ? '' : 'btn-outline' }}" style="padding: 6px 12px; font-size: 11px;">Today</a>
    <a href="?period=week" class="btn {{ $period === 'week' ? '' : 'btn-outline' }}" style="padding: 6px 12px; font-size: 11px;">7 Days</a>
    <a href="?period=month" class="btn {{ $period === 'month' ? '' : 'btn-outline' }}" style="padding: 6px 12px; font-size: 11px;">30 Days</a>
    <span style="border-left: 1px solid var(--border); height: 24px; margin: 0 8px;"></span>
    <a href="?direction=credit" class="btn {{ $direction === 'credit' ? '' : 'btn-outline' }}" style="padding: 6px 12px; font-size: 11px;">
      <i class="ti ti-arrow-down"></i> Credits
    </a>
    <a href="?direction=debit" class="btn {{ $direction === 'debit' ? '' : 'btn-outline' }}" style="padding: 6px 12px; font-size: 11px;">
      <i class="ti ti-arrow-up"></i> Debits
    </a>
  </div>
</div>

{{-- TRANSACTIONS TABLE --}}
<div class="card" style="padding: 0;">
  <div class="card-header">
    <span class="card-title">Transactions ({{ count($transactions) }})</span>
    <span class="num-xs t-muted">All wallet activity</span>
  </div>
  
  @if(count($transactions) === 0)
    <div style="padding: 60px 20px; text-align: center;">
      <i class="ti ti-receipt" style="font-size: 48px; color: var(--text-faint);"></i>
      <p style="margin-top: 12px; color: var(--text-muted); font-size: 13px;">No transactions in this period</p>
    </div>
  @else
  <div style="overflow-x: auto;">
    <table>
      <thead>
        <tr>
          <th>When</th>
          <th>Reference</th>
          <th>Type</th>
          <th>Description</th>
          <th>Status</th>
          <th style="text-align: right;">Amount</th>
          <th style="text-align: right;">Balance After</th>
        </tr>
      </thead>
      <tbody>
        @foreach($transactions as $tx)
        <tr>
          <td class="num num-xs t-muted">{{ \Carbon\Carbon::parse($tx->created_at)->format('M j · H:i:s') }}</td>
          <td style="font-family: 'Geist Mono', monospace; font-size: 10px;">{{ $tx->reference }}</td>
          <td>
            @php
              $typeIcons = [
                'deposit' => '<i class="ti ti-arrow-down" style="color: var(--success);"></i>',
                'withdraw' => '<i class="ti ti-arrow-up" style="color: var(--error);"></i>',
                'trade_pnl' => '<i class="ti ti-chart-line" style="color: var(--gold);"></i>',
                'fee' => '<i class="ti ti-receipt" style="color: var(--warning);"></i>',
                'margin_lock' => '<i class="ti ti-lock" style="color: var(--text-muted);"></i>',
                'margin_release' => '<i class="ti ti-lock-open" style="color: var(--success);"></i>',
                'p2p' => '<i class="ti ti-exchange" style="color: var(--gold);"></i>',
                'commission' => '<i class="ti ti-gift" style="color: var(--gold);"></i>',
              ];
            @endphp
            {!! $typeIcons[$tx->type] ?? '<i class="ti ti-circle"></i>' !!}
            <span style="font-size: 12px;">{{ strtoupper(str_replace('_', ' ', $tx->type)) }}</span>
          </td>
          <td style="font-size: 12px; color: var(--text-secondary); max-width: 300px;">{{ Str::limit($tx->description ?? '—', 60) }}</td>
          <td>
            @if($tx->status === 'completed')
              <span class="pill pill-buy" style="font-size: 10px;">DONE</span>
            @elseif($tx->status === 'pending')
              <span class="pill pill-warn" style="font-size: 10px;">PENDING</span>
            @elseif($tx->status === 'failed')
              <span class="pill pill-sell" style="font-size: 10px;">FAILED</span>
            @else
              <span class="pill" style="background: rgba(107,114,128,0.15); color: var(--text-muted); font-size: 10px;">{{ strtoupper($tx->status) }}</span>
            @endif
          </td>
          <td class="num {{ $tx->direction === 'credit' ? 't-buy' : 't-sell' }}" style="text-align: right; font-weight: 600;">
            {{ $tx->direction === 'credit' ? '+' : '−' }}{{ number_format($tx->amount_usc) }}
          </td>
          <td class="num num-xs t-muted" style="text-align: right;">{{ number_format($tx->balance_after_usc ?? 0) }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>

@endsection
