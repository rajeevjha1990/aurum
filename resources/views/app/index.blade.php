<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Aurum Trade · Phase 1 Foundation Ready</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Manrope:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root { --bg: #0a0a0c; --bg-soft: #111114; --gold: #D4A95B; --gold-soft: rgba(212,169,91,0.1); --text: #f5f5f4; --text-secondary: #888; --border: rgba(255,255,255,0.06); }
* { margin: 0; padding: 0; box-sizing: border-box; }
body { background: var(--bg); color: var(--text); font-family: 'Manrope', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px; }
.container { max-width: 720px; width: 100%; text-align: center; }
.logo { font-family: 'Cormorant Garamond', serif; font-size: 36px; color: var(--gold); letter-spacing: 0.05em; margin-bottom: 8px; }
.tagline { color: var(--text-secondary); font-size: 13px; letter-spacing: 0.2em; text-transform: uppercase; margin-bottom: 60px; }
h1 { font-family: 'Cormorant Garamond', serif; font-size: 56px; font-weight: 400; margin-bottom: 24px; }
.subtitle { color: var(--text-secondary); font-size: 17px; line-height: 1.7; margin-bottom: 48px; max-width: 560px; margin-left: auto; margin-right: auto; }
.badge { display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; background: var(--gold-soft); border: 1px solid rgba(212,169,91,0.3); border-radius: 50px; font-size: 12px; letter-spacing: 0.15em; text-transform: uppercase; color: var(--gold); margin-bottom: 32px; }
.badge-dot { width: 6px; height: 6px; background: var(--gold); border-radius: 50%; animation: pulse 2s infinite; }
@keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.4; } }
.status-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin: 48px 0; }
.status-card { background: var(--bg-soft); border: 1px solid var(--border); border-radius: 12px; padding: 24px 20px; text-align: left; }
.status-card-label { font-size: 11px; color: var(--text-secondary); letter-spacing: 0.15em; text-transform: uppercase; margin-bottom: 10px; }
.status-card-value { font-size: 18px; color: var(--gold); font-weight: 500; }
.status-card-extra { font-size: 12px; color: var(--text-secondary); margin-top: 4px; }
.footer { margin-top: 48px; font-size: 12px; color: var(--text-secondary); }
.footer a { color: var(--gold); text-decoration: none; }
</style>
</head>
<body>
<div class="container">
  <div class="logo">AURUM</div>
  <div class="tagline">Algorithmic Trade · XAUUSD</div>
  <div class="badge"><span class="badge-dot"></span>Phase 1 Foundation</div>
  <h1>Foundation Ready</h1>
  <p class="subtitle">Aurum Trade application foundation deployed. USC currency system, domain models, configuration, and audit infrastructure active. Ready for Phase 2 (Authentication) deployment.</p>
  <div class="status-grid">
    <div class="status-card"><div class="status-card-label">Framework</div><div class="status-card-value">Laravel 12</div><div class="status-card-extra">v{{ app()->version() }}</div></div>
    <div class="status-card"><div class="status-card-label">PHP</div><div class="status-card-value">{{ PHP_VERSION }}</div></div>
    <div class="status-card"><div class="status-card-label">Database</div><div class="status-card-value">Connected</div><div class="status-card-extra">MariaDB</div></div>
    <div class="status-card"><div class="status-card-label">Environment</div><div class="status-card-value">{{ ucfirst(app()->environment()) }}</div></div>
  </div>
  <div class="footer">Marketing site: <a href="https://aurumtrade.io">aurumtrade.io</a></div>
</div>
</body>
</html>
