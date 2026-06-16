@extends('app.layouts.authenticated')
@section('title', 'Agent Payouts')
@section('page-title', 'Agent Payout Queue')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>Agent Payouts</h1>
  <p style="color: var(--text-secondary);">Approve commission payouts to agents</p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Pending Payouts</div>
    <div class="stat-value" style="color: var(--warning);">{{ $stats['pending_count'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Amount</div>
    <div class="stat-value">{{ number_format($stats['pending_amount_usc']) }} USC</div>
    <div class="stat-extra">${{ number_format($stats['pending_amount_usc']/100, 2) }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Paid Today</div>
    <div class="stat-value" style="color: var(--success);">{{ number_format($stats['paid_today_usc']) }} USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Paid (All Time)</div>
    <div class="stat-value">{{ number_format($stats['total_paid_usc']) }} USC</div>
  </div>
</div>

<div class="card" style="margin-top: 24px;">
  <form method="GET" style="display: flex; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Status</label>
      <select name="status" class="form-input" onchange="this.form.submit()">
        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
        <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Paid</option>
        <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Rejected</option>
      </select>
    </div>
  </form>
</div>

<div class="card" style="margin-top: 24px;">
  <h2>Payouts ({{ $payouts->count() }})</h2>
  
  @if($payouts->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <p>No payout requests</p>
    </div>
  @else
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">Reference</th>
          <th style="padding: 8px; text-align: left;">Agent</th>
          <th style="padding: 8px; text-align: right;">Amount</th>
          <th style="padding: 8px; text-align: center;">Count</th>
          <th style="padding: 8px; text-align: center;">Method</th>
          <th style="padding: 8px; text-align: center;">Status</th>
          <th style="padding: 8px; text-align: right;">Requested</th>
          <th style="padding: 8px; text-align: center;">Action</th>
        </tr>
      </thead>
      <tbody>
        @foreach($payouts as $p)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px; font-family: monospace; font-size: 11px;">{{ $p->reference }}</td>
          <td style="padding: 8px;">{{ $p->agent_name }}<br><small style="color: var(--text-muted);">{{ $p->agent_email }}</small></td>
          <td style="padding: 8px; text-align: right; color: var(--gold);">{{ number_format($p->payout_amount_usc) }} USC<br><small style="color: var(--text-muted);">${{ number_format($p->payout_amount_usc/100, 2) }}</small></td>
          <td style="padding: 8px; text-align: center;">{{ $p->commission_count }}</td>
          <td style="padding: 8px; text-align: center; font-size: 11px;">{{ str_replace('_', ' ', $p->payout_method) }}</td>
          <td style="padding: 8px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $p->status === 'paid' ? 'rgba(16,185,129,0.15)' : ($p->status === 'rejected' ? 'rgba(239,68,68,0.15)' : 'rgba(245,158,11,0.15)') }}; color: {{ $p->status === 'paid' ? 'var(--success)' : ($p->status === 'rejected' ? 'var(--error)' : 'var(--warning)') }};">
              {{ strtoupper($p->status) }}
            </span>
          </td>
          <td style="padding: 8px; text-align: right; font-size: 11px;">{{ \Carbon\Carbon::parse($p->created_at)->diffForHumans() }}</td>
          <td style="padding: 8px; text-align: center;">
            <a href="{{ route('app.admin.payouts.show', $p->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 3px 10px; border-radius: 4px; text-decoration: none; font-size: 10px;">Review</a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endsection
