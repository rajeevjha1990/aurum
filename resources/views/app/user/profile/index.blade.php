@extends('app.layouts.authenticated')

@section('title', 'My Profile')
@section('page-title', 'My Profile')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>My Profile</h1>
  <p style="color: var(--text-secondary);">Personal info · Bank accounts · Notifications · Security</p>
</div>

{{-- Tabs Navigation --}}
<div style="display: flex; gap: 8px; margin-bottom: 24px; border-bottom: 1px solid var(--border); padding-bottom: 0;">
  <button onclick="showTab('info')" id="tab-info" class="tab-btn active" style="padding: 12px 20px; background: var(--gold-soft); border: none; border-bottom: 2px solid var(--gold); color: var(--gold); cursor: pointer; font-size: 13px;">Personal Info</button>
  <button onclick="showTab('bank')" id="tab-bank" class="tab-btn" style="padding: 12px 20px; background: transparent; border: none; border-bottom: 2px solid transparent; color: var(--text-secondary); cursor: pointer; font-size: 13px;">Bank Accounts</button>
  <button onclick="showTab('notifications')" id="tab-notifications" class="tab-btn" style="padding: 12px 20px; background: transparent; border: none; border-bottom: 2px solid transparent; color: var(--text-secondary); cursor: pointer; font-size: 13px;">Notifications</button>
  <button onclick="showTab('security')" id="tab-security" class="tab-btn" style="padding: 12px 20px; background: transparent; border: none; border-bottom: 2px solid transparent; color: var(--text-secondary); cursor: pointer; font-size: 13px;">Security</button>
</div>

{{-- INFO TAB --}}
<div id="content-info" class="tab-content">
  <div class="card">
    <h2>Personal Information</h2>
    <form method="POST" action="{{ route('app.user.profile.info') }}" style="margin-top: 16px;">
      @csrf
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-input" value="{{ $user->name }}" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email (cannot change)</label>
          <input type="email" class="form-input" value="{{ $user->email }}" disabled style="opacity: 0.6;">
        </div>
        <div class="form-group">
          <label class="form-label">Phone</label>
          <input type="text" name="phone" class="form-input" value="{{ $user->phone }}" placeholder="+91 XXXXX XXXXX">
        </div>
        <div class="form-group">
          <label class="form-label">Language</label>
          <select name="language" class="form-input">
            <option value="en" {{ $user->language === 'en' ? 'selected' : '' }}>English</option>
            <option value="hi" {{ $user->language === 'hi' ? 'selected' : '' }}>Hindi</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Timezone</label>
          <input type="text" name="timezone" class="form-input" value="{{ $user->timezone ?? 'Asia/Kolkata' }}">
        </div>
        <div class="form-group">
          <label class="form-label">Country</label>
          <input type="text" class="form-input" value="{{ $user->country ?? 'IN' }}" disabled style="opacity: 0.6;">
        </div>
      </div>
      <button type="submit" class="form-button">Save Changes</button>
    </form>
  </div>
  
  {{-- KYC Status --}}
  <div class="card" style="margin-top: 16px;">
    <h3>KYC Status</h3>
    @if($user->is_kyc_verified)
      <div style="margin-top: 12px; padding: 16px; background: rgba(16,185,129,0.1); border-radius: 8px; color: var(--success);">
        ✓ KYC VERIFIED · {{ $user->kyc_verified_at ? \Carbon\Carbon::parse($user->kyc_verified_at)->format('M j, Y') : '' }}
      </div>
    @elseif($kycStatus)
      <div style="margin-top: 12px; padding: 16px; background: rgba(245,158,11,0.1); border-radius: 8px; color: var(--warning);">
        ⏳ KYC PENDING · Submitted {{ \Carbon\Carbon::parse($kycStatus->created_at)->diffForHumans() }}
      </div>
    @else
      <div style="margin-top: 12px; padding: 16px; background: rgba(239,68,68,0.1); border-radius: 8px; color: var(--error);">
        ⚠ KYC NOT SUBMITTED · Required for trading
      </div>
    @endif
  </div>
</div>

{{-- BANK TAB --}}
<div id="content-bank" class="tab-content" style="display: none;">
  <div class="card">
    <h2>Bank Accounts</h2>
    <p style="color: var(--text-secondary); font-size: 13px;">For INR withdrawals · Admin verifies before use</p>
    
    @if($bankAccounts->count() > 0)
    <div style="margin-top: 16px;">
      @foreach($bankAccounts as $bank)
      <div style="padding: 16px; background: var(--bg); border-radius: 8px; margin-bottom: 12px; border: 1px solid {{ $bank->is_primary ? 'var(--gold)' : 'var(--border)' }};">
        <div style="display: flex; justify-content: space-between; align-items: center;">
          <div>
            <div style="font-weight: 500;">{{ $bank->bank_name }} 
              @if($bank->is_primary)<span style="padding: 2px 8px; border-radius: 50px; background: var(--gold-soft); color: var(--gold); font-size: 10px; margin-left: 8px;">PRIMARY</span>@endif
              @if($bank->is_verified)<span style="padding: 2px 8px; border-radius: 50px; background: rgba(16,185,129,0.15); color: var(--success); font-size: 10px; margin-left: 4px;">VERIFIED</span>
              @else<span style="padding: 2px 8px; border-radius: 50px; background: rgba(245,158,11,0.15); color: var(--warning); font-size: 10px; margin-left: 4px;">PENDING</span>@endif
            </div>
            <div style="font-size: 13px; color: var(--text-secondary); margin-top: 4px;">
              {{ $bank->account_holder_name }} · {{ $bank->account_type }}<br>
              Account: ****{{ substr($bank->account_number, -4) }} · IFSC: {{ $bank->ifsc_code }}
              @if($bank->branch_name)<br>{{ $bank->branch_name }}@endif
            </div>
          </div>
          <div style="display: flex; gap: 8px;">
            @if(!$bank->is_primary)
            <form method="POST" action="{{ route('app.user.profile.bank.primary', $bank->id) }}">
              @csrf
              <button type="submit" style="background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 11px;">Set Primary</button>
            </form>
            @endif
            <form method="POST" action="{{ route('app.user.profile.bank.delete', $bank->id) }}">
              @csrf
              <button type="submit" onclick="return confirm('Delete this bank account?')" style="background: rgba(239,68,68,0.1); border: 1px solid var(--error); color: var(--error); padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 11px;">Delete</button>
            </form>
          </div>
        </div>
      </div>
      @endforeach
    </div>
    @endif
    
    {{-- Add Bank Form --}}
    <h3 style="margin-top: 24px;">Add New Bank Account</h3>
    <form method="POST" action="{{ route('app.user.profile.bank.add') }}" style="margin-top: 12px;">
      @csrf
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
        <div class="form-group">
          <label class="form-label">Account Holder Name</label>
          <input type="text" name="account_holder_name" class="form-input" required>
        </div>
        <div class="form-group">
          <label class="form-label">Bank Name</label>
          <input type="text" name="bank_name" class="form-input" placeholder="e.g. HDFC Bank" required>
        </div>
        <div class="form-group">
          <label class="form-label">Account Number</label>
          <input type="text" name="account_number" class="form-input" required maxlength="50">
        </div>
        <div class="form-group">
          <label class="form-label">IFSC Code</label>
          <input type="text" name="ifsc_code" class="form-input" placeholder="HDFC0001234" required maxlength="20" style="text-transform: uppercase;">
        </div>
        <div class="form-group">
          <label class="form-label">Branch (optional)</label>
          <input type="text" name="branch_name" class="form-input">
        </div>
        <div class="form-group">
          <label class="form-label">Account Type</label>
          <select name="account_type" class="form-input" required>
            <option value="savings">Savings</option>
            <option value="current">Current</option>
          </select>
        </div>
      </div>
      <label style="display: flex; gap: 8px; margin-bottom: 12px;">
        <input type="checkbox" name="is_primary" value="1">
        <span>Set as primary account</span>
      </label>
      <button type="submit" class="form-button">Add Bank Account</button>
    </form>
  </div>
</div>

{{-- NOTIFICATIONS TAB --}}
<div id="content-notifications" class="tab-content" style="display: none;">
  <div class="card">
    <h2>Notification Preferences</h2>
    
    <form method="POST" action="{{ route('app.user.profile.notifications') }}" style="margin-top: 16px;">
      @csrf
      
      <h3 style="color: var(--gold); margin-bottom: 12px;">📧 Email Notifications</h3>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 24px;">
        @foreach([
          'email_trade_executed' => 'Trade executed',
          'email_trade_closed' => 'Trade closed',
          'email_kyc_status' => 'KYC status updates',
          'email_withdrawal_status' => 'Withdrawal status',
          'email_deposit_received' => 'Deposit received',
          'email_p2p_activity' => 'P2P activity',
          'email_login_alerts' => 'Login alerts',
          'email_margin_call' => 'Margin call warnings',
          'email_marketing' => 'Marketing emails',
        ] as $field => $label)
        <label style="display: flex; align-items: center; gap: 8px; padding: 8px; background: var(--bg); border-radius: 4px;">
          <input type="checkbox" name="{{ $field }}" value="1" {{ $preferences->$field ? 'checked' : '' }}>
          <span style="font-size: 13px;">{{ $label }}</span>
        </label>
        @endforeach
      </div>
      
      <h3 style="color: var(--gold); margin-bottom: 12px;">📱 SMS Notifications</h3>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 24px;">
        @foreach([
          'sms_trade_executed' => 'Trade executed',
          'sms_margin_call' => 'Margin call warnings',
          'sms_login_alerts' => 'Login alerts',
          'sms_otp' => 'OTP / 2FA codes',
        ] as $field => $label)
        <label style="display: flex; align-items: center; gap: 8px; padding: 8px; background: var(--bg); border-radius: 4px;">
          <input type="checkbox" name="{{ $field }}" value="1" {{ $preferences->$field ? 'checked' : '' }}>
          <span style="font-size: 13px;">{{ $label }}</span>
        </label>
        @endforeach
      </div>
      
      <h3 style="color: var(--gold); margin-bottom: 12px;">💬 Telegram Notifications</h3>
      <div class="form-group">
        <label class="form-label">Telegram Chat ID</label>
        <input type="text" name="telegram_chat_id" class="form-input" value="{{ $preferences->telegram_chat_id }}" placeholder="Get from @userinfobot">
        <small style="color: var(--text-muted); font-size: 11px;">Start chat with @AurumTradeBot first · then enter your chat ID</small>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 24px;">
        @foreach([
          'telegram_enabled' => 'Enable Telegram',
          'telegram_all_trades' => 'All trades',
          'telegram_signals' => 'Trading signals',
          'telegram_margin_call' => 'Margin call warnings',
        ] as $field => $label)
        <label style="display: flex; align-items: center; gap: 8px; padding: 8px; background: var(--bg); border-radius: 4px;">
          <input type="checkbox" name="{{ $field }}" value="1" {{ $preferences->$field ? 'checked' : '' }}>
          <span style="font-size: 13px;">{{ $label }}</span>
        </label>
        @endforeach
      </div>
      
      <button type="submit" class="form-button">Save Preferences</button>
    </form>
  </div>
</div>

{{-- SECURITY TAB --}}
<div id="content-security" class="tab-content" style="display: none;">
  <div class="card">
    <h2>Change Password</h2>
    <form method="POST" action="{{ route('app.user.profile.password') }}" style="margin-top: 16px;">
      @csrf
      <div class="form-group">
        <label class="form-label">Current Password</label>
        <input type="password" name="current_password" class="form-input" required>
      </div>
      <div class="form-group">
        <label class="form-label">New Password (min 8 chars)</label>
        <input type="password" name="new_password" class="form-input" minlength="8" required>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm New Password</label>
        <input type="password" name="new_password_confirmation" class="form-input" minlength="8" required>
      </div>
      <button type="submit" class="form-button">Change Password</button>
    </form>
  </div>
  
  <div class="card" style="margin-top: 16px;">
    <h3>2FA Status</h3>
    @if($user->is_2fa_enabled)
      <div style="margin-top: 12px; color: var(--success);">✓ 2FA is ENABLED</div>
    @else
      <div style="margin-top: 12px; color: var(--warning);">⚠ 2FA is DISABLED · Enable for added security</div>
    @endif
  </div>
  
  <div class="card" style="margin-top: 16px;">
    <h3>Active Devices ({{ $recentLogins->count() }})</h3>
    @if($recentLogins->count() > 0)
    <div style="margin-top: 12px;">
      @foreach($recentLogins as $device)
      <div style="padding: 12px; background: var(--bg); border-radius: 6px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
        <div>
          <div style="font-weight: 500; font-size: 13px;">{{ $device->browser ?? 'Unknown' }} · {{ $device->platform ?? '' }} · {{ $device->device_type ?? '' }}</div>
          <small style="color: var(--text-muted);">IP: {{ $device->ip_address }} · Last active: {{ \Carbon\Carbon::parse($device->last_active_at)->diffForHumans() }}</small>
        </div>
        <form method="POST" action="{{ route('app.user.profile.device.revoke', $device->id) }}">
          @csrf
          <button type="submit" onclick="return confirm('Revoke this device?')" style="background: rgba(239,68,68,0.1); border: 1px solid var(--error); color: var(--error); padding: 4px 12px; border-radius: 4px; cursor: pointer; font-size: 11px;">Revoke</button>
        </form>
      </div>
      @endforeach
    </div>
    @endif
  </div>
  
  @if($recentChanges->count() > 0)
  <div class="card" style="margin-top: 16px;">
    <h3>Recent Profile Changes</h3>
    <table style="width: 100%; font-size: 12px; margin-top: 12px;">
      @foreach($recentChanges as $change)
      <tr style="border-bottom: 1px solid var(--border);">
        <td style="padding: 6px;">{{ $change->field_name }}</td>
        <td style="padding: 6px;">{{ $change->old_value ?? '(empty)' }} → {{ $change->new_value }}</td>
        <td style="padding: 6px; color: var(--text-secondary); font-size: 11px;">{{ \Carbon\Carbon::parse($change->changed_at)->diffForHumans() }}</td>
      </tr>
      @endforeach
    </table>
  </div>
  @endif
</div>

<script>
function showTab(tab) {
  ['info', 'bank', 'notifications', 'security'].forEach(t => {
    document.getElementById('content-' + t).style.display = 'none';
    const btn = document.getElementById('tab-' + t);
    btn.classList.remove('active');
    btn.style.background = 'transparent';
    btn.style.borderBottom = '2px solid transparent';
    btn.style.color = 'var(--text-secondary)';
  });
  document.getElementById('content-' + tab).style.display = 'block';
  const activeBtn = document.getElementById('tab-' + tab);
  activeBtn.classList.add('active');
  activeBtn.style.background = 'var(--gold-soft)';
  activeBtn.style.borderBottom = '2px solid var(--gold)';
  activeBtn.style.color = 'var(--gold)';
}
</script>
@endsection
