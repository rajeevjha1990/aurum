@extends('app.layouts.authenticated')

@section('title', 'TDS Record · ' . $record->reference)
@section('page-title', 'TDS: ' . $record->reference)

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.tds') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to TDS Records</a>
  <h1 style="margin-top: 8px;">{{ $record->reference }}</h1>
  <p style="color: var(--text-secondary);">{{ $record->user_name }} · {{ $record->financial_year }} {{ $record->quarter }}</p>
</div>

{{-- Status Banner --}}
<div class="card" style="margin-bottom: 24px; background: linear-gradient(135deg, var(--bg-card) 0%, {{ $record->status === 'paid_to_govt' ? 'rgba(16,185,129,0.1)' : 'rgba(245,158,11,0.1)' }} 100%);">
  <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 20px;">
    <div>
      <div class="stat-label">Base Amount</div>
      <div style="font-size: 28px; color: var(--gold); font-family: 'Cormorant Garamond';">${{ number_format($record->base_amount_usc / 100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">TDS ({{ $record->tds_percent }}%)</div>
      <div style="font-size: 28px; color: {{ $record->tds_percent > 10 ? 'var(--error)' : 'var(--warning)' }}; font-family: 'Cormorant Garamond';">${{ number_format($record->tds_amount_usc / 100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Net (To User)</div>
      <div style="font-size: 28px; color: var(--success); font-family: 'Cormorant Garamond';">${{ number_format($record->net_amount_usc / 100, 2) }}</div>
    </div>
    <div>
      <div class="stat-label">Status</div>
      <div style="font-size: 18px; margin-top: 8px; color: {{ $record->status === 'paid_to_govt' ? 'var(--success)' : 'var(--warning)' }};">
        {{ strtoupper(str_replace('_', ' ', $record->status)) }}
      </div>
    </div>
  </div>
</div>

{{-- Details --}}
<div class="card" style="margin-bottom: 16px;">
  <h3>Record Details</h3>
  <table style="width: 100%; margin-top: 16px; font-size: 13px;">
    <tr><td style="padding: 8px; color: var(--text-secondary);">Reference:</td><td style="padding: 8px; font-family: monospace;">{{ $record->reference }}</td></tr>
    <tr><td style="padding: 8px; color: var(--text-secondary);">User:</td><td style="padding: 8px;">{{ $record->user_name }} · {{ $record->user_email }}</td></tr>
    <tr><td style="padding: 8px; color: var(--text-secondary);">PAN:</td><td style="padding: 8px; font-family: monospace;">{{ $record->pan_number ?? 'NOT PROVIDED' }}</td></tr>
    <tr><td style="padding: 8px; color: var(--text-secondary);">Financial Year:</td><td style="padding: 8px;">{{ $record->financial_year }} · {{ $record->quarter }}</td></tr>
    <tr><td style="padding: 8px; color: var(--text-secondary);">Created:</td><td style="padding: 8px;">{{ \Carbon\Carbon::parse($record->created_at)->format('M j, Y · g:i A') }}</td></tr>
    @if($record->deducted_at)
    <tr><td style="padding: 8px; color: var(--text-secondary);">Deducted:</td><td style="padding: 8px;">{{ \Carbon\Carbon::parse($record->deducted_at)->format('M j, Y') }}</td></tr>
    @endif
    @if($record->paid_at)
    <tr><td style="padding: 8px; color: var(--text-secondary);">Paid to Govt:</td><td style="padding: 8px;">{{ \Carbon\Carbon::parse($record->paid_at)->format('M j, Y') }}</td></tr>
    <tr><td style="padding: 8px; color: var(--text-secondary);">Challan Number:</td><td style="padding: 8px; font-family: monospace;">{{ $record->challan_number }}</td></tr>
    @endif
    @if($record->notes)
    <tr><td style="padding: 8px; color: var(--text-secondary);">Notes:</td><td style="padding: 8px;">{{ $record->notes }}</td></tr>
    @endif
  </table>
</div>

{{-- Mark Paid Action --}}
@if($record->status !== 'paid_to_govt')
<div class="card" style="border: 1px solid rgba(16,185,129,0.3);">
  <h3 style="color: var(--success);">Mark Paid to Government</h3>
  <p style="color: var(--text-secondary); font-size: 13px; margin-top: 8px;">After depositing TDS to government · enter challan reference number</p>
  
  <form method="POST" action="{{ route('app.admin.tds.mark-paid', $record->id) }}" style="margin-top: 16px;">
    @csrf
    <div class="form-group">
      <label class="form-label">Challan Number</label>
      <input type="text" name="challan_number" class="form-input" placeholder="e.g. 1234567890" required>
    </div>
    <div class="form-group">
      <label class="form-label">Notes (optional)</label>
      <input type="text" name="notes" class="form-input" placeholder="Reference or remarks">
    </div>
    <button type="submit" onclick="return confirm('Mark TDS as paid to government?')" class="form-button" style="background: var(--success); border-color: var(--success);">✓ Mark Paid</button>
  </form>
</div>
@endif
@endsection
