<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Sign in · Aurum Trade</title>
<meta name="description" content="Sign in to your Aurum Trade account.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=JetBrains+Mono:wght@400;500;600&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#D4A95B;--gold-bright:#E8BC68;--gold-dim:rgba(212,169,91,0.12);--gold-line:rgba(212,169,91,0.25);--bg:#0a0a0c;--bg-elev0:#101012;--bg-elev1:#16161a;--bg-card:#131316;--border-soft:rgba(255,255,255,0.05);--border-mid:rgba(255,255,255,0.10);--border-strong:rgba(255,255,255,0.18);--text-primary:#F5F5F7;--text-secondary:#B8B8C0;--text-muted:#707078;--text-faint:#4A4A52;--buy:#5DCAA5;--sell:#E27474;--warn:#FFA947;}
*{margin:0;padding:0;box-sizing:border-box;}
html{font-size:15px;}
body{font-family:'Manrope',system-ui,sans-serif;background:var(--bg);color:var(--text-primary);line-height:1.55;-webkit-font-smoothing:antialiased;min-height:100vh;overflow-x:hidden;}
body::before{content:'';position:fixed;inset:0;background:radial-gradient(circle at 20% 10%,rgba(212,169,91,0.08) 0%,transparent 35%),radial-gradient(circle at 80% 90%,rgba(212,169,91,0.04) 0%,transparent 40%);pointer-events:none;z-index:0;}
body::after{content:'';position:fixed;inset:0;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='200'%3E%3Cfilter id='n'%3E%3CfeTurbulence baseFrequency='0.9' /%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");pointer-events:none;z-index:1;opacity:0.5;}
.display{font-family:'Cormorant Garamond',serif;font-weight:500;letter-spacing:-0.01em;line-height:1.1;}
.topbar{position:fixed;top:0;left:0;right:0;padding:24px 40px;display:flex;justify-content:space-between;align-items:center;z-index:100;}
.logo{display:flex;align-items:baseline;gap:8px;text-decoration:none;}
.logo-symbol{font-family:'Cormorant Garamond',serif;font-size:28px;font-weight:600;color:var(--gold);line-height:1;letter-spacing:0.02em;}
.logo-text{font-size:18px;font-weight:800;color:var(--text-primary);letter-spacing:0.12em;}
.topbar-back{font-size:13px;color:var(--text-secondary);text-decoration:none;display:flex;align-items:center;gap:6px;transition:color 0.2s;}
.topbar-back:hover{color:var(--gold);}
.split{min-height:100vh;display:grid;grid-template-columns:1fr 1fr;position:relative;z-index:2;}
.aside{position:relative;padding:100px 64px 80px;display:flex;flex-direction:column;justify-content:space-between;background:linear-gradient(180deg,var(--bg-elev0) 0%,var(--bg) 60%,var(--bg-elev0) 100%);border-right:1px solid var(--border-soft);}
.aside::before{content:'';position:absolute;top:0;right:0;width:1px;height:100%;background:linear-gradient(180deg,transparent,var(--gold) 30%,var(--gold) 70%,transparent);opacity:0.3;}
.aside-quote{margin-top:60px;}
.quote-label{font-size:11px;text-transform:uppercase;letter-spacing:0.18em;color:var(--gold);margin-bottom:32px;display:flex;align-items:center;gap:12px;}
.quote-label::before{content:'';width:28px;height:1px;background:var(--gold);}
.quote-text{font-family:'Cormorant Garamond',serif;font-size:56px;font-style:italic;font-weight:400;line-height:1.1;letter-spacing:-0.02em;margin-bottom:32px;color:var(--text-primary);}
.quote-text em{color:var(--gold);font-style:italic;}
.quote-attribution{font-size:13px;color:var(--text-muted);letter-spacing:0.05em;}
.quote-attribution strong{color:var(--text-secondary);font-weight:600;display:block;margin-bottom:2px;}
.status-card{background:var(--bg-card);border:1px solid var(--border-soft);border-radius:12px;padding:24px;margin-top:48px;}
.status-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border-soft);font-size:13px;}
.status-row:last-child{border-bottom:none;}
.status-label{color:var(--text-muted);}
.status-value{font-family:'JetBrains Mono',monospace;color:var(--text-primary);font-weight:600;}
.status-dot{display:inline-block;width:7px;height:7px;border-radius:50%;background:var(--buy);margin-right:8px;animation:pulse 2s infinite;box-shadow:0 0 6px var(--buy);}
@keyframes pulse{0%,100%{opacity:1;}50%{opacity:0.5;}}
.aside-footer{font-size:12px;color:var(--text-faint);display:flex;justify-content:space-between;}
.aside-footer a{color:var(--text-muted);text-decoration:none;}
.aside-footer a:hover{color:var(--gold);}
.form-side{padding:100px 64px 80px;display:flex;flex-direction:column;justify-content:center;position:relative;}
.form-container{max-width:420px;width:100%;margin:0 auto;}
.form-heading{margin-bottom:48px;}
.form-title{font-family:'Cormorant Garamond',serif;font-size:48px;font-weight:500;line-height:1.05;margin-bottom:14px;letter-spacing:-0.02em;}
.form-title em{font-style:italic;color:var(--gold);}
.form-subtitle{font-size:15px;color:var(--text-secondary);line-height:1.6;}
form{display:flex;flex-direction:column;gap:22px;}
.field{display:flex;flex-direction:column;gap:8px;}
.field-label{font-size:11px;text-transform:uppercase;letter-spacing:0.12em;color:var(--text-muted);font-weight:600;display:flex;justify-content:space-between;align-items:center;}
.field-label a{color:var(--gold);text-decoration:none;text-transform:none;letter-spacing:0;font-size:12px;font-weight:500;}
.field-label a:hover{color:var(--gold-bright);text-decoration:underline;}
.input{width:100%;padding:16px 18px;background:var(--bg-card);border:1px solid var(--border-mid);border-radius:10px;color:var(--text-primary);font-size:15px;font-family:inherit;transition:all 0.2s;outline:none;}
.input::placeholder{color:var(--text-faint);}
.input:hover{border-color:var(--border-strong);}
.input:focus{border-color:var(--gold);background:var(--bg-elev1);box-shadow:0 0 0 4px var(--gold-dim);}
.field-error{font-size:12px;color:var(--sell);display:flex;align-items:center;gap:6px;margin-top:4px;}
.field-error::before{content:'◆';font-size:8px;}
.form-row{display:flex;justify-content:space-between;align-items:center;margin:-4px 0 8px;}
.checkbox{display:flex;align-items:center;gap:10px;cursor:pointer;user-select:none;font-size:13px;color:var(--text-secondary);}
.checkbox input{appearance:none;width:18px;height:18px;border:1px solid var(--border-strong);border-radius:4px;background:var(--bg-card);cursor:pointer;position:relative;transition:all 0.2s;}
.checkbox input:hover{border-color:var(--gold);}
.checkbox input:checked{background:var(--gold);border-color:var(--gold);}
.checkbox input:checked::after{content:'✓';position:absolute;color:var(--bg);font-size:12px;font-weight:700;top:50%;left:50%;transform:translate(-50%,-50%);}
.submit{padding:16px 24px;background:var(--gold);color:var(--bg);border:1px solid var(--gold);border-radius:10px;font-size:15px;font-weight:700;cursor:pointer;font-family:inherit;transition:all 0.2s;margin-top:8px;letter-spacing:0.02em;}
.submit:hover{background:var(--gold-bright);box-shadow:0 10px 28px rgba(212,169,91,0.25);transform:translateY(-1px);}
.form-footer{text-align:center;margin-top:32px;font-size:14px;color:var(--text-secondary);}
.form-footer a{color:var(--gold);text-decoration:none;font-weight:600;}
.form-footer a:hover{color:var(--gold-bright);text-decoration:underline;}
.status-msg{padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:13px;}
.status-msg.success{background:rgba(93,202,165,0.1);border:1px solid rgba(93,202,165,0.3);color:var(--buy);}
.status-msg.error{background:rgba(226,116,116,0.1);border:1px solid rgba(226,116,116,0.3);color:var(--sell);}
@media (max-width:1024px){.split{grid-template-columns:1fr;}.aside{display:none;}.form-side{padding:120px 40px 60px;}}
@media (max-width:640px){html{font-size:14px;}.topbar{padding:20px 24px;}.form-side{padding:100px 24px 40px;}.form-title{font-size:36px;}}
</style>
</head>
<body>

<div class="topbar">
    <a href="/" class="logo">
        <span class="logo-symbol">Au</span>
        <span class="logo-text">AURUM</span>
    </a>
    <a href="/" class="topbar-back">← Back to home</a>
</div>

<div class="split">
    <aside class="aside">
        <div></div>
        <div class="aside-quote">
            <div class="quote-label">From the algorithm</div>
            <p class="quote-text display">
                "Discipline is what <em>compounds</em>.<br>
                Everything else is noise."
            </p>
            <div class="quote-attribution">
                <strong>Aurum Trade principles</strong>
                Algorithmic gold trading · 2026
            </div>
            <div class="status-card">
                <div class="status-row">
                    <span class="status-label"><span class="status-dot"></span>System status</span>
                    <span class="status-value" style="color: var(--buy);">Operational</span>
                </div>
                <div class="status-row">
                    <span class="status-label">Today's signals</span>
                    <span class="status-value">3 generated</span>
                </div>
                <div class="status-row">
                    <span class="status-label">XAUUSD spot</span>
                    <span class="status-value">2,654.20</span>
                </div>
                <div class="status-row">
                    <span class="status-label">Win rate · 30d</span>
                    <span class="status-value" style="color: var(--gold);">62.3%</span>
                </div>
            </div>
        </div>
        <div class="aside-footer">
            <div>© {{ date('Y') }} Aurum Trade</div>
            <div>
                <a href="/privacy">Privacy</a> · 
                <a href="/terms">Terms</a>
            </div>
        </div>
    </aside>

    <main class="form-side">
        <div class="form-container">
            <div class="form-heading">
                <h1 class="form-title">Sign <em>in</em>.</h1>
                <p class="form-subtitle">Welcome back. Continue to your trading dashboard.</p>
            </div>

            @if(session('status'))
                <div class="status-msg success">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="status-msg error">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                
                <div class="field">
                    <label class="field-label" for="email">Email address</label>
                    <input type="email" id="email" name="email" class="input" 
                           placeholder="you@example.com" autocomplete="email" 
                           value="{{ old('email') }}" required autofocus />
                </div>

                <div class="field">
                    <label class="field-label" for="password">
                        Password
                        @if(Route::has('password.request'))
                            <a href="{{ route('password.request') }}">Forgot?</a>
                        @endif
                    </label>
                    <input type="password" id="password" name="password" class="input"
                           placeholder="••••••••" autocomplete="current-password" required />
                </div>

                <div class="form-row">
                    <label class="checkbox">
                        <input type="checkbox" name="remember" />
                        <span>Remember this device for 30 days</span>
                    </label>
                </div>

                <button type="submit" class="submit">Continue →</button>
            </form>

            <div class="form-footer">
                Don't have an account? <a href="{{ route('register') }}">Create one</a>
            </div>
        </div>
    </main>
</div>

</body>
</html>
