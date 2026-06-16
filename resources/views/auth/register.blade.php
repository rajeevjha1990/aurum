<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Create account · Aurum Trade</title>
<meta name="description" content="Create your Aurum Trade account.">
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
.aside-content{margin-top:60px;}
.aside-label{font-size:11px;text-transform:uppercase;letter-spacing:0.18em;color:var(--gold);margin-bottom:32px;display:flex;align-items:center;gap:12px;}
.aside-label::before{content:'';width:28px;height:1px;background:var(--gold);}
.aside-title{font-family:'Cormorant Garamond',serif;font-size:48px;font-style:italic;font-weight:400;line-height:1.1;letter-spacing:-0.02em;margin-bottom:24px;color:var(--text-primary);}
.aside-title em{color:var(--gold);font-style:italic;}
.aside-body{font-size:15px;color:var(--text-secondary);line-height:1.7;max-width:380px;margin-bottom:32px;}
.benefits{display:flex;flex-direction:column;gap:18px;margin-top:32px;}
.benefit{display:flex;gap:16px;align-items:flex-start;}
.benefit-icon{flex-shrink:0;width:32px;height:32px;border-radius:8px;background:var(--gold-dim);border:1px solid var(--gold-line);display:flex;align-items:center;justify-content:center;color:var(--gold);font-family:'JetBrains Mono',monospace;font-size:14px;font-weight:600;}
.benefit-text{font-size:13px;color:var(--text-secondary);line-height:1.6;}
.benefit-text strong{color:var(--text-primary);font-weight:600;display:block;margin-bottom:2px;}
.aside-footer{font-size:12px;color:var(--text-faint);display:flex;justify-content:space-between;}
.aside-footer a{color:var(--text-muted);text-decoration:none;}
.aside-footer a:hover{color:var(--gold);}
.form-side{padding:100px 64px 80px;display:flex;flex-direction:column;justify-content:center;position:relative;}
.form-container{max-width:420px;width:100%;margin:0 auto;}
.form-heading{margin-bottom:40px;}
.form-title{font-family:'Cormorant Garamond',serif;font-size:48px;font-weight:500;line-height:1.05;margin-bottom:14px;letter-spacing:-0.02em;}
.form-title em{font-style:italic;color:var(--gold);}
.form-subtitle{font-size:15px;color:var(--text-secondary);line-height:1.6;}
form{display:flex;flex-direction:column;gap:18px;}
.field{display:flex;flex-direction:column;gap:8px;}
.field-label{font-size:11px;text-transform:uppercase;letter-spacing:0.12em;color:var(--text-muted);font-weight:600;}
.input{width:100%;padding:16px 18px;background:var(--bg-card);border:1px solid var(--border-mid);border-radius:10px;color:var(--text-primary);font-size:15px;font-family:inherit;transition:all 0.2s;outline:none;}
.input::placeholder{color:var(--text-faint);}
.input:hover{border-color:var(--border-strong);}
.input:focus{border-color:var(--gold);background:var(--bg-elev1);box-shadow:0 0 0 4px var(--gold-dim);}
.form-row{display:flex;gap:8px;align-items:flex-start;margin:8px 0;font-size:12px;color:var(--text-muted);line-height:1.5;}
.form-row a{color:var(--gold);text-decoration:none;}
.form-row a:hover{color:var(--gold-bright);text-decoration:underline;}
.submit{padding:16px 24px;background:var(--gold);color:var(--bg);border:1px solid var(--gold);border-radius:10px;font-size:15px;font-weight:700;cursor:pointer;font-family:inherit;transition:all 0.2s;margin-top:12px;letter-spacing:0.02em;}
.submit:hover{background:var(--gold-bright);box-shadow:0 10px 28px rgba(212,169,91,0.25);transform:translateY(-1px);}
.form-footer{text-align:center;margin-top:32px;font-size:14px;color:var(--text-secondary);}
.form-footer a{color:var(--gold);text-decoration:none;font-weight:600;}
.form-footer a:hover{color:var(--gold-bright);text-decoration:underline;}
.status-msg{padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:13px;}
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
        <div class="aside-content">
            <div class="aside-label">Welcome to Aurum</div>
            <h2 class="aside-title">Join the <em>disciplined</em> few.</h2>
            <p class="aside-body">
                Aurum Trade is built for traders who value patience over impulse and intelligence over instinct. Algorithmic XAUUSD signals, eight safety layers, complete transparency.
            </p>
            
            <div class="benefits">
                <div class="benefit">
                    <div class="benefit-icon">01</div>
                    <div class="benefit-text">
                        <strong>Algorithmic signals</strong>
                        ML-driven XAUUSD entries on M15 timeframe
                    </div>
                </div>
                <div class="benefit">
                    <div class="benefit-icon">02</div>
                    <div class="benefit-text">
                        <strong>Eight safety layers</strong>
                        5% daily, 10% weekly, 15% monthly drawdown caps
                    </div>
                </div>
                <div class="benefit">
                    <div class="benefit-icon">03</div>
                    <div class="benefit-text">
                        <strong>Transparent fees</strong>
                        10% on profits, 2% on losses · all locked in code
                    </div>
                </div>
                <div class="benefit">
                    <div class="benefit-icon">04</div>
                    <div class="benefit-text">
                        <strong>Indian compliant</strong>
                        Section 115BBH ready · ITR-2 reports included
                    </div>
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
                <h1 class="form-title">Create <em>account</em>.</h1>
                <p class="form-subtitle">Begin your journey. Aurum is currently invite-only.</p>
            </div>

            @if($errors->any())
                <div class="status-msg error">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}">
                @csrf
                
                <div class="field">
                    <label class="field-label" for="name">Full name</label>
                    <input type="text" id="name" name="name" class="input" 
                           placeholder="As per PAN card" autocomplete="name" 
                           value="{{ old('name') }}" required autofocus />
                </div>

                <div class="field">
                    <label class="field-label" for="email">Email address</label>
                    <input type="email" id="email" name="email" class="input" 
                           placeholder="you@example.com" autocomplete="email" 
                           value="{{ old('email') }}" required />
                </div>

                <div class="field">
                    <label class="field-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="input"
                           placeholder="Minimum 8 characters" autocomplete="new-password" required />
                </div>

                <div class="field">
                    <label class="field-label" for="password_confirmation">Confirm password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="input"
                           placeholder="Re-enter password" autocomplete="new-password" required />
                </div>

                <div class="form-row">
                    By creating an account, you agree to our <a href="/terms">Terms of Service</a>, <a href="/privacy">Privacy Policy</a>, and <a href="/disclaimer">Risk Disclaimer</a>.
                </div>

                <button type="submit" class="submit">Create account →</button>
            </form>

            <div class="form-footer">
                Already have an account? <a href="{{ route('login') }}">Sign in</a>
            </div>
        </div>
    </main>
</div>

</body>
</html>
