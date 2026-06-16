@extends('layouts.public')

@section('title', 'Aurum Trade · Algorithmic gold trading for disciplined traders')
@section('description', 'ML-driven XAUUSD signals on M15. Eight safety layers. Section 115BBH compliant. Built for disciplined traders. Visit aurumtrade.io.')

@push('head')
<style>
    /* === CRITICAL CSS START === */
    :root {
        --gold: #D4A95B; --gold-bright: #E8BC68; --gold-deep: #B8924B;
        --gold-dim: rgba(212, 169, 91, 0.12); --gold-line: rgba(212, 169, 91, 0.25);
        --bg: #0a0a0c; --bg-elev0: #101012; --bg-elev1: #16161a; --bg-elev2: #1d1d23;
        --bg-card: #131316;
        --border-soft: rgba(255, 255, 255, 0.05); --border-mid: rgba(255, 255, 255, 0.10);
        --border-gold: rgba(212, 169, 91, 0.18);
        --text-primary: #F5F5F7; --text-secondary: #B8B8C0; --text-muted: #707078; --text-faint: #4A4A52;
        --buy: #5DCAA5; --sell: #E27474; --warn: #FFA947; --info: #5DA8CF;
        --max-width: 1240px;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html { scroll-behavior: smooth; font-size: 15px; }
    body {
        font-family: 'Manrope', system-ui, sans-serif; background: var(--bg);
        color: var(--text-primary); line-height: 1.55; -webkit-font-smoothing: antialiased;
        text-rendering: optimizeLegibility; overflow-x: hidden;
    }
    body::before {
        content: ''; position: fixed; inset: 0;
        background: radial-gradient(circle at 20% 5%, rgba(212, 169, 91, 0.06) 0%, transparent 35%),
            radial-gradient(circle at 80% 100%, rgba(93, 168, 207, 0.025) 0%, transparent 40%);
        pointer-events: none; z-index: 0;
    }
    body::after {
        content: ''; position: fixed; inset: 0;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='200'%3E%3Cfilter id='n'%3E%3CfeTurbulence baseFrequency='0.9' /%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");
        pointer-events: none; z-index: 1; opacity: 0.5;
    }
    .display { font-family: 'Cormorant Garamond', serif; font-weight: 500; letter-spacing: -0.01em; line-height: 1.1; }
    .mono { font-family: 'JetBrains Mono', monospace; font-feature-settings: 'tnum'; }
    h1, h2, h3 { letter-spacing: -0.015em; }
    .wrapper { max-width: var(--max-width); margin: 0 auto; padding: 0 32px; position: relative; z-index: 2; }
    .section { padding: 120px 0; position: relative; z-index: 2; }
    .section-tight { padding: 80px 0; }
    .section-label {
        display: inline-flex; align-items: center; gap: 10px;
        font-size: 11px; font-weight: 600; color: var(--gold);
        letter-spacing: 0.18em; text-transform: uppercase; margin-bottom: 24px;
    }
    .section-label::before { content: ''; width: 28px; height: 1px; background: var(--gold); }
    .section-title { font-size: 48px; line-height: 1.08; margin-bottom: 20px; max-width: 720px; }
    .section-subtitle { font-size: 18px; color: var(--text-secondary); max-width: 640px; line-height: 1.6; margin-bottom: 56px; }
    .header {
        position: fixed; top: 0; left: 0; right: 0; z-index: 100; padding: 18px 0;
        background: rgba(10, 10, 12, 0.85); backdrop-filter: saturate(180%) blur(20px);
        -webkit-backdrop-filter: saturate(180%) blur(20px); border-bottom: 1px solid var(--border-soft);
    }
    .header-inner { display: flex; justify-content: space-between; align-items: center; }
    .logo { display: flex; align-items: baseline; gap: 8px; cursor: pointer; text-decoration: none; }
    .logo-symbol { font-family: 'Cormorant Garamond', serif; font-size: 32px; font-weight: 600; color: var(--gold); line-height: 1; letter-spacing: 0.02em; }
    .logo-text { font-size: 22px; font-weight: 800; color: var(--text-primary); letter-spacing: 0.12em; }
    .nav { display: flex; align-items: center; gap: 32px; }
    .nav a { color: var(--text-secondary); text-decoration: none; font-size: 14px; font-weight: 500; transition: color 0.2s; }
    .nav a:hover { color: var(--gold); }
    .btn {
        display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px;
        border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none;
        transition: all 0.2s; border: 1px solid transparent; cursor: pointer; font-family: inherit;
    }
    .btn-primary { background: var(--gold); color: var(--bg); border-color: var(--gold); }
    .btn-primary:hover { background: var(--gold-bright); transform: translateY(-1px); box-shadow: 0 8px 24px rgba(212, 169, 91, 0.25); }
    .btn-outline { background: transparent; color: var(--text-primary); border-color: var(--border-mid); }
    .btn-outline:hover { border-color: var(--gold); color: var(--gold); }
    .btn-ghost { background: transparent; color: var(--text-secondary); border-color: transparent; }
    .btn-ghost:hover { color: var(--gold); }
    .btn-large { padding: 16px 32px; font-size: 15px; }
    .hero { padding: 200px 0 140px; position: relative; overflow: hidden; }
    .hero-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 80px; align-items: center; }
    .hero-tag {
        display: inline-flex; align-items: center; gap: 10px; padding: 7px 14px;
        background: var(--gold-dim); border: 1px solid var(--gold-line); border-radius: 100px;
        font-size: 12px; color: var(--gold); font-weight: 600; letter-spacing: 0.05em; margin-bottom: 32px;
    }
    .hero-tag .pulse { width: 6px; height: 6px; background: var(--gold); border-radius: 50%; animation: pulse 2s infinite; }
    @keyframes pulse {
        0%, 100% { opacity: 1; box-shadow: 0 0 0 0 var(--gold); }
        50% { opacity: 0.7; box-shadow: 0 0 0 8px transparent; }
    }
    .hero h1 { font-size: 84px; line-height: 0.98; margin-bottom: 28px; font-family: 'Cormorant Garamond', serif; font-weight: 500; letter-spacing: -0.025em; }
    .hero h1 em { font-style: italic; color: var(--gold); font-weight: 400; }
    .hero-sub { font-size: 20px; line-height: 1.6; color: var(--text-secondary); margin-bottom: 40px; max-width: 540px; }
    .hero-cta { display: flex; gap: 14px; margin-bottom: 56px; }
    .hero-meta { display: flex; gap: 40px; padding-top: 32px; border-top: 1px solid var(--border-soft); }
    .hero-meta-item .label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); margin-bottom: 6px; }
    .hero-meta-item .value { font-family: 'JetBrains Mono', monospace; font-size: 24px; font-weight: 700; color: var(--gold); }
    .hero-visual {
        position: relative; padding: 32px; background: linear-gradient(180deg, var(--bg-card) 0%, var(--bg-elev0) 100%);
        border: 1px solid var(--border-soft); border-radius: 16px;
        box-shadow: 0 50px 100px -20px rgba(0, 0, 0, 0.6), 0 0 80px rgba(212, 169, 91, 0.05);
    }
    .terminal-header { display: flex; justify-content: space-between; align-items: center; padding-bottom: 16px; border-bottom: 1px solid var(--border-soft); margin-bottom: 20px; }
    .terminal-title { font-size: 11px; color: var(--text-muted); letter-spacing: 0.15em; text-transform: uppercase; }
    .terminal-dots { display: flex; gap: 5px; }
    .terminal-dots span { width: 9px; height: 9px; border-radius: 50%; background: var(--border-mid); }
    .terminal-dots span:first-child { background: var(--sell); }
    .terminal-dots span:nth-child(2) { background: var(--warn); }
    .terminal-dots span:last-child { background: var(--buy); }
    .price-display { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 24px; }
    .price-symbol { font-size: 13px; color: var(--text-muted); letter-spacing: 0.1em; }
    .price-value { font-family: 'JetBrains Mono', monospace; font-size: 36px; font-weight: 700; color: var(--text-primary); }
    .price-change { color: var(--buy); font-family: 'JetBrains Mono', monospace; font-size: 13px; margin-top: 4px; }
    .chart-area { height: 140px; position: relative; margin-bottom: 24px; }
    .chart-svg { width: 100%; height: 100%; }
    .signal-row { display: flex; justify-content: space-between; padding: 12px 14px; background: var(--bg-elev1); border-radius: 8px; margin-bottom: 8px; border-left: 2px solid var(--buy); }
    .signal-row.sell { border-left-color: var(--sell); }
    .signal-info { font-size: 12px; color: var(--text-secondary); }
    .signal-info strong { color: var(--text-primary); font-weight: 600; }
    .signal-time { font-family: 'JetBrains Mono', monospace; font-size: 11px; color: var(--text-muted); }
    .ticker { background: var(--bg-elev0); border-top: 1px solid var(--border-soft); border-bottom: 1px solid var(--border-soft); padding: 14px 0; overflow: hidden; position: relative; z-index: 2; }
    .ticker-track { display: flex; gap: 80px; animation: scroll 30s linear infinite; white-space: nowrap; }
    @keyframes scroll { from { transform: translateX(0); } to { transform: translateX(-50%); } }
    .ticker-item { display: flex; align-items: center; gap: 12px; font-size: 13px; color: var(--text-secondary); }
    .ticker-item strong { color: var(--gold); font-family: 'JetBrains Mono', monospace; font-weight: 600; }
    .ticker-item .dot { width: 5px; height: 5px; background: var(--text-faint); border-radius: 50%; }
    .stats-banner { background: var(--bg-elev0); border-top: 1px solid var(--border-soft); border-bottom: 1px solid var(--border-soft); padding: 48px 0; position: relative; z-index: 2; }
    .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 40px; text-align: center; }
    .stat .number { font-family: 'JetBrains Mono', monospace; font-size: 42px; font-weight: 700; color: var(--gold); line-height: 1; margin-bottom: 8px; letter-spacing: -0.02em; }
    .stat .label { font-size: 12px; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); font-weight: 600; }
    .steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
    .step { background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 16px; padding: 32px; position: relative; transition: all 0.3s; }
    .step:hover { border-color: var(--gold-line); transform: translateY(-4px); }
    .step-num { font-family: 'Cormorant Garamond', serif; font-size: 96px; font-weight: 400; color: var(--gold-dim); line-height: 0.85; margin-bottom: 12px; }
    .step-title { font-size: 22px; font-weight: 600; margin-bottom: 12px; }
    .step-desc { font-size: 14px; color: var(--text-secondary); line-height: 1.65; }
    .architecture { background: linear-gradient(180deg, var(--bg) 0%, var(--bg-elev0) 100%); border-top: 1px solid var(--border-soft); border-bottom: 1px solid var(--border-soft); }
    .arch-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 80px; align-items: center; }
    .arch-diagram { background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 16px; padding: 32px; position: relative; }
    .layer { padding: 20px; border-radius: 10px; margin-bottom: 12px; position: relative; }
    .layer:last-child { margin-bottom: 0; }
    .layer-1 { background: linear-gradient(90deg, rgba(212, 169, 91, 0.12) 0%, rgba(212, 169, 91, 0.04) 100%); border: 1px solid var(--gold-line); }
    .layer-2 { background: linear-gradient(90deg, rgba(93, 168, 207, 0.08) 0%, rgba(93, 168, 207, 0.02) 100%); border: 1px solid rgba(93, 168, 207, 0.18); }
    .layer-3 { background: linear-gradient(90deg, rgba(93, 202, 165, 0.08) 0%, rgba(93, 202, 165, 0.02) 100%); border: 1px solid rgba(93, 202, 165, 0.18); }
    .layer-name { font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); margin-bottom: 6px; }
    .layer-title { font-size: 17px; font-weight: 600; margin-bottom: 4px; }
    .layer-desc { font-size: 12px; color: var(--text-secondary); }
    .layer-flow { text-align: center; color: var(--text-faint); font-size: 18px; padding: 4px 0; }
    .features { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
    .feature { background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 12px; padding: 28px; transition: all 0.3s; }
    .feature:hover { border-color: var(--gold-line); background: var(--bg-elev1); }
    .feature-icon { width: 36px; height: 36px; border-radius: 10px; background: var(--gold-dim); color: var(--gold); display: flex; align-items: center; justify-content: center; font-size: 18px; margin-bottom: 18px; }
    .feature-title { font-size: 16px; font-weight: 600; margin-bottom: 8px; }
    .feature-desc { font-size: 13px; color: var(--text-secondary); line-height: 1.6; }
    .ml-section { background: linear-gradient(180deg, var(--bg) 0%, #050507 100%); border-top: 1px solid var(--border-soft); }
    .ml-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 80px; align-items: center; }
    .brains { display: grid; grid-template-columns: 1fr; gap: 12px; }
    .brain { background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 12px; padding: 20px 24px; display: flex; align-items: center; gap: 20px; position: relative; overflow: hidden; }
    .brain::before { content: ''; position: absolute; top: 0; left: 0; width: 3px; height: 100%; background: var(--gold); }
    .brain-num { font-family: 'Cormorant Garamond', serif; font-style: italic; font-size: 36px; color: var(--gold); line-height: 1; min-width: 36px; }
    .brain-info { flex: 1; }
    .brain-name { font-size: 15px; font-weight: 600; margin-bottom: 4px; }
    .brain-desc { font-size: 12px; color: var(--text-muted); }
    .brain-conf { font-family: 'JetBrains Mono', monospace; font-size: 14px; color: var(--gold); font-weight: 600; }
    .consensus { margin-top: 16px; padding: 20px 24px; background: var(--gold-dim); border: 1px solid var(--gold-line); border-radius: 12px; text-align: center; }
    .consensus-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; color: var(--gold); margin-bottom: 4px; }
    .consensus-val { font-family: 'JetBrains Mono', monospace; font-size: 28px; font-weight: 700; color: var(--gold); }
    .fees { background: linear-gradient(180deg, #050507 0%, var(--bg) 100%); }
    .fee-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
    .fee-card { background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 16px; padding: 36px; position: relative; }
    .fee-card.featured { background: linear-gradient(135deg, var(--gold-dim) 0%, var(--bg-card) 60%); border-color: var(--gold-line); }
    .fee-card.featured::before { content: 'CORE'; position: absolute; top: 20px; right: 20px; font-size: 10px; font-weight: 700; color: var(--gold); background: var(--bg); padding: 4px 10px; border-radius: 4px; letter-spacing: 0.15em; }
    .fee-name { font-size: 18px; font-weight: 600; margin-bottom: 8px; }
    .fee-desc { font-size: 13px; color: var(--text-muted); margin-bottom: 24px; }
    .fee-rate { font-family: 'Cormorant Garamond', serif; font-size: 72px; font-weight: 400; color: var(--gold); line-height: 1; margin-bottom: 12px; }
    .fee-rate small { font-family: 'Manrope', sans-serif; font-size: 18px; color: var(--text-secondary); font-weight: 500; }
    .fee-bullets { list-style: none; margin-top: 24px; padding-top: 24px; border-top: 1px solid var(--border-soft); }
    .fee-bullets li { font-size: 13px; color: var(--text-secondary); padding: 6px 0; display: flex; align-items: flex-start; gap: 10px; }
    .fee-bullets li::before { content: '◆'; color: var(--gold); font-size: 10px; margin-top: 4px; }
    .safety { background: var(--bg-elev0); border-top: 1px solid var(--border-soft); border-bottom: 1px solid var(--border-soft); }
    .safety-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
    .safety-item { background: var(--bg); border: 1px solid var(--border-soft); border-radius: 12px; padding: 24px; transition: all 0.2s; }
    .safety-item:hover { border-color: var(--gold-line); transform: translateY(-3px); }
    .safety-num { font-family: 'Cormorant Garamond', serif; font-style: italic; font-size: 32px; color: var(--gold); line-height: 1; margin-bottom: 12px; }
    .safety-title { font-size: 14px; font-weight: 600; margin-bottom: 6px; }
    .safety-desc { font-size: 12px; color: var(--text-muted); line-height: 1.5; }
    .roles-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
    .role { background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 16px; padding: 28px; text-align: left; transition: all 0.3s; }
    .role:hover { border-color: var(--gold-line); }
    .role-badge { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 10px; font-weight: 700; letter-spacing: 0.15em; text-transform: uppercase; margin-bottom: 16px; }
    .role-admin .role-badge { background: rgba(212, 169, 91, 0.18); color: var(--gold); }
    .role-user .role-badge { background: rgba(168, 142, 200, 0.18); color: #B099D4; }
    .role-agent .role-badge { background: rgba(255, 169, 71, 0.18); color: var(--warn); }
    .role-employee .role-badge { background: rgba(93, 202, 165, 0.18); color: var(--buy); }
    .role-name { font-family: 'Cormorant Garamond', serif; font-weight: 500; font-size: 28px; margin-bottom: 8px; }
    .role-tagline { font-size: 13px; color: var(--text-muted); margin-bottom: 20px; line-height: 1.5; }
    .role-perms { list-style: none; }
    .role-perms li { font-size: 12px; color: var(--text-secondary); padding: 5px 0; display: flex; align-items: center; gap: 8px; }
    .role-perms li::before { content: '✓'; color: var(--gold); font-weight: 700; }
    .compliance { background: linear-gradient(180deg, var(--bg) 0%, #050507 100%); }
    .tax-table { background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 16px; overflow: hidden; }
    .tax-row { display: grid; grid-template-columns: 1fr 1fr 1fr 2fr; padding: 20px 28px; border-bottom: 1px solid var(--border-soft); align-items: center; }
    .tax-row:last-child { border-bottom: none; }
    .tax-row.header { background: var(--bg-elev1); font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); font-weight: 600; }
    .tax-section { font-family: 'JetBrains Mono', monospace; font-weight: 700; color: var(--gold); }
    .tax-rate { font-family: 'JetBrains Mono', monospace; font-weight: 600; color: var(--text-primary); }
    .tax-applies { font-size: 14px; color: var(--text-secondary); }
    .tax-desc { font-size: 12px; color: var(--text-muted); }
    .faq { max-width: 880px; margin: 0 auto; }
    .faq-item { background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 12px; margin-bottom: 12px; overflow: hidden; transition: all 0.2s; }
    .faq-item:hover { border-color: var(--border-mid); }
    .faq-q { padding: 24px 28px; cursor: pointer; display: flex; justify-content: space-between; align-items: center; font-size: 16px; font-weight: 500; list-style: none; transition: color 0.2s; }
    .faq-q::-webkit-details-marker { display: none; }
    .faq-q::after { content: '+'; font-family: 'Cormorant Garamond', serif; font-size: 28px; color: var(--gold); transition: transform 0.3s; line-height: 1; }
    details[open] .faq-q::after { transform: rotate(45deg); }
    .faq-a { padding: 0 28px 24px; color: var(--text-secondary); font-size: 14px; line-height: 1.7; }
    .cta-section { padding: 160px 0; background: radial-gradient(circle at 50% 50%, rgba(212, 169, 91, 0.08) 0%, transparent 60%), var(--bg); border-top: 1px solid var(--border-soft); text-align: center; position: relative; }
    .cta-section::before { content: ''; position: absolute; top: 0; left: 50%; transform: translateX(-50%); width: 60%; height: 1px; background: linear-gradient(90deg, transparent, var(--gold), transparent); }
    .cta-section h2 { font-size: 64px; font-family: 'Cormorant Garamond', serif; font-weight: 500; line-height: 1.1; margin-bottom: 24px; }
    .cta-section h2 em { font-style: italic; color: var(--gold); }
    .cta-section p { font-size: 18px; color: var(--text-secondary); max-width: 560px; margin: 0 auto 40px; }
    .cta-actions { display: flex; gap: 14px; justify-content: center; }
    .footer { background: #050507; border-top: 1px solid var(--border-soft); padding: 80px 0 40px; position: relative; z-index: 2; }
    .footer-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 1fr; gap: 60px; margin-bottom: 60px; }
    .footer-brand h3 { font-family: 'Cormorant Garamond', serif; font-size: 36px; font-weight: 500; color: var(--gold); margin-bottom: 12px; }
    .footer-brand p { font-size: 13px; color: var(--text-muted); line-height: 1.6; max-width: 280px; }
    .footer-col h4 { font-size: 11px; text-transform: uppercase; letter-spacing: 0.15em; color: var(--text-muted); margin-bottom: 20px; font-weight: 700; }
    .footer-col ul { list-style: none; }
    .footer-col li { margin-bottom: 10px; }
    .footer-col a { font-size: 13px; color: var(--text-secondary); text-decoration: none; transition: color 0.2s; }
    .footer-col a:hover { color: var(--gold); }
    .footer-bottom { padding-top: 32px; border-top: 1px solid var(--border-soft); display: flex; justify-content: space-between; font-size: 12px; color: var(--text-muted); }
    .footer-disclaimer { margin-top: 32px; padding: 20px; background: var(--bg-card); border-left: 3px solid var(--warn); border-radius: 8px; font-size: 12px; color: var(--text-muted); line-height: 1.7; }
    .footer-disclaimer strong { color: var(--warn); }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .animate { animation: fadeUp 0.7s ease backwards; }
    /* Form states */
    .form-status { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 13px; }
    .form-status.success { background: rgba(93, 202, 165, 0.1); border: 1px solid rgba(93, 202, 165, 0.3); color: var(--buy); }
    .form-status.error { background: rgba(226, 116, 116, 0.1); border: 1px solid rgba(226, 116, 116, 0.3); color: var(--sell); }
    @media (max-width: 1024px) {
        .hero-grid { grid-template-columns: 1fr; gap: 60px; }
        .arch-grid { grid-template-columns: 1fr; gap: 40px; }
        .ml-grid { grid-template-columns: 1fr; gap: 40px; }
        .stats-row { grid-template-columns: repeat(2, 1fr); gap: 32px; }
        .features { grid-template-columns: repeat(2, 1fr); }
        .safety-grid { grid-template-columns: repeat(2, 1fr); }
        .roles-grid { grid-template-columns: repeat(2, 1fr); }
        .fee-grid { grid-template-columns: 1fr; }
        .footer-grid { grid-template-columns: 1fr 1fr; gap: 40px; }
    }
    @media (max-width: 640px) {
        html { font-size: 14px; }
        .wrapper { padding: 0 20px; }
        .section { padding: 80px 0; }
        .hero { padding: 140px 0 80px; }
        .hero h1 { font-size: 52px; }
        .section-title { font-size: 36px; }
        .cta-section h2 { font-size: 42px; }
        .nav { display: none; }
        .steps { grid-template-columns: 1fr; }
        .features { grid-template-columns: 1fr; }
        .safety-grid { grid-template-columns: 1fr; }
        .roles-grid { grid-template-columns: 1fr; }
        .stats-row { grid-template-columns: 1fr 1fr; gap: 24px; }
        .stat .number { font-size: 32px; }
        .tax-row { grid-template-columns: 1fr 1fr; gap: 8px; padding: 16px; font-size: 12px; }
        .tax-row.header { display: none; }
        .hero-meta { flex-direction: column; gap: 20px; }
        .footer-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
{{-- ─── HEADER ─── --}}
<header class="header">
    <div class="wrapper header-inner">
        <a href="{{ route('landing') }}" class="logo">
            <span class="logo-symbol">Au</span>
            <span class="logo-text">AURUM</span>
        </a>
        <nav class="nav">
            <a href="#how">How it works</a>
            <a href="#features">Features</a>
            <a href="#fees">Fees</a>
            <a href="#safety">Safety</a>
            <a href="#compliance">Compliance</a>
            <a href="#faq">FAQ</a>
            <a href="/login" class="nav-signin">Sign in</a><a href="/register" class="btn btn-primary">Register</a>
        </nav>
    </div>
</header>

{{-- ─── HERO ─── --}}
<section class="hero">
    <div class="wrapper">
        <div class="hero-grid">
            <div>
                <!-- <div class="hero-tag">
                    <span class="pulse"></span>
                    Now in private beta · {{ config('aurum.domain', 'aurumtrade.io') }}
                </div> -->
                <h1 class="display">Algorithmic gold trading for <em>disciplined traders</em>.</h1>
                <p class="hero-sub">
                    ML-driven XAUUSD signals on M15. Eight safety layers. Section 115BBH compliant. 
                    Built for traders who value patience over impulse, and intelligence over instinct.
                </p>
                <div class="hero-cta">
                    <a href="/register" class="btn btn-primary btn-large">Request access →</a>
                    <a href="#how" class="btn btn-outline btn-large">See how it works</a>
                </div>
                <!-- <div class="hero-meta">
                    <div class="hero-meta-item">
                        <div class="label">Phases shipped</div>
                        <div class="value">22 / 22</div>
                    </div>
                    <div class="hero-meta-item">
                        <div class="label">Target win rate</div>
                        <div class="value">57–65%</div>
                    </div>
                    <div class="hero-meta-item">
                        <div class="label">Trading pair</div>
                        <div class="value">XAUUSD</div>
                    </div>
                </div> -->
            </div>
            
            {{-- Hero terminal visual --}}
            <div class="hero-visual">
                <div class="terminal-header">
                    <div class="terminal-title">XAUUSD · M15 · {{ $heroData['status'] ?? 'LIVE' }}</div>
                    <div class="terminal-dots"><span></span><span></span><span></span></div>
                </div>
                <div class="price-display">
                    <div>
                        <div class="price-symbol">GOLD · XAUUSD</div>
                        <div class="price-value mono">{{ number_format($heroData['price'] ?? 2654.20, 2) }}</div>
                        <div class="price-change mono">+{{ number_format($heroData['change'] ?? 12.40, 2) }} (+{{ $heroData['change_pct'] ?? '0.47' }}%)</div>
                    </div>
                    <div style="text-align: right;">
                        <div class="price-symbol">CONFIDENCE</div>
                        <div style="font-size: 24px; font-weight: 700; color: var(--buy);" class="mono">{{ $heroData['confidence'] ?? 71 }}%</div>
                    </div>
                </div>
                <div class="chart-area">
                    <svg class="chart-svg" viewBox="0 0 400 140" preserveAspectRatio="none">
                        <defs>
                            <linearGradient id="grad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#D4A95B" stop-opacity="0.3"/>
                                <stop offset="100%" stop-color="#D4A95B" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <path d="M 0 90 L 25 85 L 50 95 L 75 78 L 100 82 L 125 68 L 150 72 L 175 60 L 200 55 L 225 65 L 250 50 L 275 45 L 300 38 L 325 42 L 350 30 L 375 28 L 400 20 L 400 140 L 0 140 Z" fill="url(#grad)"/>
                        <path d="M 0 90 L 25 85 L 50 95 L 75 78 L 100 82 L 125 68 L 150 72 L 175 60 L 200 55 L 225 65 L 250 50 L 275 45 L 300 38 L 325 42 L 350 30 L 375 28 L 400 20" stroke="#D4A95B" stroke-width="2" fill="none"/>
                        <circle cx="400" cy="20" r="4" fill="#D4A95B"/>
                        <circle cx="400" cy="20" r="8" fill="#D4A95B" opacity="0.3"/>
                    </svg>
                </div>
                <div class="signal-row">
                    <div class="signal-info"><strong>BUY signal</strong> · entry 2654.20 · SL 2649.80 · TP 2664.50</div>
                    <div class="signal-time mono">14:30</div>
                </div>
                <div class="signal-row sell">
                    <div class="signal-info"><strong>SELL closed</strong> · +18.4 pips · $18.40 profit</div>
                    <div class="signal-time mono">12:15</div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ─── TICKER ─── --}}
<div class="ticker">
    <div class="ticker-track">
        @for($i = 0; $i < 2; $i++)
            <span class="ticker-item">Auto-trade <strong>active</strong></span>
            <span class="dot"></span>
            <span class="ticker-item">Master pool <strong>{{ $tickerData['pool_size'] ?? '$50,000' }}</strong></span>
            <span class="dot"></span>
            <span class="ticker-item">Today's signals <strong>{{ $tickerData['signals_today'] ?? '3 generated' }}</strong></span>
            <span class="dot"></span>
            <span class="ticker-item">Win rate (30d) <strong>{{ $tickerData['win_rate_30d'] ?? '62.3%' }}</strong></span>
            <span class="dot"></span>
            <span class="ticker-item">Avg R:R <strong>{{ $tickerData['avg_rr'] ?? '1:2.1' }}</strong></span>
            <span class="dot"></span>
            <span class="ticker-item">8 safety layers <strong>all green</strong></span>
            <span class="dot"></span>
        @endfor
    </div>
</div>

{{-- ─── STATS BANNER ─── --}}
<!-- <section class="stats-banner">
    <div class="wrapper">
        <div class="stats-row">
            <div class="stat"><div class="number">22</div><div class="label">Phases delivered</div></div>
            <div class="stat"><div class="number">8</div><div class="label">Safety layers</div></div>
            <div class="stat"><div class="number">4</div><div class="label">User roles</div></div>
            <div class="stat"><div class="number">4</div><div class="label">Tax sections</div></div>
        </div>
    </div>
</section> -->

{{-- ─── HOW IT WORKS ─── --}}
<section class="section" id="how">
    <div class="wrapper">
        <div class="section-label">How it works</div>
        <h2 class="section-title display">Three layers. One outcome. <em>Disciplined profit.</em></h2>
        <p class="section-subtitle">
            Aurum separates concerns across infrastructure layers — keeping the trade execution, intelligence, and user experience independently optimized.
        </p>
        <div class="steps">
            @foreach($steps as $step)
                <div class="step">
                    <div class="step-num">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</div>
                    <div class="step-title">{{ $step['title'] }}</div>
                    <p class="step-desc">{{ $step['description'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ─── ARCHITECTURE ─── --}}
<!-- @include('landing.sections.architecture') -->

{{-- ─── ML SECTION ─── --}}
@include('landing.sections.intelligence')

{{-- ─── FEATURES ─── --}}
<section class="section" id="features">
    <div class="wrapper">
        <div class="section-label">Capabilities</div>
        <h2 class="section-title display">Everything you'd expect. <em>Plus what you didn't ask for.</em></h2>
        <p class="section-subtitle">
            22 phases of careful engineering. Trading, banking, compliance, support, mobile, API — all built with the same discipline.
        </p>
        <div class="features">
            @foreach($features as $feature)
                <div class="feature">
                    <div class="feature-icon">{{ $feature['icon'] }}</div>
                    <div class="feature-title">{{ $feature['title'] }}</div>
                    <p class="feature-desc">{{ $feature['description'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ─── FEES ─── --}}
@include('landing.sections.fees')

{{-- ─── SAFETY ─── --}}
@include('landing.sections.safety')

{{-- ─── ROLES ─── --}}
<!-- @include('landing.sections.roles') -->

{{-- ─── COMPLIANCE ─── --}}
<!-- @include('landing.sections.compliance') -->

{{-- ─── FAQ ─── --}}
<section class="section" id="faq">
    <div class="wrapper">
        <div class="section-label">Common questions</div>
        <h2 class="section-title display" style="text-align: center; margin: 0 auto 56px;">Frequently asked.</h2>
        <div class="faq">
            @foreach($faqs as $faq)
                <details class="faq-item">
                    <summary class="faq-q">{{ $faq['question'] }}</summary>
                    <div class="faq-a">{{ $faq['answer'] }}</div>
                </details>
            @endforeach
        </div>
    </div>
</section>

{{-- ─── CTA · REQUEST ACCESS FORM ─── --}}
<section class="cta-section" id="cta">
    <div class="wrapper">
        <h2 class="display">Trade <em>with</em> intelligence.<br>Not against it.</h2>
        <p>Aurum Trade is currently in private beta. Access is granted carefully to traders who value discipline over excitement. Request access to be considered for the next opening.</p>
        
        @if(session('access_request_success'))
            <div class="form-status success" style="max-width: 480px; margin: 0 auto 24px;">
                ✓ {{ session('access_request_success') }}
            </div>
        @endif
        
        <div class="cta-actions">
            <a href="/register" class="btn btn-primary btn-large">Request access →</a>
            <a href="#features" class="btn btn-outline btn-large">Read the docs</a>
        </div>
        
        {{-- Request access form --}}
        <!-- <div id="request-form" style="max-width: 480px; margin: 56px auto 0; padding: 32px; background: var(--bg-card); border: 1px solid var(--border-soft); border-radius: 16px; text-align: left;">
            <form method="POST" action="{{ route('landing.request-access') }}">
                @csrf
                <div style="margin-bottom: 16px;">
                    <label for="name" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.12em; color: var(--text-muted); font-weight: 600; display: block; margin-bottom: 8px;">Your name</label>
                    <input type="text" name="name" id="name" required maxlength="100"
                           value="{{ old('name') }}"
                           style="width: 100%; padding: 14px 16px; background: var(--bg-elev1); border: 1px solid var(--border-mid); border-radius: 10px; color: var(--text-primary); font-size: 14px; font-family: inherit;">
                    @if(false)
                        <div style="color: var(--sell); font-size: 12px; margin-top: 4px;">{{ $message }}</div>
                    @endif
                </div>
                <div style="margin-bottom: 16px;">
                    <label for="email" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.12em; color: var(--text-muted); font-weight: 600; display: block; margin-bottom: 8px;">Email address</label>
                    <input type="email" name="email" id="email" required maxlength="150"
                           value="{{ old('email') }}"
                           style="width: 100%; padding: 14px 16px; background: var(--bg-elev1); border: 1px solid var(--border-mid); border-radius: 10px; color: var(--text-primary); font-size: 14px; font-family: inherit;">
                    @if(false)
                        <div style="color: var(--sell); font-size: 12px; margin-top: 4px;">{{ $message }}</div>
                    @endif
                </div>
                <div style="margin-bottom: 20px;">
                    <label for="message" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.12em; color: var(--text-muted); font-weight: 600; display: block; margin-bottom: 8px;">Why you want access (optional)</label>
                    <textarea name="message" id="message" rows="3" maxlength="500"
                              style="width: 100%; padding: 14px 16px; background: var(--bg-elev1); border: 1px solid var(--border-mid); border-radius: 10px; color: var(--text-primary); font-size: 14px; font-family: inherit; resize: vertical;">{{ old('message') }}</textarea>
                </div>
                {{-- Honeypot field (anti-spam) --}}
                <input type="text" name="website" tabindex="-1" autocomplete="off"
                       style="position:absolute;left:-9999px;opacity:0;" aria-hidden="true">
                <button type="submit" class="btn btn-primary btn-large" style="width: 100%; justify-content: center;">
                    Submit request →
                </button>
            </form>
        </div> -->
    </div>
</section>

{{-- ─── FOOTER ─── --}}
@include('landing.sections.footer')
@endsection

@push('scripts')
<script>
    // Smooth animations on scroll
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'fadeUp 0.7s ease backwards';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
    
    document.querySelectorAll('.step, .feature, .safety-item, .role, .fee-card, .brain').forEach((el, i) => {
        el.style.animationDelay = `${i * 0.05}s`;
        observer.observe(el);
    });
    
    // Header scroll effect
    const header = document.querySelector('.header');
    window.addEventListener('scroll', () => {
        if (window.scrollY > 100) {
            header.style.background = 'rgba(10, 10, 12, 0.95)';
        } else {
            header.style.background = 'rgba(10, 10, 12, 0.85)';
        }
    });
</script>
@endpush
