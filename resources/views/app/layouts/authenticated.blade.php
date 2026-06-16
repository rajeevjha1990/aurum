<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Aurum Trade')</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600;9..144,700&family=Geist:wght@300;400;500;600&family=Geist+Mono:wght@400;500&family=Cormorant+Garamond:wght@400;500;600&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@tabler/[email protected]/iconfont/tabler-icons.min.css" rel="stylesheet">
<style>
:root {
  --bg: #0a0a0c;
  --bg-soft: #111114;
  --bg-card: #161618;
  --bg-hover: rgba(255,255,255,0.03);
  --gold: #D4A95B;
  --gold-bright: #E8BD6F;
  --gold-soft: rgba(212,169,91,0.1);
  --gold-border: rgba(212,169,91,0.3);
  --text: #f5f5f4;
  --text-secondary: #888;
  --text-muted: #555;
  --border: rgba(255,255,255,0.06);
  --success: #10b981;
  --error: #ef4444;
  --warning: #f59e0b;
  --sidebar-width: 240px;
}

/* USER ROLE · Professional Trading UI · Reference design */
body.role-user {
  --bg: #0E0D0B;
  --bg-soft: #16140F;
  --bg-card: #1F1C15;
  --bg-elev-3: #2A251B;
  
  --border-soft: rgba(196, 174, 124, 0.06);
  --border: rgba(196, 174, 124, 0.14);
  --border-strong: rgba(196, 174, 124, 0.28);
  
  --text: #F2EEE4;
  --text-secondary: #B5AD9D;
  --text-muted: #6E695D;
  --text-faint: #4A4640;
  
  --gold: #C4AE7C;
  --gold-bright: #D9BE7E;
  --gold-dark: #8E7E55;
  --gold-soft: rgba(196, 174, 124, 0.12);
  --gold-border: rgba(196, 174, 124, 0.28);
  
  --success: #2D9D6B;
  --success-bright: #3FB87F;
  --success-soft: rgba(45, 157, 107, 0.12);
  
  --error: #D04545;
  --error-bright: #E45757;
  --error-soft: rgba(208, 69, 69, 0.12);
  
  --warning: #C28935;
  --warning-soft: rgba(194, 137, 53, 0.12);
  
  font-family: "Geist", system-ui, sans-serif;
  font-feature-settings: "ss01", "ss02", "cv11";
  -webkit-font-smoothing: antialiased;
}

body.role-user::before {
  content: "";
  position: fixed;
  inset: 0;
  background-image: url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%27200%27 height=%27200%27%3E%3Cfilter id=%27n%27%3E%3CfeTurbulence baseFrequency=%270.9%27 numOctaves=%273%27/%3E%3CfeColorMatrix values=%270 0 0 0 0.77 0 0 0 0 0.68 0 0 0 0 0.49 0 0 0 0.04 0%27/%3E%3C/filter%3E%3Crect width=%27100%25%27 height=%27100%25%27 filter=%27url(%23n)%27/%3E%3C/svg%3E");
  pointer-events: none;
  z-index: 1;
  mix-blend-mode: overlay;
  opacity: 0.5;
}

body.role-user .font-display { font-family: "Fraunces", Georgia, serif; }
body.role-user .font-mono { font-family: "Geist Mono", monospace; }
body.role-user .num { font-family: "Geist Mono", monospace; font-variant-numeric: tabular-nums; }

body.role-user .num-xs { font-size: 11px; }
body.role-user .num-sm { font-size: 13px; }
body.role-user .num-md { font-size: 18px; font-weight: 500; }
body.role-user .num-lg { font-size: 28px; font-weight: 500; letter-spacing: -0.02em; }
body.role-user .num-xl { font-size: 44px; font-weight: 500; letter-spacing: -0.025em; }

body.role-user .t-buy { color: var(--success-bright); }
body.role-user .t-sell { color: var(--error-bright); }
body.role-user .t-gold { color: var(--gold-bright); }
body.role-user .t-warn { color: var(--warning); }
body.role-user .t-sec { color: var(--text-secondary); }
body.role-user .t-muted { color: var(--text-muted); }
body.role-user .t-faint { color: var(--text-faint); }

body.role-user .pill {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 3px 9px;
  border-radius: 999px;
  font-size: 10px;
  font-weight: 500;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}
body.role-user .pill-buy { background: var(--success-soft); color: var(--success-bright); }
body.role-user .pill-sell { background: var(--error-soft); color: var(--error-bright); }
body.role-user .pill-gold { background: var(--gold-soft); color: var(--gold-bright); border: 1px solid var(--gold-border); }
body.role-user .pill-warn { background: var(--warning-soft); color: var(--warning); }

body.role-user .live-dot {
  display: inline-block;
  width: 6px;
  height: 6px;
  background: var(--success);
  border-radius: 50%;
  animation: pulse 2s infinite;
}
@keyframes pulse { 0%,100% {opacity:1} 50% {opacity:.3} }

body.role-user .price-card {
  background: linear-gradient(135deg, var(--bg-card) 0%, var(--bg-soft) 100%);
  border: 1px solid var(--gold-border);
  border-radius: 12px;
  padding: 18px 22px;
}
body.role-user .price-symbol {
  font-family: "Fraunces", Georgia, serif;
  font-size: 22px;
  font-weight: 500;
  letter-spacing: -0.02em;
  color: var(--gold-bright);
}
body.role-user .nav-section-label {
  font-size: 10px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.18em;
  color: var(--text-faint);
  padding: 16px 16px 6px;
  margin-top: 4px;
}
body.role-user .nav-section-label:first-child { margin-top: 0; padding-top: 8px; }

body.role-user .sidebar .nav-item {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 9px 14px;
  margin: 0 8px 2px;
  border-radius: 6px;
  font-size: 13px;
  color: var(--text-secondary);
  text-decoration: none;
  transition: all 150ms ease;
  font-weight: 400;
}
body.role-user .sidebar .nav-item i {
  font-size: 17px;
  color: var(--text-muted);
  transition: color 150ms ease;
}
body.role-user .sidebar .nav-item:hover {
  background: var(--bg-card);
  color: var(--text);
}
body.role-user .sidebar .nav-item:hover i { color: var(--gold); }
body.role-user .sidebar .nav-item.active {
  background: var(--gold-soft);
  color: var(--gold-bright);
  font-weight: 500;
}
body.role-user .sidebar .nav-item.active i { color: var(--gold-bright); }
body.role-user .sidebar .nav-icon { display: none !important; }

body.role-user .sidebar {
  background: var(--bg-soft);
  border-right: 1px solid var(--border-soft);
}
body.role-user .sidebar-header { padding: 22px 22px 18px; border-bottom: 1px solid var(--border-soft); }
body.role-user .brand-name, body.role-user .sidebar-header h1 {
  font-family: "Fraunces", Georgia, serif;
  font-weight: 600;
  font-size: 30px;
  color: var(--gold-bright);
  letter-spacing: -0.025em;
  line-height: 1;
}

/* USER ROLE · Pro Header */
body.role-user .top-header {
  padding: 22px 32px;
  background: var(--bg);
  border-bottom: 1px solid var(--border-soft);
}
body.role-user .page-title {
  font-family: "Fraunces", Georgia, serif;
  font-size: 28px;
  font-weight: 400;
  font-variation-settings: "opsz" 100;
  letter-spacing: -0.025em;
  color: var(--text);
  line-height: 1.1;
}
body.role-user .top-header .notification-btn {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: var(--bg-card);
  border: 1px solid var(--border-soft);
  color: var(--text-secondary);
  transition: all 150ms ease;
}
body.role-user .top-header .notification-btn:hover {
  background: var(--bg-soft);
  color: var(--gold-bright);
  border-color: var(--gold-border);
}

/* USER ROLE · Main content area */
body.role-user .main-content {
  background: var(--bg);
}

/* USER ROLE · Cards */
body.role-user .card {
  background: var(--bg-card);
  border: 1px solid var(--border-soft);
  border-radius: 10px;
  padding: 16px 18px;
}
body.role-user .card h2 {
  font-family: "Fraunces", Georgia, serif;
  font-weight: 500;
  font-size: 18px;
  letter-spacing: -0.015em;
  color: var(--text);
}
body.role-user .card h3 {
  font-family: "Fraunces", Georgia, serif;
  font-weight: 500;
  font-size: 16px;
  letter-spacing: -0.01em;
  color: var(--text);
}

/* USER ROLE · Card header pattern */
body.role-user .card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 14px 18px;
  margin: -16px -18px 14px;
  border-bottom: 1px solid var(--border-soft);
}
body.role-user .card-title {
  font-family: "Fraunces", Georgia, serif;
  font-weight: 500;
  font-size: 15px;
  letter-spacing: -0.01em;
  color: var(--text);
}

/* USER ROLE · Stat cards */
body.role-user .stat-card {
  background: var(--bg-card);
  border: 1px solid var(--border-soft);
  border-radius: 10px;
  padding: 14px 16px;
}
body.role-user .stat-card .stat-label {
  font-size: 10px;
  text-transform: uppercase;
  letter-spacing: 0.16em;
  color: var(--text-muted);
  font-weight: 500;
}
body.role-user .stat-card .stat-value {
  font-family: "Geist Mono", monospace;
  font-variant-numeric: tabular-nums;
  font-size: 22px;
  font-weight: 500;
  margin-top: 6px;
}
body.role-user .stat-card .stat-extra {
  font-size: 11px;
  color: var(--text-muted);
  margin-top: 4px;
  font-family: "Geist Mono", monospace;
}

/* USER ROLE · Form */
body.role-user .form-input, body.role-user .setting-input, body.role-user input[type="text"], body.role-user input[type="number"], body.role-user input[type="email"], body.role-user input[type="password"], body.role-user select, body.role-user textarea {
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 6px;
  padding: 10px 12px;
  color: var(--text);
  font-family: "Geist", system-ui, sans-serif;
  font-size: 13px;
  transition: border-color 150ms;
  width: 100%;
}
body.role-user .form-input:focus, body.role-user input:focus, body.role-user select:focus, body.role-user textarea:focus {
  outline: none;
  border-color: var(--gold);
}
body.role-user .form-label {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.14em;
  color: var(--text-muted);
  font-weight: 500;
  margin-bottom: 6px;
  display: block;
}
body.role-user .form-button {
  background: var(--gold);
  color: var(--bg);
  border: none;
  padding: 12px 20px;
  border-radius: 6px;
  font-weight: 600;
  font-size: 13px;
  letter-spacing: 0.04em;
  cursor: pointer;
  transition: background 150ms;
  width: 100%;
  margin-top: 8px;
}
body.role-user .form-button:hover { background: var(--gold-bright); }

/* USER ROLE · Tables */
body.role-user table {
  width: 100%;
  border-collapse: collapse;
}
body.role-user table th {
  font-size: 10px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.14em;
  color: var(--text-muted);
  padding: 10px 8px;
  text-align: left;
  border-bottom: 1px solid var(--border-soft);
}
body.role-user table td {
  padding: 10px 8px;
  font-size: 13px;
  color: var(--text);
  border-bottom: 1px solid var(--border-soft);
}
body.role-user table tr:last-child td { border-bottom: none; }

/* USER ROLE · Buttons */
body.role-user .btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 8px 14px;
  background: var(--gold);
  color: var(--bg);
  border: none;
  border-radius: 6px;
  font-weight: 500;
  font-size: 13px;
  cursor: pointer;
  transition: all 150ms;
  font-family: inherit;
}
body.role-user .btn-outline {
  background: transparent;
  color: var(--gold-bright);
  border: 1px solid var(--gold-border);
}
body.role-user .btn-outline:hover {
  background: var(--gold-soft);
}

body.role-user .price-main {
  font-family: "Geist Mono", monospace;
  font-size: 36px;
  font-weight: 500;
  letter-spacing: -0.02em;
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
  background: var(--bg);
  color: var(--text);
  font-family: 'Manrope', sans-serif;
  min-height: 100vh;
  line-height: 1.5;
  overflow-x: hidden;
}
a { color: var(--gold); text-decoration: none; transition: color 0.2s; }
a:hover { color: var(--gold-bright); }

/* App Layout */
.app-wrapper { display: flex; min-height: 100vh; }

/* Sidebar */
.sidebar {
  width: var(--sidebar-width);
  background: var(--bg-soft);
  border-right: 1px solid var(--border);
  position: fixed;
  top: 0;
  left: 0;
  height: 100vh;
  overflow-y: auto;
  z-index: 100;
  transition: transform 0.3s;
}
.sidebar-header {
  padding: 24px 24px 32px;
  border-bottom: 1px solid var(--border);
}
.sidebar-logo {
  font-family: 'Cormorant Garamond', serif;
  font-size: 28px;
  color: var(--gold);
  letter-spacing: 0.05em;
  display: block;
}
.sidebar-tagline {
  font-size: 10px;
  color: var(--text-muted);
  letter-spacing: 0.2em;
  text-transform: uppercase;
  margin-top: 4px;
}
.sidebar-nav { padding: 16px 0; }
.nav-section {
  padding: 16px 24px 8px;
  font-size: 10px;
  color: var(--text-muted);
  letter-spacing: 0.2em;
  text-transform: uppercase;
}
.nav-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 24px;
  color: var(--text-secondary);
  font-size: 14px;
  transition: all 0.2s;
  border-left: 2px solid transparent;
}
.nav-item:hover {
  color: var(--text);
  background: var(--bg-hover);
  border-left-color: var(--gold-soft);
}
.nav-item.active {
  color: var(--gold);
  background: var(--gold-soft);
  border-left-color: var(--gold);
}
.nav-icon { font-size: 16px; width: 20px; text-align: center; }

/* Main Content */
.main-content {
  margin-left: var(--sidebar-width);
  flex: 1;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

/* Top Header */
.top-header {
  padding: 16px 32px;
  background: var(--bg-soft);
  border-bottom: 1px solid var(--border);
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: sticky;
  top: 0;
  z-index: 50;
}
.page-title {
  font-family: 'Cormorant Garamond', serif;
  font-size: 24px;
  font-weight: 500;
}
.header-actions { display: flex; align-items: center; gap: 16px; }
.notification-btn {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  background: var(--bg);
  border: 1px solid var(--border);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 14px;
  position: relative;
}
.notification-dot {
  position: absolute;
  top: 6px;
  right: 6px;
  width: 6px;
  height: 6px;
  background: var(--gold);
  border-radius: 50%;
}
.user-menu {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 6px 6px 6px 16px;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 50px;
  cursor: pointer;
  position: relative;
}
.user-name { font-size: 14px; }
.user-avatar {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: var(--gold-soft);
  border: 1px solid var(--gold-border);
  color: var(--gold);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 500;
  font-size: 13px;
  text-transform: uppercase;
}
.role-badge {
  padding: 3px 10px;
  background: var(--gold-soft);
  border: 1px solid var(--gold-border);
  border-radius: 50px;
  font-size: 10px;
  color: var(--gold);
  letter-spacing: 0.1em;
  text-transform: uppercase;
}
.user-menu-dropdown {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 220px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 8px;
  display: none;
  z-index: 100;
}
.user-menu.open .user-menu-dropdown { display: block; }
.dropdown-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 8px;
  font-size: 14px;
  color: var(--text);
  cursor: pointer;
}
.dropdown-item:hover { background: var(--bg-hover); }
.dropdown-divider { height: 1px; background: var(--border); margin: 6px 0; }
.logout-form { margin: 0; }
.logout-btn { background: none; border: none; color: var(--error); padding: 10px 12px; border-radius: 8px; font-size: 14px; font-family: inherit; cursor: pointer; width: 100%; text-align: left; display: flex; align-items: center; gap: 10px; }
.logout-btn:hover { background: rgba(239,68,68,0.1); }

/* Page Content */
.page-content { padding: 32px; flex: 1; }

/* Alerts */
.alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
.alert-success { background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.3); color: var(--success); }
.alert-error { background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: var(--error); }

/* Cards */
.card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 24px; }
.stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 32px; }
.stat-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 20px; }
.stat-label { font-size: 11px; color: var(--text-secondary); letter-spacing: 0.15em; text-transform: uppercase; margin-bottom: 10px; }
.stat-value { font-size: 28px; color: var(--gold); font-weight: 500; font-family: 'Cormorant Garamond', serif; }
.stat-extra { font-size: 12px; color: var(--text-secondary); margin-top: 4px; }

h1, h2, h3 { font-family: 'Cormorant Garamond', serif; font-weight: 400; }
h1 { font-size: 36px; margin-bottom: 24px; }
h2 { font-size: 24px; margin-bottom: 16px; }
h3 { font-size: 18px; margin-bottom: 12px; }

/* Mobile */
@media (max-width: 768px) {
  .sidebar { transform: translateX(-100%); }
  .sidebar.open { transform: translateX(0); }
  .main-content { margin-left: 0; }
  .mobile-menu-toggle { display: block !important; }
}
.mobile-menu-toggle {
  display: none;
  background: none;
  border: 1px solid var(--border);
  color: var(--text);
  width: 36px;
  height: 36px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 18px;
}
</style>
@yield('head')
</head>
<body class="role-{{ auth('aurum')->user()->role ?? 'user' }}">
@auth('aurum')
<div class="app-wrapper">

  {{-- SIDEBAR --}}
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <a href="/app/dashboard" class="sidebar-logo">AURUM</a>
      <div class="sidebar-tagline">Trade · Gold</div>
    </div>
    
    <nav class="sidebar-nav">
      @include('app.partials.sidebar-' . auth('aurum')->user()->role->value)
    </nav>
  </aside>

  {{-- MAIN CONTENT --}}
  <div class="main-content">
    
    {{-- TOP HEADER --}}
    <header class="top-header">
      <div style="display: flex; align-items: center; gap: 16px;">
        <button class="mobile-menu-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
        <h1 class="page-title">@yield('page-title', 'Dashboard')</h1>
      </div>
      
      <div class="header-actions">
        <a href="{{ route("app.user.notifications") }}" class="notification-btn" title="Notifications" id="notif-bell" style="position: relative; color: inherit; text-decoration: none; padding: 8px; border-radius: 50%; display: inline-block;">
          🔔
          <span id="notif-count" style="display: none; position: absolute; top: 0; right: 0; background: var(--error); color: white; border-radius: 50px; padding: 2px 6px; font-size: 10px; font-weight: 500; min-width: 18px; text-align: center;">0</span>
        </a>
        
        <div class="user-menu" onclick="this.classList.toggle('open')">
          <span class="user-name">{{ auth('aurum')->user()->name }}</span>
          <div class="user-avatar">{{ strtoupper(substr(auth('aurum')->user()->name, 0, 1)) }}</div>
          
          <div class="user-menu-dropdown">
            {{-- 21 May 2026: Non-admin roles use shared user profile route --}}
            @php
              $userRole = auth('aurum')->user()->role ?? 'user';
              $profileUrl = $userRole === 'admin' ? '/app/admin/dashboard' : '/app/user/profile';
              $settingsUrl = $userRole === 'admin' ? '/app/admin/settings' : '/app/user/profile';
            @endphp
            <a href="{{ $profileUrl }}" class="dropdown-item">
              <span>👤</span> Profile
            </a>
            <a href="{{ $settingsUrl }}" class="dropdown-item">
              <span>⚙️</span> Settings
            </a>
            <div class="dropdown-divider"></div>
            <form action="/app/logout" method="POST" class="logout-form">
              @csrf
              <button type="submit" class="logout-btn">
                <span>🚪</span> Sign out
              </button>
            </form>
          </div>
        </div>
      </div>
    </header>

    {{-- PAGE CONTENT --}}
    <div class="page-content">
      @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
      @endif
      @if ($errors->any())
        <div class="alert alert-error">
          @foreach ($errors->all() as $error)
            {{ $error }}@if (!$loop->last)<br>@endif
          @endforeach
        </div>
      @endif
      
      @yield('content')
    </div>
  </div>
</div>
@endauth

@yield('scripts')

<script>
// Close user menu on outside click
document.addEventListener('click', function(e) {
  const menu = document.querySelector('.user-menu');
  if (menu && !menu.contains(e.target)) {
    menu.classList.remove('open');
  }
});
</script>

<script>
// Notification polling · update unread count every 30 seconds
async function refreshNotifications() {
  try {
    const response = await fetch('{{ route("app.user.notifications.fetch") }}', {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    });
    const data = await response.json();
    const count = data.unread_count || 0;
    const badge = document.getElementById('notif-count');
    if (badge) {
      if (count > 0) {
        badge.textContent = count > 99 ? '99+' : count;
        badge.style.display = 'inline-block';
      } else {
        badge.style.display = 'none';
      }
    }
  } catch (err) {
    // Silent fail
  }
}

// Initial load + polling
refreshNotifications();
setInterval(refreshNotifications, 30000);
</script>
</body>
</html>
