@extends('app.layouts.authenticated')

@section('title', 'Trade History · MT5')
@section('page-title', 'Aurum Trade History')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h1>Trade History</h1>
    <p style="color: var(--text-secondary);">All closed Aurum trades · Magic 20260515</p>
  </div>
  <div style="display: flex; gap: 12px;">
    <a href="{{ route('app.admin.mt5.positions') }}" class="form-button" style="width: auto; padding: 10px 20px; background: var(--bg-card); border: 1px solid var(--gold-border); color: var(--gold);">← Active</a>
    <a href="{{ route('app.admin.mt5.index') }}" class="form-button" style="width: auto; padding: 10px 20px;">Live MT5</a>
  </div>
</div>

{{-- Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Trades</div>
    <div class="stat-value">{{ $totalTrades }}</div>
    <div class="stat-extra">All time</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Wins</div>
    <div class="stat-value" style="color: var(--success);">{{ $totalWins }}</div>
    <div class="stat-extra">Profitable trades</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Losses</div>
    <div class="stat-value" style="color: var(--error);">{{ $totalLosses }}</div>
    <div class="stat-extra">Losing trades</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Win Rate</div>
    <div class="stat-value" style="color: {{ $winRate >= 50 ? 'var(--success)' : 'var(--warning)' }};">{{ $winRate }}%</div>
    <div class="stat-extra">Success ratio</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Net P&L</div>
    <div class="stat-value" style="color: {{ $totalPnl >= 0 ? 'var(--success)' : 'var(--error)' }};">
      ${{ number_format($totalPnl, 2) }}
    </div>
    <div class="stat-extra">After swap/fees</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Avg per Trade</div>
    <div class="stat-value">
      ${{ $totalTrades > 0 ? number_format($totalPnl / $totalTrades, 2) : '0.00' }}
    </div>
    <div class="stat-extra">Average</div>
  </div>
</div>

@if($closedTrades->count() === 0)
<div class="card" style="text-align: center; padding: 60px 20px;">
  <div style="font-size: 48px; opacity: 0.3;">📜</div>
  <h2 style="margin-top: 16px; color: var(--text-secondary);">No Closed Trades Yet</h2>
  <p style="color: var(--text-muted); margin-top: 8px;">Trades will appear here once positions close</p>
</div>
@else
<div class="card">
  <h2>Recent Trades ({{ $closedTrades->count() }} of {{ $totalTrades }})</h2>
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left; color: var(--text-secondary);">Ticket</th>
          <th style="padding: 8px; text-align: center; color: var(--text-secondary);">Dir</th>
          <th style="padding: 8px; text-align: right; color: var(--text-secondary);">Lot</th>
          <th style="padding: 8px; text-align: right; color: var(--text-secondary);">Open</th>
          <th style="padding: 8px; text-align: right; color: var(--text-secondary);">Close</th>
          <th style="padding: 8px; text-align: right; color: var(--text-secondary);">Pips</th>
          <th style="padding: 8px; text-align: right; color: var(--text-secondary);">Gross</th>
          <th style="padding: 8px; text-align: right; color: var(--text-secondary);">Swap</th>
          <th style="padding: 8px; text-align: right; color: var(--text-secondary);">Net P&L</th>
          <th style="padding: 8px; text-align: center; color: var(--text-secondary);">Outcome</th>
          <th style="padding: 8px; text-align: center; color: var(--text-secondary);">Reason</th>
          <th style="padding: 8px; text-align: right; color: var(--text-secondary);">Duration</th>
          <th style="padding: 8px; text-align: right; color: var(--text-secondary);">Closed</th>
        </tr>
      </thead>
      <tbody>
        @foreach($closedTrades as $trade)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px; font-family: monospace; font-size: 11px;">{{ $trade->mt5_ticket }}</td>
          <td style="padding: 8px; text-align: center;">
            <span style="color: {{ $trade->direction === 'BUY' ? 'var(--success)' : 'var(--error)' }};">{{ $trade->direction }}</span>
          </td>
          <td style="padding: 8px; text-align: right;">{{ $trade->lot_size }}</td>
          <td style="padding: 8px; text-align: right;">{{ number_format($trade->open_price, 2) }}</td>
          <td style="padding: 8px; text-align: right;">{{ number_format($trade->close_price, 2) }}</td>
          <td style="padding: 8px; text-align: right; color: {{ $trade->pnl_pips >= 0 ? 'var(--success)' : 'var(--error)' }};">
            {{ $trade->pnl_pips > 0 ? '+' : '' }}{{ number_format($trade->pnl_pips, 1) }}
          </td>
          <td style="padding: 8px; text-align: right;">${{ number_format($trade->gross_pnl, 2) }}</td>
          <td style="padding: 8px; text-align: right; color: var(--text-muted);">${{ number_format($trade->swap, 2) }}</td>
          <td style="padding: 8px; text-align: right; color: {{ $trade->net_pnl >= 0 ? 'var(--success)' : 'var(--error)' }}; font-weight: 500;">
            ${{ number_format($trade->net_pnl, 2) }}
          </td>
          <td style="padding: 8px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $trade->outcome === 'win' ? 'rgba(16,185,129,0.1)' : ($trade->outcome === 'loss' ? 'rgba(239,68,68,0.1)' : 'rgba(245,158,11,0.1)') }}; color: {{ $trade->outcome === 'win' ? 'var(--success)' : ($trade->outcome === 'loss' ? 'var(--error)' : 'var(--warning)') }};">
              {{ strtoupper($trade->outcome) }}
            </span>
          </td>
          <td style="padding: 8px; text-align: center; color: var(--text-muted); font-size: 10px;">{{ str_replace('_', ' ', strtoupper($trade->close_reason)) }}</td>
          <td style="padding: 8px; text-align: right; color: var(--text-secondary); font-size: 10px;">
            {{ gmdate('H:i:s', $trade->duration_seconds) }}
          </td>
          <td style="padding: 8px; text-align: right; color: var(--text-secondary); font-size: 10px;">
            {{ \Carbon\Carbon::parse($trade->closed_at)->diffForHumans() }}
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif
@endsection
