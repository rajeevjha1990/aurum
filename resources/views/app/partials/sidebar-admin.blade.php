<div class="nav-section">Overview</div>
<a href="/app/admin/dashboard" class="nav-item {{ request()->is('app/admin/dashboard') ? 'active' : '' }}">
  <span class="nav-icon">📊</span> Dashboard
</a>
<a href="/app/admin/reports" class="nav-item {{ request()->is('app/admin/reports*') ? 'active' : '' }}">
  <span class="nav-icon">📈</span> Reports
</a>

<div class="nav-section">MT5 Trading</div>
<a href="/app/admin/mt5" class="nav-item {{ request()->is('app/admin/mt5') ? 'active' : '' }}">
  <span class="nav-icon">⚡</span> Live MT5
</a>
<a href="/app/admin/mt5/positions" class="nav-item {{ request()->is('app/admin/mt5/positions') ? 'active' : '' }}">
  <span class="nav-icon">📈</span> Active Positions
</a>
<a href="/app/admin/mt5/history" class="nav-item {{ request()->is('app/admin/mt5/history') ? 'active' : '' }}">
  <span class="nav-icon">📜</span> Trade History
</a>
<a href="/app/admin/mt5/order/new" class="nav-item {{ request()->is('app/admin/mt5/order/new') ? 'active' : '' }}">
  <span class="nav-icon">➕</span> New Order
</a>
<a href="/app/admin/mt5/orders" class="nav-item {{ request()->is('app/admin/mt5/orders') ? 'active' : '' }}">
  <span class="nav-icon">📋</span> Order Queue
</a>
<a href="/app/admin/signals" class="nav-item {{ request()->is('app/admin/signals*') ? 'active' : '' }}">
  <span class="nav-icon">🎯</span> Signals
</a>
<a href="/app/admin/trade-manager" class="nav-item {{ request()->is('app/admin/trade-manager*') ? 'active' : '' }}">
  <span class="nav-icon">📋</span> Trade Manager
</a>
<a href="/app/admin/trade-brain" class="nav-item {{ request()->is('app/admin/trade-brain*') ? 'active' : '' }}">
  <span class="nav-icon">🧠</span> Trade Brain
</a>
<a href="/app/admin/patterns" class="nav-item {{ request()->is('app/admin/patterns*') ? 'active' : '' }}">
  <span class="nav-icon">🧬</span> Pattern Strategy
</a>
<a href="/app/admin/journey-stats" class="nav-item {{ request()->is('app/admin/journey-stats*') ? 'active' : '' }}">
  <span class="nav-icon">🧭</span> Journey Stats
</a>
<a href="/app/admin/signal-learning" class="nav-item {{ request()->is('app/admin/signal-learning*') ? 'active' : '' }}">
  <span class="nav-icon">🧠</span> Signal Learning
</a>
<a href="/app/admin/signal-groups" class="nav-item {{ request()->is('app/admin/signal-groups*') ? 'active' : '' }}">
  <span class="nav-icon">📊</span> Signal Groups
</a>
<a href="/app/admin/signal-readiness" class="nav-item {{ request()->is('app/admin/signal-readiness*') ? 'active' : '' }}">
  <span class="nav-icon">📡</span> Signal Readiness
</a>

<div class="nav-section">User Trading</div>
<a href="/app/admin/user-trades" class="nav-item {{ request()->is('app/admin/user-trades*') && !request()->is('app/admin/user-trades/audit*') ? 'active' : '' }}">
  <span class="nav-icon">📥</span> Trade Approval
</a>
<a href="/app/admin/user-trades/audit" class="nav-item {{ request()->is('app/admin/user-trades/audit*') ? 'active' : '' }}">
  <span class="nav-icon">🔍</span> Trade Audit
</a>

<div class="nav-section">P2P</div>
<a href="/app/admin/p2p" class="nav-item {{ request()->is('app/admin/p2p*') ? 'active' : '' }}">
  <span class="nav-icon">🔁</span> P2P Dashboard
</a>

<div class="nav-section">Pools</div>
<a href="/app/admin/pools" class="nav-item {{ request()->is('app/admin/pools*') ? 'active' : '' }}">
  <span class="nav-icon">👨‍👩‍👧</span> Family Pools
</a>

<div class="nav-section">Finance</div>
<a href="/app/admin/payouts" class="nav-item {{ request()->is("app/admin/payouts*") ? "active" : "" }}">
  <span class="nav-icon">💰</span> Agent Payouts
</a>
<a href="/app/admin/wallets" class="nav-item {{ request()->is('app/admin/wallets*') ? 'active' : '' }}">
  <span class="nav-icon">👛</span> Wallets
</a>
<a href="/app/admin/deposits" class="nav-item {{ request()->is('app/admin/deposits*') ? 'active' : '' }}">
  <span class="nav-icon">⬇️</span> Deposits
</a>
<a href="/app/admin/withdrawals" class="nav-item {{ request()->is('app/admin/withdrawals*') ? 'active' : '' }}">
  <span class="nav-icon">⬆️</span> Withdrawals
</a>
<a href="/app/admin/fees" class="nav-item {{ request()->is('app/admin/fees*') ? 'active' : '' }}">
  <span class="nav-icon">💸</span> Fee Reports
</a>

<div class="nav-section">Compliance</div>
<a href="/app/admin/kyc" class="nav-item {{ request()->is('app/admin/kyc*') ? 'active' : '' }}">
  <span class="nav-icon">📝</span> KYC Reviews
</a>
<a href="/app/admin/tds" class="nav-item {{ request()->is('app/admin/tds*') ? 'active' : '' }}">
  <span class="nav-icon">📊</span> TDS Records
</a>

<div class="nav-section">Users</div>
<a href="/app/admin/users" class="nav-item {{ request()->is('app/admin/users') && !request()->has('role') ? 'active' : '' }}">
  <span class="nav-icon">👥</span> All Users
</a>
<a href="/app/admin/users/create" class="nav-item {{ request()->is('app/admin/users/create*') ? 'active' : '' }}">
  <span class="nav-icon">➕</span> Create User
</a>
<a href="/app/admin/users?role=agent" class="nav-item {{ request()->get('role') === 'agent' ? 'active' : '' }}">
  <span class="nav-icon">🤝</span> Agents
</a>
<a href="/app/admin/users?role=employee" class="nav-item {{ request()->get('role') === 'employee' ? 'active' : '' }}">
  <span class="nav-icon">👔</span> Employees
</a>

<div class="nav-section">System</div>
<a href="/app/admin/learning" class="nav-item {{ request()->is("app/admin/learning*") ? "active" : "" }}">
  <span class="nav-icon">🧠</span> Pattern Learning
</a>
<a href="/app/admin/support" class="nav-item {{ request()->is('app/admin/support*') ? 'active' : '' }}">
  <span class="nav-icon">🎫</span> Support Tickets
</a>
<a href="/app/admin/pool-trades" class="nav-item {{ request()->is("app/admin/pool-trades*") ? "active" : "" }}">
  <span class="nav-icon">🌊</span> Pool Trades
</a>
<a href="/app/admin/security" class="nav-item {{ request()->is("app/admin/security*") ? "active" : "" }}">
  <span class="nav-icon">🛡</span> Security
</a>
<a href="/app/admin/backups" class="nav-item {{ request()->is("app/admin/backups*") ? "active" : "" }}">
  <span class="nav-icon">💾</span> Backups
</a>
<a href="/app/admin/error-logs" class="nav-item {{ request()->is("app/admin/error-logs*") ? "active" : "" }}">
  <span class="nav-icon">🐛</span> Error Logs
</a>
<a href="/app/admin/signal-journal" class="nav-item {{ request()->is("app/admin/signal-journal*") ? "active" : "" }}">
  <span class="nav-icon">📓</span> Signal Journal
</a>
<a href="/app/admin/leaderboard" class="nav-item {{ request()->is("app/admin/leaderboard*") ? "active" : "" }}">
  <span class="nav-icon">🏆</span> Leaderboard
</a>
<a href="/app/admin/analytics" class="nav-item {{ request()->is("app/admin/analytics*") ? "active" : "" }}">
  <span class="nav-icon">📈</span> Advanced Analytics
</a>
<a href="/app/admin/monitor" class="nav-item {{ request()->is("app/admin/monitor*") ? "active" : "" }}">
  <span class="nav-icon">📡</span> System Monitor
</a>
<a href="/app/admin/audit" class="nav-item {{ request()->is('app/admin/audit*') ? 'active' : '' }}">
  <span class="nav-icon">📜</span> Audit Logs
</a>
<a href="/app/admin/settings" class="nav-item {{ request()->is('app/admin/settings*') ? 'active' : '' }}">
  <span class="nav-icon">⚙️</span> Settings
</a>
