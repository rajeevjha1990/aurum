<div class="nav-section-label">OVERVIEW</div>
<a href="/app/user/dashboard" class="nav-item {{ request()->is('app/user/dashboard') ? 'active' : '' }}">
  <i class="ti ti-layout-dashboard"></i> <span>Dashboard</span>
</a>

<div class="nav-section-label">TRADING</div>
<a href="/app/user/trade/dashboard" class="nav-item {{ request()->is('app/user/trade/dashboard') ? 'active' : '' }}">
  <i class="ti ti-chart-candle"></i> <span>Trade</span>
</a>
<a href="/app/user/chart" class="nav-item {{ request()->is("app/user/chart*") ? "active" : "" }}">
  <i class="ti ti-chart-line"></i> <span>Chart</span>
</a>
<a href="/app/user/signals" class="nav-item {{ request()->is('app/user/signals*') ? 'active' : '' }}">
  <i class="ti ti-broadcast"></i> <span>Signals</span>
</a>
<a href="/app/user/auto-trade" class="nav-item {{ request()->is('app/user/auto-trade*') ? 'active' : '' }}">
  <i class="ti ti-robot"></i> <span>Auto-Trade</span>
</a>
<a href="/app/user/trade-history" class="nav-item {{ request()->is('app/user/trade-history*') ? 'active' : '' }}">
  <i class="ti ti-history"></i> <span>Trade History</span>
</a>
<a href="/app/user/journal" class="nav-item {{ request()->is('app/user/journal*') ? 'active' : '' }}">
  <i class="ti ti-notebook"></i> <span>Journal</span>
</a>

<div class="nav-section-label">WALLET</div>
<a href="/app/user/balance" class="nav-item {{ request()->is('app/user/balance*') ? 'active' : '' }}">
  <i class="ti ti-wallet"></i> <span>Balance</span>
</a>

<div class="nav-section-label">EXCHANGE · P2P</div>
<a href="/app/user/p2p/marketplace" class="nav-item {{ request()->is('app/user/p2p/marketplace*') ? 'active' : '' }}">
  <i class="ti ti-shopping-cart"></i> <span>Marketplace</span>
</a>
<a href="/app/user/p2p/create-offer" class="nav-item {{ request()->is('app/user/p2p/create-offer*') ? 'active' : '' }}">
  <i class="ti ti-plus"></i> <span>Create Offer</span>
</a>
<a href="/app/user/p2p/my-offers" class="nav-item {{ request()->is('app/user/p2p/my-offers*') ? 'active' : '' }}">
  <i class="ti ti-clipboard-list"></i> <span>My Offers</span>
</a>
<a href="/app/user/p2p/my-trades" class="nav-item {{ request()->is('app/user/p2p/my-trades*') ? 'active' : '' }}">
  <i class="ti ti-transfer"></i> <span>P2P Trades</span>
</a>

<div class="nav-section-label">ACCOUNT</div>
<a href="/app/user/reports" class="nav-item {{ request()->is('app/user/reports*') ? 'active' : '' }}">
  <i class="ti ti-report-analytics"></i> <span>Reports</span>
</a>
<a href="/app/user/notifications" class="nav-item {{ request()->is('app/user/notifications*') ? 'active' : '' }}">
  <i class="ti ti-bell"></i> <span>Notifications</span>
</a>
<a href="/app/user/tickets" class="nav-item {{ request()->is('app/user/tickets*') ? 'active' : '' }}">
  <i class="ti ti-ticket"></i> <span>Support</span>
</a>
<a href="/app/user/profile" class="nav-item {{ request()->is('app/user/profile*') ? 'active' : '' }}">
  <i class="ti ti-user-circle"></i> <span>Profile</span>
</a>
