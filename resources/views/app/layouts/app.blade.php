<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Aurum Trade')</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --bg: #0a0a0c;
  --bg-soft: #111114;
  --bg-card: #161618;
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
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
  background: var(--bg);
  color: var(--text);
  font-family: 'Manrope', sans-serif;
  min-height: 100vh;
  line-height: 1.5;
}
a { color: var(--gold); text-decoration: none; transition: color 0.2s; }
a:hover { color: var(--gold-bright); }

/* Layout */
.app-container { min-height: 100vh; display: flex; flex-direction: column; }
.app-header { padding: 20px 32px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; background: var(--bg-soft); }
.app-logo { font-family: 'Cormorant Garamond', serif; font-size: 24px; color: var(--gold); letter-spacing: 0.05em; }
.app-main { flex: 1; padding: 40px 32px; max-width: 1280px; margin: 0 auto; width: 100%; }

/* Forms */
.form-container { max-width: 440px; margin: 80px auto; padding: 40px; background: var(--bg-soft); border: 1px solid var(--border); border-radius: 16px; }
.form-title { font-family: 'Cormorant Garamond', serif; font-size: 36px; font-weight: 500; text-align: center; margin-bottom: 8px; }
.form-subtitle { text-align: center; color: var(--text-secondary); margin-bottom: 32px; font-size: 14px; }
.form-group { margin-bottom: 20px; }
.form-label { display: block; font-size: 12px; color: var(--text-secondary); margin-bottom: 8px; letter-spacing: 0.1em; text-transform: uppercase; }
.form-input { width: 100%; padding: 14px 16px; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--text); font-family: inherit; font-size: 15px; transition: border-color 0.2s; }
.form-input:focus { outline: none; border-color: var(--gold); }
.form-input.error { border-color: var(--error); }
.form-error { color: var(--error); font-size: 12px; margin-top: 4px; }
.form-button { width: 100%; padding: 14px; background: var(--gold); color: var(--bg); border: none; border-radius: 8px; font-family: inherit; font-size: 15px; font-weight: 500; cursor: pointer; transition: background 0.2s; letter-spacing: 0.02em; }
.form-button:hover { background: var(--gold-bright); }
.form-footer { text-align: center; margin-top: 24px; font-size: 14px; color: var(--text-secondary); }
.form-divider { text-align: center; margin: 24px 0; color: var(--text-muted); font-size: 12px; letter-spacing: 0.2em; }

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

/* Badges */
.badge { display: inline-block; padding: 4px 12px; border-radius: 50px; font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase; font-weight: 500; }
.badge-gold { background: var(--gold-soft); border: 1px solid var(--gold-border); color: var(--gold); }
.badge-role { background: var(--gold-soft); color: var(--gold); }

/* User menu */
.user-info { display: flex; align-items: center; gap: 12px; font-size: 14px; color: var(--text-secondary); }
.user-name { color: var(--text); }
.logout-form { display: inline; }
.logout-btn { background: none; border: 1px solid var(--border); color: var(--text-secondary); padding: 8px 16px; border-radius: 6px; cursor: pointer; font-family: inherit; font-size: 13px; transition: all 0.2s; }
.logout-btn:hover { border-color: var(--gold); color: var(--gold); }

h1, h2, h3 { font-family: 'Cormorant Garamond', serif; font-weight: 400; }
h1 { font-size: 42px; margin-bottom: 24px; }
h2 { font-size: 28px; margin-bottom: 16px; }
h3 { font-size: 20px; margin-bottom: 12px; }
</style>
@yield('head')
</head>
<body>
<div class="app-container">
  @auth('aurum')
  <header class="app-header">
    <a href="/app/dashboard" class="app-logo">AURUM</a>
    <div class="user-info">
      <span class="badge badge-role">{{ auth('aurum')->user()->role->label() }}</span>
      <span class="user-name">{{ auth('aurum')->user()->name }}</span>
      <form action="/app/logout" method="POST" class="logout-form">
        @csrf
        <button type="submit" class="logout-btn">Sign out</button>
      </form>
    </div>
  </header>
  @endauth
  
  <main class="app-main">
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
  </main>
</div>
@yield('scripts')
</body>
</html>
