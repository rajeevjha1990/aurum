@extends('app.layouts.authenticated')

@section('title', 'TDS Records · Aurum Admin')
@section('page-title', 'TDS Management')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>TDS Records</h1>
  <p style="color: var(--text-secondary);">Tax Deducted at Source · 5% on withdrawals (20% if no PAN) · Indian tax compliance</p>
</div>

{{-- Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Records</div>
    <div class="stat-value">{{ $stats['total_records'] }}</div>
    <div class="stat-extra">All TDS entries</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Base</div>
    <div class="stat-value">${{ number_format($stats['total_base_amount'] / 100, 2) }}</div>
    <div class="stat-extra">Withdrawal amounts</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total TDS Collected</div>
    <div class="stat-value" style="color: var(--gold);">${{ number_format($stats['total_tds_collected'] / 100, 2) }}</div>
    <div class="stat-extra">5% standard</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Net Paid Out</div>
    <div class="stat-value" style="color: var(--success);">${{ number_format($stats['total_net_paid'] / 100, 2) }}</div>
    <div class="stat-extra">After TDS</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Govt Payment</div>
    <div class="stat-value" style="color: var(--warning);">${{ number_format($stats['pending_govt_payment'] / 100, 2) }}</div>
    <div class="stat-extra">Quarterly due</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Paid to Govt</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['paid_to_govt'] }}</div>
    <div class="stat-extra">Records cleared</div>
  </div>
</div>

{{-- Test TDS Creator --}}
<div class="card" style="margin-top: 24px; background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
  <h2>🧪 Test TDS Calculation</h2>
  <p style="color: var(--text-secondary); font-size: 13px;">Simulate withdrawal TDS · Uses approved KYC PAN if available</p>
  
  <form method="POST" action="{{ route('app.admin.tds.create-test') }}" style="margin-top: 16px;">
    @csrf
    <div style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 12px; align-items: end;">
      <div>
        <label class="form-label">User</label>
        <select name="user_id" class="form-input" required>
          <option value="">Select user...</option>
          @foreach(\DB::table('aurum_users')->orderBy('name')->get() as $user)
            <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="form-label">Withdrawal Amount (USDT)</label>
        <input type="number" name="amount_usdt" class="form-input" value="1000" min="0.01" step="0.01" required>
      </div>
      <div>
        <button type="submit" class="form-button" style="padding: 14px 20px;">Calculate</button>
      </div>
    </div>
  </form>
</div>

{{-- Quarterly Summary --}}
@if(count($quarterlySummary) > 0)
<div class="card" style="margin-top: 24px;">
  <h2>Quarterly TDS Summary (for govt deposits)</h2>
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 10px; text-align: left; color: var(--text-secondary);">FY</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Quarter</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Records</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Base Amount</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">TDS Total</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Net Paid</th>
        </tr>
      </thead>
      <tbody>
        @foreach($quarterlySummary as $q)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 10px; font-family: monospace;">{{ $q->financial_year }}</td>
          <td style="padding: 10px; text-align: center; color: var(--gold);">{{ $q->quarter }}</td>
          <td style="padding: 10px; text-align: right;">{{ $q->record_count }}</td>
          <td style="padding: 10px; text-align: right;">${{ number_format($q->total_base / 100, 2) }}</td>
          <td style="padding: 10px; text-align: right; color: var(--gold); font-weight: 500;">${{ number_format($q->total_tds / 100, 2) }}</td>
          <td style="padding: 10px; text-align: right; color: var(--success);">${{ number_format($q->total_net / 100, 2) }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

{{-- All TDS Records --}}
<div class="card" style="margin-top: 24px;">
  <h2>TDS Records ({{ $records->count() }})</h2>
  
  @if($records->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">📋</div>
      <p style="margin-top: 12px;">No TDS records yet</p>
      <p style="font-size: 12px; margin-top: 8px;">Test with form above</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Reference</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">User</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">PAN</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Base</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">%</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">TDS</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Net</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">FY/Q</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Status</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($records as $rec)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $rec->reference }}</td>
            <td style="padding: 10px;">{{ $rec->user_name }}</td>
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $rec->pan_number ?? 'NO PAN' }}</td>
            <td style="padding: 10px; text-align: right;">${{ number_format($rec->base_amount_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: center; color: {{ $rec->tds_percent > 10 ? 'var(--error)' : 'var(--gold)' }};">{{ $rec->tds_percent }}%</td>
            <td style="padding: 10px; text-align: right; color: var(--gold); font-weight: 500;">${{ number_format($rec->tds_amount_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: right; color: var(--success);">${{ number_format($rec->net_amount_usc / 100, 2) }}</td>
            <td style="padding: 10px; text-align: center; font-size: 11px;">{{ $rec->financial_year }} {{ $rec->quarter }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $rec->status === 'paid_to_govt' ? 'rgba(16,185,129,0.1)' : 'rgba(245,158,11,0.1)' }}; color: {{ $rec->status === 'paid_to_govt' ? 'var(--success)' : 'var(--warning)' }};">
                {{ strtoupper(str_replace('_', ' ', $rec->status)) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: center;">
              <a href="{{ route('app.admin.tds.show', $rec->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 4px 12px; border-radius: 4px; text-decoration: none; font-size: 11px;">View</a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
