<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Dashboard · Aurum Trade</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=JetBrains+Mono:wght@400;500;600&family=Manrope:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--gold:#D4A95B;--gold-bright:#E8BC68;--gold-dim:rgba(212,169,91,0.12);--gold-line:rgba(212,169,91,0.25);--bg:#0a0a0c;--bg-elev0:#101012;--bg-elev1:#16161a;--bg-card:#131316;--border-soft:rgba(255,255,255,0.05);--border-mid:rgba(255,255,255,0.10);--text-primary:#F5F5F7;--text-secondary:#B8B8C0;--text-muted:#707078;--buy:#5DCAA5;--warn:#FFA947;}
*{margin:0;padding:0;box-sizing:border-box;}
html{font-size:15px;}
body{font-family:'Manrope',system-ui,sans-serif;background:var(--bg);color:var(--text-primary);line-height:1.55;-webkit-font-smoothing:antialiased;min-height:100vh;}
body::before{content:'';position:fixed;inset:0;background:radial-gradient(circle at 20% 10%,rgba(212,169,91,0.06) 0%,transparent 40%);pointer-events:none;z-index:0;}
.display{font-family:'Cormorant Garamond',serif;font-weight:500;letter-spacing:-0.015em;line-height:1.15;}

.topbar{background:rgba(10,10,12,0.92);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border-bottom:1px solid var(--border-soft);padding:16px 0;position:sticky;top:0;z-index:100;}
.topbar-inner{max-width:1280px;margin:0 auto;padding:0 32px;display:flex;justify-content:space-between;align-items:center;}
.logo{display:flex;align-items:baseline;gap:8px;text-decoration:none;}
.logo-symbol{font-family:'Cormorant Garamond',serif;font-size:28px;font-weight:600;color:var(--gold);line-height:1;letter-spacing:0.02em;}
.logo-text{font-size:18px;font-weight:800;color:var(--text-primary);letter-spacing:0.12em;}
.user-menu{display:flex;align-items:center;gap:20px;}
.user-name{font-size:13px;color:var(--text-secondary);}
.user-name strong{color:var(--text-primary);font-weight:600;}
.logout-btn{padding:8px 16px;background:transparent;border:1px solid var(--border-mid);color:var(--text-secondary);border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;font-family:inherit;transition:all 0.2s;}
.logout-btn:hover{border-color:var(--gold);color:var(--gold);}

.main{max-width:1280px;margin:0 auto;padding:60px 32px;position:relative;z-index:1;}
.welcome{margin-bottom:48px;}
.welcome-label{font-size:11px;text-transform:uppercase;letter-spacing:0.18em;color:var(--gold);font-weight:600;margin-bottom:16px;display:flex;align-items:center;gap:12px;}
.welcome-label::before{content:'';width:28px;height:1px;background:var(--gold);}
.welcome-title{font-family:'Cormorant Garamond',serif;font-size:56px;font-weight:500;line-height:1.05;margin-bottom:16px;letter-spacing:-0.02em;}
.welcome-title em{color:var(--gold);font-style:italic;}
.welcome-text{font-size:17px;color:var(--text-secondary);max-width:640px;line-height:1.65;}

.status-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin-bottom:48px;}
.status-card{background:var(--bg-card);border:1px solid var(--border-soft);border-radius:12px;padding:24px;}
.status-card-label{font-size:11px;text-transform:uppercase;letter-spacing:0.1em;color:var(--text-muted);font-weight:600;margin-bottom:12px;}
.status-card-value{font-family:'JetBrains Mono',monospace;font-size:24px;font-weight:600;color:var(--text-primary);margin-bottom:4px;}
.status-card-value.gold{color:var(--gold);}
.status-card-value.green{color:var(--buy);}
.status-card-value.warn{color:var(--warn);}
.status-card-meta{font-size:12px;color:var(--text-muted);}

.coming-soon{background:linear-gradient(135deg,var(--gold-dim) 0%,var(--bg-card) 70%);border:1px solid var(--gold-line);border-radius:16px;padding:48px 40px;text-align:center;margin-top:32px;}
.coming-soon-icon{font-family:'JetBrains Mono',monospace;font-size:13px;color:var(--gold);letter-spacing:0.18em;margin-bottom:20px;display:inline-block;padding:6px 14px;background:var(--bg);border:1px solid var(--gold-line);border-radius:50px;}
.coming-soon-title{font-family:'Cormorant Garamond',serif;font-size:40px;font-weight:500;line-height:1.1;margin-bottom:16px;letter-spacing:-0.02em;}
.coming-soon-title em{color:var(--gold);font-style:italic;}
.coming-soon-text{font-size:15px;color:var(--text-secondary);max-width:480px;margin:0 auto 24px;line-height:1.7;}
.coming-soon-list{display:grid;grid-template-columns:repeat(2,1fr);gap:12px 32px;max-width:520px;margin:24px auto 0;text-align:left;}
.coming-soon-item{display:flex;align-items:flex-start;gap:10px;font-size:13px;color:var(--text-secondary);}
.coming-soon-item::before{content:'◆';color:var(--gold);font-size:8px;margin-top:6px;flex-shrink:0;}

.footer{max-width:1280px;margin:0 auto;padding:32px;border-top:1px solid var(--border-soft);display:flex;justify-content:space-between;align-items:center;font-size:12px;color:var(--text-muted);flex-wrap:wrap;gap:16px;margin-top:60px;}
.footer a{color:var(--text-secondary);text-decoration:none;}
.footer a:hover{color:var(--gold);}

@media (max-width:768px){
    html{font-size:14px;}
    .welcome-title{font-size:40px;}
    .coming-soon-title{font-size:30px;}
    .coming-soon-list{grid-template-columns:1fr;}
    .main{padding:40px 24px;}
    .topbar-inner{padding:0 24px;}
}
</style>
</head>
<body>

<header class="topbar">
    <div class="topbar-inner">
        <a href="/" class="logo">
            <span class="logo-symbol">Au</span>
            <span class="logo-text">AURUM</span>
        </a>
        <div class="user-menu">
            <div class="user-name">
                Welcome, <strong>{{ auth()->user()->name ?? 'User' }}</strong>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="logout-btn">Sign out</button>
            </form>
        </div>
    </div>
</header>

<main class="main">
    
    <div class="welcome">
        <div class="welcome-label">Dashboard</div>
        <h1 class="welcome-title">Welcome to <em>Aurum</em>.</h1>
        <p class="welcome-text">
            Your account is created and verified. The trading platform is being prepared. We'll notify you when pool access opens.
        </p>
    </div>

    <div class="status-grid">
        <div class="status-card">
            <div class="status-card-label">Account status</div>
            <div class="status-card-value green">Active</div>
            <div class="status-card-meta">Created {{ auth()->user()->created_at?->format('M j, Y') ?? 'today' }}</div>
        </div>
        <div class="status-card">
            <div class="status-card-label">KYC status</div>
            <div class="status-card-value warn">Pending</div>
            <div class="status-card-meta">Available when pool opens</div>
        </div>
        <div class="status-card">
            <div class="status-card-label">Pool position</div>
            <div class="status-card-value">—</div>
            <div class="status-card-meta">No active position yet</div>
        </div>
        <div class="status-card">
            <div class="status-card-label">USC balance</div>
            <div class="status-card-value">0</div>
            <div class="status-card-meta">Deposits not yet open</div>
        </div>
    </div>

    <div class="coming-soon">
        <span class="coming-soon-icon">COMING SOON</span>
        <h2 class="coming-soon-title">Trading begins <em>shortly</em>.</h2>
        <p class="coming-soon-text">
            We're finalizing the algorithmic trading engine, broker integration, and safety systems. Your invitation to deposit funds will arrive via email when the master pool opens to verified users.
        </p>
        <ul class="coming-soon-list">
            <li class="coming-soon-item">Pool deposits via UPI</li>
            <li class="coming-soon-item">Algorithmic XAUUSD signals</li>
            <li class="coming-soon-item">Real-time trade dashboard</li>
            <li class="coming-soon-item">8-layer safety enforcement</li>
            <li class="coming-soon-item">Mobile PWA access</li>
            <li class="coming-soon-item">Tax-ready reports</li>
            <li class="coming-soon-item">P2P USDT exchange</li>
            <li class="coming-soon-item">24/7 grievance support</li>
        </ul>
    </div>

</main>

<footer class="footer">
    <div>© {{ date('Y') }} Aurum Trade · {{ auth()->user()->email ?? '' }}</div>
    <div>
        <a href="/">Home</a> · 
        <a href="/privacy">Privacy</a> · 
        <a href="/terms">Terms</a> · 
        <a href="/disclaimer">Disclaimer</a>
    </div>
</footer>

</body>
</html>
