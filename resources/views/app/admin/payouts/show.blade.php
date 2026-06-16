@extends('app.layouts.authenticated')
@section('title', 'Payout · ' . $payout->reference)
@section('page-title', 'Payout Detail')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.payouts') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Payouts</a>
  <h1 style="margin-top: 8px;">{{ $payout->reference }}</h1>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 16px;">
  <div>
    <div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
      <h2>Payout Summary</h2>
      <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-top: 16px;">
        <div>
          <div class="stat-label">Amount</div>
          <div style="font-size: 28px; color: var(--gold); font-family: 'Cormorant Garamond';">{{ number_format($payout->payout_amount_usc) }} USC</div>
          <div style="font-size: 12px; color: var(--text-muted);">${{ number_format($payout->payout_amount_usc/100, 2) }}</div>
        </div>
        <div>
          <div class="stat-label">Commission Count</div>
          <div style="font-size: 24px;">{{ $payout->commission_count }}</div>
        </div>
        <div>
          <div class="stat-label">Status</div>
          <div style="font-size: 18px; color: {{ $payout->status === 'paid' ? 'var(--success)' : ($payout->status === 'rejected' ? 'var(--error)' : 'var(--warning)') }};">{{ strtoupper($payout->status) }}</div>
        </div>
      </div>
    </div>
    
    {{-- Action Form --}}
    @if($payout->status === 'pending')
    <div class="card" style="margin-top: 16px;">
      <h3>Process Payout</h3>
      <p style="color: var(--text-secondary); font-size: 13px; margin-top: 8px;">
        Method: <strong>{{ str_replace('_', ' ', $payout->payout_method) }}</strong>
        @if($payout->payout_method === 'wallet_credit')
          · Approving will instantly credit agent wallet
        @endif
      </p>
      
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 16px;">
        <form method="POST" action="{{ route('app.admin.payouts.approve', $payout->id) }}">
          @csrf
          <button type="submit" onclick="return confirm('Approve payout of {{ number_format($payout->payout_amount_usc) }} USC?')" class="form-button" style="background: var(--success); border: 1px solid var(--success); width: 100%;">✓ Approve & Pay</button>
        </form>
        <form method="POST" action="{{ route('app.admin.payouts.reject', $payout->id) }}" onsubmit="return confirmReject(this);">
          @csrf
          <input type="hidden" name="reason" value="">
          <button type="submit" style="background: rgba(239,68,68,0.1); border: 1px solid var(--error); color: var(--error); padding: 14px; border-radius: 4px; cursor: pointer; width: 100%;">✗ Reject</button>
        </form>
      </div>
    </div>
    @endif
    
    {{-- Linked Commissions --}}
    <div class="card" style="margin-top: 16px;">
      <h3>Linked Commissions ({{ $commissions->count() }})</h3>
      <div style="overflow-x: auto; margin-top: 12px;">
        <table style="width: 100%; font-size: 12px;">
          <thead>
            <tr style="border-bottom: 1px solid var(--border);">
              <th style="padding: 6px; text-align: left;">Date</th>
              <th style="padding: 6px; text-align: left;">From User</th>
              <th style="padding: 6px; text-align: center;">Source</th>
              <th style="padding: 6px; text-align: right;">Commission</th>
            </tr>
          </thead>
          <tbody>
            @foreach($commissions as $c)
            <tr style="border-bottom: 1px solid var(--border);">
              <td style="padding: 6px; font-size: 11px;">{{ \Carbon\Carbon::parse($c->created_at)->format('M j · g:i A') }}</td>
              <td style="padding: 6px;">{{ $c->referred_name }}</td>
              <td style="padding: 6px; text-align: center; font-size: 10px;">{{ strtoupper(str_replace('_', ' ', $c->source_type)) }}</td>
              <td style="padding: 6px; text-align: right; color: var(--gold);">{{ number_format($c->commission_usc) }} USC</td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
  
  <div>
    {{-- Agent Info --}}
    <div class="card">
      <h3>Agent Info</h3>
      <table style="width: 100%; margin-top: 12px; font-size: 13px;">
        <tr><td style="padding: 4px; color: var(--text-secondary);">Name:</td><td style="padding: 4px;">{{ $payout->agent_name }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Email:</td><td style="padding: 4px;">{{ $payout->agent_email }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Phone:</td><td style="padding: 4px;">{{ $payout->agent_phone ?? '-' }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Method:</td><td style="padding: 4px;">{{ str_replace('_', ' ', $payout->payout_method) }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Requested:</td><td style="padding: 4px;">{{ \Carbon\Carbon::parse($payout->created_at)->format('M j · g:i A') }}</td></tr>
        @if($payout->paid_at)
        <tr><td style="padding: 4px; color: var(--text-secondary);">Paid:</td><td style="padding: 4px; color: var(--success);">{{ \Carbon\Carbon::parse($payout->paid_at)->format('M j · g:i A') }}</td></tr>
        @endif
      </table>
    </div>
    
    @if($bank)
    <div class="card" style="margin-top: 16px;">
      <h3>Bank Account</h3>
      <table style="width: 100%; margin-top: 12px; font-size: 13px;">
        <tr><td style="padding: 4px; color: var(--text-secondary);">Bank:</td><td style="padding: 4px;">{{ $bank->bank_name }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Holder:</td><td style="padding: 4px;">{{ $bank->account_holder_name }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Account:</td><td style="padding: 4px; font-family: monospace;">{{ $bank->account_number }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">IFSC:</td><td style="padding: 4px; font-family: monospace;">{{ $bank->ifsc_code }}</td></tr>
      </table>
    </div>
    @endif
    
    @if($payout->admin_notes)
    <div class="card" style="margin-top: 16px;">
      <h3>Admin Notes</h3>
      <p style="margin-top: 8px; font-size: 13px;">{{ $payout->admin_notes }}</p>
    </div>
    @endif
  </div>
</div>

<script>
function confirmReject(form) {
  const reason = prompt('Reason for rejection:');
  if (!reason || reason.trim() === '') return false;
  form.querySelector('input[name="reason"]').value = reason;
  return confirm('Reject this payout?');
}
</script>
@endsection
