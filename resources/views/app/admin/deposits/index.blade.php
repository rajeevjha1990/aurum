@extends('app.layouts.authenticated')

@section('title', 'Deposits · Aurum Admin')
@section('page-title', 'Deposit Requests')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>Deposit Requests</h1>
  <p style="color: var(--text-secondary);">User deposit requests · Approval pipeline</p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Deposits</div>
    <div class="stat-value">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending</div>
    <div class="stat-value" style="color: var(--warning);">{{ $stats['pending'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Approved</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['approved'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Rejected</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['rejected'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Amount</div>
    <div class="stat-value" style="color: var(--gold);">${{ number_format($stats['total_amount'] / 100, 2) }}</div>
  </div>
</div>

<div class="card" style="margin-top: 24px;">
  <h2>Deposits ({{ $deposits->count() }})</h2>
  
  @if($deposits->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">⬇️</div>
      <p style="margin-top: 12px;">No deposit requests yet</p>
      <p style="font-size: 12px; margin-top: 8px;">Users will submit via wallet UI (Phase 11.5)</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Reference</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">User</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Amount</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Method</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Status</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Requested</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($deposits as $dep)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $dep->reference }}</td>
            <td style="padding: 10px;">{{ $dep->user_name ?? '—' }}</td>
            <td style="padding: 10px; text-align: right; color: var(--gold); font-weight: 500;">${{ number_format($dep->amount_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: center; color: var(--text-secondary);">{{ strtoupper($dep->method ?? 'UPI') }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $dep->status === 'pending' ? 'rgba(245,158,11,0.1)' : ($dep->status === 'approved' ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)') }}; color: {{ $dep->status === 'pending' ? 'var(--warning)' : ($dep->status === 'approved' ? 'var(--success)' : 'var(--error)') }};">
                {{ strtoupper($dep->status) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($dep->created_at)->diffForHumans() }}</td>
            <td style="padding: 10px; text-align: center;">
              @if($dep->status === 'pending')
              <form action="{{ route('app.admin.deposits.approve', $dep->id) }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" onclick="return confirm('Approve and credit ${{ number_format($dep->amount_usc / 100, 2) }}?')" style="background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.3); color: var(--success); padding: 4px 10px; border-radius: 4px; cursor: pointer; font-size: 11px;">Approve</button>
              </form>
              <form action="{{ route('app.admin.deposits.reject', $dep->id) }}" method="POST" style="display: inline; margin-left: 4px;">
                @csrf
                <input type="hidden" name="reason" value="Manually rejected">
                <button type="submit" onclick="return confirm('Reject?')" style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: var(--error); padding: 4px 10px; border-radius: 4px; cursor: pointer; font-size: 11px;">Reject</button>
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
@endsection
