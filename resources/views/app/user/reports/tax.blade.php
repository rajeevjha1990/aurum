@extends('app.layouts.authenticated')
@section('title', 'Tax Statement')
@section('page-title', 'Tax Statement')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.user.reports') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Reports</a>
  <h1 style="margin-top: 8px;">Tax Statement · FY {{ $fy }}</h1>
  <p style="color: var(--text-secondary);">{{ $statement['date_range']['from'] }} to {{ $statement['date_range']['to'] }}</p>
</div>

{{-- FY Selector --}}
<div class="card" style="margin-bottom: 24px;">
  <form method="GET" style="display: flex; gap: 12px; align-items: end;">
    <div>
      <label class="form-label">Financial Year</label>
      <select name="fy" class="form-input" onchange="this.form.submit()">
        <option value="2024-2025" {{ $fy === '2024-2025' ? 'selected' : '' }}>FY 2024-2025</option>
        <option value="2025-2026" {{ $fy === '2025-2026' ? 'selected' : '' }}>FY 2025-2026</option>
        <option value="2026-2027" {{ $fy === '2026-2027' ? 'selected' : '' }}>FY 2026-2027</option>
      </select>
    </div>
  </form>
</div>

<div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
  <h2>Summary</h2>
  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 24px;">
    <div>
      <div class="stat-label">Trading P&L</div>
      <div style="font-size: 32px; color: {{ $statement['trading_pnl_usc'] >= 0 ? 'var(--success)' : 'var(--error)' }}; font-family: 'Cormorant Garamond';">
        {{ $statement['trading_pnl_usc'] >= 0 ? '+' : '' }}${{ number_format($statement['trading_pnl_usd'], 2) }}
      </div>
      <div style="color: var(--text-muted); font-size: 12px;">{{ number_format($statement['trading_pnl_usc']) }} USC</div>
    </div>
    <div>
      <div class="stat-label">TDS Deducted</div>
      <div style="font-size: 32px; color: var(--warning); font-family: 'Cormorant Garamond';">${{ number_format($statement['tds_deducted_usd'], 2) }}</div>
      <div style="color: var(--text-muted); font-size: 12px;">{{ number_format($statement['tds_deducted_usc']) }} USC</div>
    </div>
    <div>
      <div class="stat-label">Total Deposits</div>
      <div style="font-size: 24px;">{{ number_format($statement['deposits_usc']) }} USC</div>
      <div style="color: var(--text-muted); font-size: 12px;">${{ number_format($statement['deposits_usc']/100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Total Withdrawals</div>
      <div style="font-size: 24px;">{{ number_format($statement['withdrawals_usc']) }} USC</div>
      <div style="color: var(--text-muted); font-size: 12px;">${{ number_format($statement['withdrawals_usc']/100, 2) }}</div>
    </div>
  </div>
</div>

<div class="card" style="margin-top: 16px; background: rgba(245,158,11,0.05); border: 1px solid rgba(245,158,11,0.2);">
  <h3 style="color: var(--warning);">📌 Important</h3>
  <ul style="margin-top: 12px; color: var(--text-secondary); font-size: 13px; line-height: 1.7;">
    <li>This statement is for your tax filing reference</li>
    <li>Consult a CA for proper tax filing (ITR-2 for capital gains)</li>
    <li>Trading P&L typically falls under "Short Term Capital Gains" or "Business Income"</li>
    <li>TDS already deducted is creditable in your tax return</li>
    <li>Keep this statement for 6+ years (tax audit requirement)</li>
  </ul>
</div>
@endsection
