@extends('app.layouts.authenticated')
@section('title', 'User · ' . $user->name)
@section('page-title', $user->name)

@section('content')
<div style="margin-bottom: 24px;">
  <a href="{{ route('app.admin.users') }}" style="color: var(--text-secondary); font-size: 13px;">← Back to Users</a>
  <h1 style="margin-top: 8px;">{{ $user->name }}</h1>
  <p style="color: var(--text-secondary);">
    {{ $user->email }} · 
    <span style="color: var(--gold);">{{ strtoupper($user->role) }}</span> ·
    Status: <span style="color: {{ $user->status === 'active' ? 'var(--success)' : 'var(--warning)' }};">{{ strtoupper($user->status) }}</span>
  </p>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 16px;">
  <div>
    {{-- Edit Form --}}
    <div class="card">
      <h3>Edit User</h3>
      <form method="POST" action="{{ route('app.admin.users.update', $user->id) }}" style="margin-top: 16px;">
        @csrf
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
          <div class="form-group">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-input" value="{{ $user->name }}" required>
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-input" value="{{ $user->phone }}">
          </div>
          <div class="form-group">
            <label class="form-label">Role</label>
            <select name="role" class="form-input" required>
              <option value="user" {{ $user->role === 'user' ? 'selected' : '' }}>User</option>
              <option value="agent" {{ $user->role === 'agent' ? 'selected' : '' }}>Agent</option>
              <option value="employee" {{ $user->role === 'employee' ? 'selected' : '' }}>Employee</option>
              <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>Admin</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-input" required>
              <option value="active" {{ $user->status === 'active' ? 'selected' : '' }}>Active</option>
              <option value="suspended" {{ $user->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
              <option value="pending" {{ $user->status === 'pending' ? 'selected' : '' }}>Pending</option>
            </select>
          </div>
        </div>
        <label style="display: flex; gap: 8px; margin-bottom: 12px;">
          <input type="checkbox" name="is_kyc_verified" value="1" {{ $user->is_kyc_verified ? 'checked' : '' }}>
          <span>KYC Verified</span>
        </label>
        <button type="submit" class="form-button">Save Changes</button>
      </form>
    </div>
    
    {{-- Password Reset --}}
    <div class="card" style="margin-top: 16px; background: rgba(245,158,11,0.05);">
      <h3 style="color: var(--warning);">Reset Password</h3>
      <form method="POST" action="{{ route('app.admin.users.reset-password', $user->id) }}" style="margin-top: 12px; display: flex; gap: 8px; align-items: end;">
        @csrf
        <div class="form-group" style="flex: 1;">
          <label class="form-label">New Password</label>
          <input type="text" name="new_password" class="form-input" minlength="8" required placeholder="Min 8 characters">
        </div>
        <button type="submit" onclick="return confirm('Reset password? User will not be notified automatically.')" class="form-button" style="padding: 14px 20px;">Reset</button>
      </form>
    </div>
    
    {{-- Recent Trades --}}
    @if($trades->count() > 0)
    <div class="card" style="margin-top: 16px;">
      <h3>Recent Trades (last 10)</h3>
      <div style="overflow-x: auto; margin-top: 12px;">
        <table style="width: 100%; font-size: 12px;">
          @foreach($trades as $t)
          <tr style="border-bottom: 1px solid var(--border);">
            <td style="padding: 6px; color: {{ $t->trade_type === 'buy' ? 'var(--success)' : 'var(--error)' }};">{{ strtoupper($t->trade_type) }} {{ $t->lot_size }}</td>
            <td style="padding: 6px;">${{ number_format($t->entry_price, 2) }}</td>
            <td style="padding: 6px; color: {{ ($t->status === 'open' ? $t->floating_pnl_usc : $t->net_pnl_usc) >= 0 ? 'var(--success)' : 'var(--error)' }};">{{ number_format($t->status === 'open' ? $t->floating_pnl_usc : $t->net_pnl_usc) }} USC</td>
            <td style="padding: 6px; font-size: 10px;">{{ str_replace('_', ' ', $t->status) }}</td>
          </tr>
          @endforeach
        </table>
      </div>
    </div>
    @endif
  </div>
  
  <div>
    {{-- Info --}}
    <div class="card">
      <h3>Account Info</h3>
      <table style="width: 100%; font-size: 12px; margin-top: 12px;">
        <tr><td style="padding: 4px; color: var(--text-secondary);">ID:</td><td style="padding: 4px;">{{ $user->id }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Referral Code:</td><td style="padding: 4px; font-family: monospace; color: var(--gold);">{{ $user->referral_code }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">2FA:</td><td style="padding: 4px;">{{ $user->is_2fa_enabled ? '✓ Enabled' : 'Disabled' }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Wallet:</td><td style="padding: 4px;">{{ number_format($user->balance_usc ?? 0) }} USC</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Locked:</td><td style="padding: 4px;">{{ number_format($user->locked_usc ?? 0) }} USC</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Logins:</td><td style="padding: 4px;">{{ $user->login_count ?? 0 }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Last Login:</td><td style="padding: 4px;">{{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->diffForHumans() : 'Never' }}</td></tr>
        <tr><td style="padding: 4px; color: var(--text-secondary);">Joined:</td><td style="padding: 4px;">{{ \Carbon\Carbon::parse($user->created_at)->format('M j, Y') }}</td></tr>
      </table>
    </div>
    
    @if($referredBy)
    <div class="card" style="margin-top: 16px;">
      <h3>Referred By</h3>
      <p style="margin-top: 8px;">{{ $referredBy->name }}<br><small style="color: var(--text-muted);">{{ $referredBy->email }}</small></p>
    </div>
    @endif
    
    @if($referrals->count() > 0)
    <div class="card" style="margin-top: 16px;">
      <h3>Their Referrals ({{ $referrals->count() }})</h3>
      <ul style="margin-top: 8px; font-size: 12px; list-style: none; padding: 0;">
        @foreach($referrals->take(10) as $r)
        <li style="padding: 4px 0;">{{ $r->name }} <small style="color: var(--text-muted);">· {{ \Carbon\Carbon::parse($r->created_at)->format('M j') }}</small></li>
        @endforeach
      </ul>
    </div>
    @endif
  </div>
</div>
@endsection
