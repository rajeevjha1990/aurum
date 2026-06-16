@extends('app.layouts.authenticated')

@section('title', 'P2P Disputes · Aurum Admin')
@section('page-title', 'P2P Disputes')

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.p2p') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to P2P Dashboard</a>
  <h1 style="margin-top: 8px;">P2P Disputes</h1>
  <p style="color: var(--text-secondary);">Trade disputes · Admin resolution · Wallet adjustments</p>
</div>

{{-- Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Disputes</div>
    <div class="stat-value">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Open</div>
    <div class="stat-value" style="color: var(--error);">{{ $stats['open'] }}</div>
    <div class="stat-extra">Need action</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Under Review</div>
    <div class="stat-value" style="color: var(--warning);">{{ $stats['under_review'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Resolved</div>
    <div class="stat-value" style="color: var(--success);">{{ $stats['resolved'] }}</div>
  </div>
</div>

{{-- Raise Test Dispute (for demo) --}}
<div class="card" style="margin-top: 24px; background: linear-gradient(135deg, var(--bg-card) 0%, rgba(245,158,11,0.1) 100%);">
  <h2>🧪 Raise Test Dispute</h2>
  <p style="color: var(--text-secondary); font-size: 13px;">Simulate dispute on active trade · For testing admin resolution flow</p>
  
  @php $activeTrades = \DB::table('aurum_p2p_trades')->whereIn('status', ['awaiting_payment', 'payment_marked'])->get(); @endphp
  
  @if($activeTrades->count() > 0)
  <form method="POST" action="{{ route('app.admin.p2p.raise-test-dispute') }}" style="margin-top: 16px;">
    @csrf
    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 12px; align-items: end;">
      <div>
        <label class="form-label">Trade</label>
        <select name="trade_id" class="form-input" required>
          @foreach($activeTrades as $t)
          <option value="{{ $t->id }}">{{ $t->reference }} · ${{ $t->amount_usc/100 }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="form-label">Raised By</label>
        <select name="user_id" class="form-input" required>
          @foreach(\DB::table('aurum_users')->whereIn('id', $activeTrades->pluck('maker_user_id')->merge($activeTrades->pluck('taker_user_id'))->unique())->get() as $u)
          <option value="{{ $u->id }}">{{ $u->name }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="form-label">Reason</label>
        <select name="reason" class="form-input">
          <option value="payment_not_received">Payment not received</option>
          <option value="wrong_amount">Wrong amount</option>
          <option value="fake_proof">Fake proof</option>
          <option value="partial_payment">Partial payment</option>
          <option value="other">Other</option>
        </select>
      </div>
      <div>
        <button type="submit" class="form-button" style="padding: 14px 20px;">Raise</button>
      </div>
    </div>
    <input type="hidden" name="description" value="Test dispute for demo">
  </form>
  @else
  <p style="margin-top: 12px; color: var(--text-secondary); font-size: 13px;">No active trades available · Create trade first to test disputes</p>
  @endif
</div>

{{-- Disputes Table --}}
<div class="card" style="margin-top: 24px;">
  <h2>All Disputes ({{ $disputes->count() }})</h2>
  
  @if($disputes->count() === 0)
    <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
      <div style="font-size: 48px; opacity: 0.3;">⚖️</div>
      <p style="margin-top: 12px;">No disputes yet</p>
    </div>
  @else
    <div style="overflow-x: auto; margin-top: 16px;">
      <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Reference</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Trade</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Raised By</th>
            <th style="padding: 10px; text-align: left; color: var(--text-secondary);">Reason</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Amount</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Status</th>
            <th style="padding: 10px; text-align: right; color: var(--text-secondary);">When</th>
            <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($disputes as $d)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $d->reference }}</td>
            <td style="padding: 10px; font-family: monospace; font-size: 11px;">{{ $d->trade_reference }}</td>
            <td style="padding: 10px;">{{ $d->raised_by_name }}</td>
            <td style="padding: 10px;">{{ str_replace('_', ' ', strtoupper($d->reason)) }}</td>
            <td style="padding: 10px; text-align: right; color: var(--gold);">${{ number_format($d->trade_amount / 100, 2) }}</td>
            <td style="padding: 10px; text-align: center;">
              <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ in_array($d->status, ['open', 'under_review']) ? 'rgba(245,158,11,0.1)' : 'rgba(16,185,129,0.1)' }}; color: {{ in_array($d->status, ['open', 'under_review']) ? 'var(--warning)' : 'var(--success)' }};">
                {{ strtoupper(str_replace('_', ' ', $d->status)) }}
              </span>
            </td>
            <td style="padding: 10px; text-align: right; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($d->created_at)->diffForHumans() }}</td>
            <td style="padding: 10px; text-align: center;">
              <a href="{{ route('app.admin.p2p.dispute-detail', $d->id) }}" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 4px 12px; border-radius: 4px; text-decoration: none; font-size: 11px;">Review</a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
