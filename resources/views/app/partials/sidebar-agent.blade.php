<div class="nav-section">Main</div>
<a href="/app/agent/dashboard" class="nav-item {{ request()->is('app/agent/dashboard') ? 'active' : '' }}">
  <span class="nav-icon">📊</span> Dashboard
</a>

<div class="nav-section">Referrals</div>
<a href="/app/agent/commissions" class="nav-item {{ request()->is("app/agent/commissions*") ? "active" : "" }}">
  <span class="nav-icon">💰</span> Commissions
</a>
<a href="/app/agent/referred-users" class="nav-item {{ request()->is('app/agent/referred-users*') ? 'active' : '' }}">
  <span class="nav-icon">👥</span> Referred Users
</a>

<div class="nav-section">Account</div>
{{-- 21 May 2026: Agent profile link now uses shared user profile route --}}
<a href="{{ route('app.user.profile') }}" class="nav-item {{ request()->is('app/user/profile*') ? 'active' : '' }}">
  <span class="nav-icon">👤</span> Profile
</a>
<a href="/app/user/tickets" class="nav-item {{ request()->is('app/user/tickets*') ? 'active' : '' }}">
  <span class="nav-icon">🎫</span> Support
</a>
