<div class="nav-section">Main</div>
<a href="/app/employee/dashboard" class="nav-item {{ request()->is('app/employee/dashboard') ? 'active' : '' }}">
  <span class="nav-icon">📊</span> Dashboard
</a>

<div class="nav-section">Operations</div>
<a href="/app/employee/tasks" class="nav-item {{ request()->is('app/employee/tasks*') ? 'active' : '' }}">
  <span class="nav-icon">✓</span> My Tasks
</a>
<a href="/app/employee/kyc-reviews" class="nav-item {{ request()->is('app/employee/kyc-reviews*') ? 'active' : '' }}">
  <span class="nav-icon">📋</span> KYC Reviews
</a>
<a href="/app/employee/support" class="nav-item {{ request()->is('app/employee/support*') ? 'active' : '' }}">
  <span class="nav-icon">🎫</span> Support Tickets
</a>

<div class="nav-section">User Management</div>
<a href="/app/employee/users" class="nav-item {{ request()->is('app/employee/users*') ? 'active' : '' }}">
  <span class="nav-icon">👥</span> Users
</a>
<a href="/app/employee/agents" class="nav-item {{ request()->is('app/employee/agents*') ? 'active' : '' }}">
  <span class="nav-icon">🤝</span> Agents
</a>

<div class="nav-section">Reports</div>
<a href="/app/employee/reports" class="nav-item {{ request()->is('app/employee/reports*') ? 'active' : '' }}">
  <span class="nav-icon">📊</span> Reports
</a>
<a href="/app/employee/activity" class="nav-item {{ request()->is('app/employee/activity*') ? 'active' : '' }}">
  <span class="nav-icon">📝</span> Activity Log
</a>

<div class="nav-section">Account</div>
<a href="/app/profile" class="nav-item {{ request()->is('app/profile*') ? 'active' : '' }}">
  <span class="nav-icon">👤</span> Profile
</a>
<a href="/app/security" class="nav-item {{ request()->is('app/security*') ? 'active' : '' }}">
  <span class="nav-icon">🔒</span> Security
</a>
