@extends('app.layouts.authenticated')
@section('title', 'Agent Dashboard')
@section('page-title', 'Agent Dashboard')

@section('content')
<div style="margin-bottom: 24px;">
  <h1>Agent Dashboard</h1>
  <p style="color: var(--text-secondary);">Welcome {{ $agent->name }} · Manage your referrals & earnings</p>
</div>

{{-- Referral Code Hero Card --}}
<div class="card" style="background: linear-gradient(135deg, var(--bg-card) 0%, var(--gold-soft) 100%); margin-bottom: 24px;">
  <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px; align-items: center;">
    <div>
      <div class="stat-label">Your Referral Code</div>
      <div style="font-size: 36px; color: var(--gold); font-family: 'Cormorant Garamond'; font-weight: 700; letter-spacing: 2px;">{{ $agent->referral_code }}</div>
      <div style="margin-top: 12px;">
        <button onclick="copyCode()" id="copy-code-btn" style="background: var(--gold-soft); border: 1px solid var(--gold); color: var(--gold); padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 13px;">📋 Copy Code</button>
      </div>
    </div>
    <div>
      <div class="stat-label">Your Referral Link</div>
      <div style="margin-top: 8px; display: flex; gap: 8px;">
        <input type="text" id="referral-link" value="{{ $referralLink }}" readonly style="flex: 1; background: var(--bg); border: 1px solid var(--border); color: var(--text); padding: 10px 14px; border-radius: 6px; font-size: 12px; font-family: monospace;">
        <button onclick="copyLink()" id="copy-link-btn" style="background: var(--gold); border: none; color: white; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-size: 13px; white-space: nowrap;">📋 Copy Link</button>
      </div>
      <div style="margin-top: 12px; display: flex; gap: 8px;">
        <a href="https://wa.me/?text=Join%20me%20on%20Aurum%20Trade:%20{{ urlencode($referralLink) }}" target="_blank" style="background: #25D366; color: white; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-size: 12px;">WhatsApp</a>
        <a href="https://t.me/share/url?url={{ urlencode($referralLink) }}&text=Join%20Aurum%20Trade" target="_blank" style="background: #0088cc; color: white; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-size: 12px;">Telegram</a>
        <a href="mailto:?subject=Join%20Aurum%20Trade&body={{ urlencode('Join me on Aurum Trade: ' . $referralLink) }}" style="background: var(--bg); border: 1px solid var(--border); color: var(--text); padding: 8px 14px; border-radius: 6px; text-decoration: none; font-size: 12px;">Email</a>
      </div>
    </div>
  </div>
</div>

{{-- Main Stats --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-label">Total Referred</div>
    <div class="stat-value" style="color: var(--gold);">{{ $totalReferred }}</div>
    <div class="stat-extra">All time</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">KYC Verified</div>
    <div class="stat-value" style="color: var(--success);">{{ $kycVerified }}</div>
    <div class="stat-extra">{{ $totalReferred > 0 ? round(($kycVerified/$totalReferred)*100) : 0 }}% conversion</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Active Users</div>
    <div class="stat-value">{{ $activeUsers }}</div>
    <div class="stat-extra">Last 30 days</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">New This Month</div>
    <div class="stat-value">{{ $newThisMonth }}</div>
  </div>
</div>

<div class="stat-grid" style="margin-top: 16px;">
  <div class="stat-card">
    <div class="stat-label">Total Trades by Referred</div>
    <div class="stat-value">{{ $totalTrades }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Trading Volume</div>
    <div class="stat-value">{{ number_format($tradingVolume) }} USC</div>
    <div class="stat-extra">${{ number_format($tradingVolume/100, 2) }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Platform Fees Generated</div>
    <div class="stat-value" style="color: var(--gold);">{{ number_format($totalFees) }} USC</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Estimated Commission</div>
    <div class="stat-value" style="color: var(--success);">{{ number_format($commissionSummary["total_earned_usc"]) }} USC</div>
    <div class="stat-extra">Total earned</div>
  </div>
</div>

{{-- Referred Users Table --}}
<div class="card" style="margin-top: 24px;">
  <div style="display: flex; justify-content: space-between; align-items: center;">
    <h2>Your Referred Users ({{ $referredUsers->count() }})</h2>
    <a href="{{ route('app.agent.referred-users') }}" style="color: var(--gold); font-size: 13px;">View All →</a>
  </div>
  
  @if($referredUsers->count() === 0)
    <div style="text-align: center; padding: 40px;">
      <div style="font-size: 48px; opacity: 0.3;">👥</div>
      <p style="margin-top: 12px; color: var(--text-secondary);">No referrals yet</p>
      <p style="color: var(--text-muted); font-size: 12px; margin-top: 8px;">Share your code/link to start earning</p>
    </div>
  @else
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">Name</th>
          <th style="padding: 8px; text-align: left;">Email</th>
          <th style="padding: 8px; text-align: center;">KYC</th>
          <th style="padding: 8px; text-align: center;">Status</th>
          <th style="padding: 8px; text-align: right;">Joined</th>
          <th style="padding: 8px; text-align: right;">Last Active</th>
        </tr>
      </thead>
      <tbody>
        @foreach($referredUsers->take(10) as $u)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px;">{{ $u->name }}</td>
          <td style="padding: 8px; font-size: 12px; color: var(--text-secondary);">{{ $u->email }}</td>
          <td style="padding: 8px; text-align: center;">
            @if($u->is_kyc_verified)
              <span style="color: var(--success);">✓</span>
            @else
              <span style="color: var(--warning);">⏳</span>
            @endif
          </td>
          <td style="padding: 8px; text-align: center;">
            <span style="padding: 2px 8px; border-radius: 50px; font-size: 10px; background: {{ $u->status === 'active' ? 'rgba(16,185,129,0.15)' : 'rgba(245,158,11,0.15)' }}; color: {{ $u->status === 'active' ? 'var(--success)' : 'var(--warning)' }};">
              {{ strtoupper($u->status ?? 'pending') }}
            </span>
          </td>
          <td style="padding: 8px; text-align: right; font-size: 11px; color: var(--text-secondary);">{{ \Carbon\Carbon::parse($u->created_at)->format('M j, Y') }}</td>
          <td style="padding: 8px; text-align: right; font-size: 11px; color: var(--text-secondary);">{{ $u->last_login_at ? \Carbon\Carbon::parse($u->last_login_at)->diffForHumans() : 'Never' }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>

{{-- Recent Trading Activity --}}
@if(count($recentActivity) > 0)
<div class="card" style="margin-top: 24px;">
  <h2>Recent Trading Activity</h2>
  <div style="overflow-x: auto; margin-top: 16px;">
    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
      <thead>
        <tr style="border-bottom: 1px solid var(--border);">
          <th style="padding: 8px; text-align: left;">User</th>
          <th style="padding: 8px; text-align: center;">Type</th>
          <th style="padding: 8px; text-align: right;">Lot</th>
          <th style="padding: 8px; text-align: right;">P&L</th>
          <th style="padding: 8px; text-align: center;">Status</th>
          <th style="padding: 8px; text-align: right;">When</th>
        </tr>
      </thead>
      <tbody>
        @foreach($recentActivity as $t)
        <tr style="border-bottom: 1px solid var(--border);">
          <td style="padding: 8px;">{{ $t->user_name }}</td>
          <td style="padding: 8px; text-align: center; color: {{ $t->trade_type === 'buy' ? 'var(--success)' : 'var(--error)' }};">{{ strtoupper($t->trade_type) }}</td>
          <td style="padding: 8px; text-align: right;">{{ $t->lot_size }}</td>
          <td style="padding: 8px; text-align: right; color: {{ ($t->status === 'open' ? $t->floating_pnl_usc : $t->net_pnl_usc) >= 0 ? 'var(--success)' : 'var(--error)' }};">
            {{ number_format($t->status === 'open' ? $t->floating_pnl_usc : $t->net_pnl_usc) }} USC
          </td>
          <td style="padding: 8px; text-align: center; font-size: 10px;">{{ strtoupper($t->status) }}</td>
          <td style="padding: 8px; text-align: right; font-size: 10px; color: var(--text-secondary);">{{ \Carbon\Carbon::parse($t->opened_at)->diffForHumans() }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

<script>
function copyCode() {
  navigator.clipboard.writeText('{{ $agent->referral_code }}');
  const btn = document.getElementById('copy-code-btn');
  const orig = btn.innerHTML;
  btn.innerHTML = '✓ Copied!';
  btn.style.background = 'var(--success)';
  btn.style.color = 'white';
  setTimeout(() => { btn.innerHTML = orig; btn.style.background = 'var(--gold-soft)'; btn.style.color = 'var(--gold)'; }, 2000);
}

function copyLink() {
  const link = document.getElementById('referral-link');
  link.select();
  navigator.clipboard.writeText(link.value);
  const btn = document.getElementById('copy-link-btn');
  const orig = btn.innerHTML;
  btn.innerHTML = '✓ Copied!';
  setTimeout(() => { btn.innerHTML = orig; }, 2000);
}
</script>
@endsection
