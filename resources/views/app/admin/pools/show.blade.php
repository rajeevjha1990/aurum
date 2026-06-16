@extends('app.layouts.authenticated')

@section('title', 'Pool · ' . $details['pool']->name)
@section('page-title', 'Pool: ' . $details['pool']->name)

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <a href="{{ route('app.admin.pools.index') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Pools</a>
    <h1 style="margin-top: 8px;">{{ $details['pool']->name }}</h1>
    <p style="color: var(--text-secondary);">Owner: {{ $details['owner_name'] }} · Type: {{ strtoupper($details['pool']->type) }} · Status: {{ strtoupper($details['pool']->status) }}</p>
  </div>
</div>

{{-- Pool Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Balance</div>
    <div class="stat-value" style="color: var(--gold);">${{ number_format($details['pool']->total_balance_usc / 100, 2) }}</div>
    <div class="stat-extra">Pool capital</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Available</div>
    <div class="stat-value">${{ number_format($details['pool']->available_balance_usc / 100, 2) }}</div>
    <div class="stat-extra">Free for trades</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Members</div>
    <div class="stat-value">{{ $details['total_members'] }} / {{ $details['pool']->max_users }}</div>
    <div class="stat-extra">{{ $details['pool']->max_users - $details['total_members'] }} slots open</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">HWM</div>
    <div class="stat-value">${{ number_format($details['pool']->hwm_balance_usc / 100, 2) }}</div>
    <div class="stat-extra">High water mark</div>
  </div>
</div>

{{-- Members Table --}}
<div class="card" style="margin-top: 24px;">
  <h2>Members ({{ $details['total_members'] }})</h2>
  
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 10px; text-align: left; color: var(--text-secondary);">User</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Role</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Deposit</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Current Balance</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Share %</th>
          <th style="padding: 10px; text-align: right; color: var(--text-secondary);">Total P&L</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Joined</th>
          <th style="padding: 10px; text-align: center; color: var(--text-secondary);">Action</th>
        </tr>
      </thead>
      <tbody>
        @foreach($details['members'] as $member)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 10px;">
            <div>{{ $member->user_name }}</div>
            <div style="font-size: 11px; color: var(--text-muted);">{{ $member->user_email }}</div>
          </td>
          <td style="padding: 10px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $member->role === 'owner' ? 'rgba(212,169,91,0.1)' : 'var(--bg)' }}; color: {{ $member->role === 'owner' ? 'var(--gold)' : 'var(--text-secondary)' }};">
              {{ strtoupper($member->role) }}
            </span>
          </td>
          <td style="padding: 10px; text-align: right;">${{ number_format($member->deposit_usc / 100, 2) }}</td>
          <td style="padding: 10px; text-align: right; color: var(--gold); font-weight: 500;">${{ number_format($member->current_balance_usc / 100, 2) }}</td>
          <td style="padding: 10px; text-align: right; color: var(--gold);">{{ number_format($member->share_percent, 2) }}%</td>
          <td style="padding: 10px; text-align: right; color: {{ $member->total_pnl_usc >= 0 ? 'var(--success)' : 'var(--error)' }};">
            ${{ number_format($member->total_pnl_usc / 100, 2) }}
          </td>
          <td style="padding: 10px; text-align: center; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($member->joined_at)->format('M j') }}</td>
          <td style="padding: 10px; text-align: center;">
            @if($member->role !== 'owner')
            <form action="{{ route('app.admin.pools.remove-member', [$details['pool']->id, $member->aurum_user_id]) }}" method="POST" style="display: inline;">
              @csrf
              <button type="submit" onclick="return confirm('Remove {{ $member->user_name }}? Balance will be refunded.')" style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: var(--error); padding: 4px 10px; border-radius: 4px; cursor: pointer; font-size: 11px;">Remove</button>
            </form>
            @endif
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

{{-- Add Member Form --}}
@if($details['total_members'] < $details['pool']->max_users)
<div class="card" style="margin-top: 16px;">
  <h2>Add Member</h2>
  <form method="POST" action="{{ route('app.admin.pools.add-member', $details['pool']->id) }}" style="margin-top: 16px;">
    @csrf
    <div style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 12px; align-items: end;">
      <div>
        <label class="form-label">User</label>
        <select name="user_id" class="form-input" required>
          <option value="">Select user...</option>
          @foreach($availableUsers as $user)
            <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="form-label">Initial Deposit (USDT)</label>
        <input type="number" name="deposit_usdt" class="form-input" value="0" min="0" step="0.01" placeholder="Optional">
      </div>
      <div>
        <button type="submit" class="form-button" style="padding: 14px 20px;">+ Add</button>
      </div>
    </div>
    <small style="color: var(--text-muted); font-size: 12px; margin-top: 8px; display: block;">
      Deposit will be debited from user's wallet · Share % auto-calculated
    </small>
  </form>
</div>
@endif

{{-- Simulate Distribution --}}
<div class="card" style="margin-top: 16px; background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%);">
  <h2>🧪 Test Distribution Math</h2>
  <p style="color: var(--text-secondary); font-size: 13px;">Simulate how P&L would split among members (no real money moved)</p>
  
  <form method="POST" action="{{ route('app.admin.pools.simulate', $details['pool']->id) }}" style="margin-top: 16px;">
    @csrf
    <div style="display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: end;">
      <div>
        <label class="form-label">Test P&L (USDT · negative for loss)</label>
        <input type="number" name="pnl_usdt" class="form-input" value="100" step="0.01" required>
      </div>
      <div>
        <button type="submit" class="form-button" style="padding: 14px 20px;">Simulate</button>
      </div>
    </div>
  </form>
  
  @if(session('simulation'))
    @php $sim = session('simulation'); @endphp
    <div style="margin-top: 20px; padding: 16px; background: var(--bg); border-radius: 8px;">
      <div style="margin-bottom: 12px; color: var(--text-secondary); font-size: 13px;">
        Simulation: <strong style="color: {{ $sim['is_profit'] ? 'var(--success)' : 'var(--error)' }};">${{ $sim['total_pnl'] }}</strong> 
        ({{ $sim['is_profit'] ? 'PROFIT' : 'LOSS' }}) · Fee rate: {{ $sim['fee_rate'] }}%
      </div>
      <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--border);">
            <th style="padding: 6px; text-align: left; color: var(--text-secondary);">Member</th>
            <th style="padding: 6px; text-align: right; color: var(--text-secondary);">Share %</th>
            <th style="padding: 6px; text-align: right; color: var(--text-secondary);">Gross P&L</th>
            <th style="padding: 6px; text-align: right; color: var(--text-secondary);">Fee</th>
            <th style="padding: 6px; text-align: right; color: var(--text-secondary);">Net</th>
            <th style="padding: 6px; text-align: right; color: var(--text-secondary);">New Balance</th>
          </tr>
        </thead>
        <tbody>
          @foreach($sim['members'] as $m)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 6px;">{{ $m['name'] }}</td>
            <td style="padding: 6px; text-align: right;">{{ $m['share'] }}%</td>
            <td style="padding: 6px; text-align: right;">${{ $m['gross_pnl'] }}</td>
            <td style="padding: 6px; text-align: right; color: var(--error);">${{ $m['fee'] }}</td>
            <td style="padding: 6px; text-align: right; color: {{ $m['net'] >= 0 ? 'var(--success)' : 'var(--error)' }}; font-weight: 500;">${{ $m['net'] }}</td>
            <td style="padding: 6px; text-align: right; color: var(--gold);">${{ $m['new_balance'] }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
