@extends('layouts.public')

@section('title', 'Terms of Service · Aurum Trade')
@section('description', 'Terms and conditions for using Aurum Trade platform.')

@push('head')
<style>
    :root {
        --gold: #D4A95B; --gold-bright: #E8BC68; --gold-dim: rgba(212, 169, 91, 0.12);
        --gold-line: rgba(212, 169, 91, 0.25);
        --bg: #0a0a0c; --bg-elev0: #101012; --bg-elev1: #16161a; --bg-card: #131316;
        --border-soft: rgba(255, 255, 255, 0.05); --border-mid: rgba(255, 255, 255, 0.10);
        --text-primary: #F5F5F7; --text-secondary: #B8B8C0; --text-muted: #707078;
        --buy: #5DCAA5; --warn: #FFA947; --sell: #E27474;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html { scroll-behavior: smooth; font-size: 15px; }
    body {
        font-family: 'Manrope', system-ui, sans-serif;
        background: var(--bg); color: var(--text-primary);
        line-height: 1.7; -webkit-font-smoothing: antialiased;
        overflow-x: hidden;
    }
    body::before {
        content: ''; position: fixed; inset: 0;
        background: radial-gradient(circle at 20% 5%, rgba(212, 169, 91, 0.04) 0%, transparent 40%);
        pointer-events: none; z-index: 0;
    }
    .display { font-family: 'Cormorant Garamond', serif; font-weight: 500; letter-spacing: -0.015em; line-height: 1.15; }
    
    .header {
        position: sticky; top: 0; z-index: 100;
        background: rgba(10,10,12,0.92); backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-bottom: 1px solid var(--border-soft); padding: 16px 0;
    }
    .header-inner {
        max-width: 920px; margin: 0 auto; padding: 0 32px;
        display: flex; justify-content: space-between; align-items: center;
    }
    .logo { display: flex; align-items: baseline; gap: 8px; text-decoration: none; }
    .logo-symbol { font-family: 'Cormorant Garamond', serif; font-size: 28px; font-weight: 600; color: var(--gold); line-height: 1; }
    .logo-text { font-size: 18px; font-weight: 800; color: var(--text-primary); letter-spacing: 0.12em; }
    .back-link { font-size: 13px; color: var(--text-secondary); text-decoration: none; transition: color 0.2s; }
    .back-link:hover { color: var(--gold); }
    
    .hero {
        padding: 80px 0 60px; text-align: center;
        max-width: 920px; margin: 0 auto; padding-left: 32px; padding-right: 32px;
        position: relative; z-index: 1;
    }
    .label {
        display: inline-flex; align-items: center; gap: 10px;
        font-size: 11px; font-weight: 600; color: var(--gold);
        letter-spacing: 0.18em; text-transform: uppercase; margin-bottom: 20px;
    }
    .label::before, .label::after { content: ''; width: 28px; height: 1px; background: var(--gold); }
    .hero h1 {
        font-size: 56px; font-family: 'Cormorant Garamond', serif;
        font-weight: 500; line-height: 1.05; margin-bottom: 16px;
    }
    .hero h1 em { font-style: italic; color: var(--gold); }
    .hero .meta {
        font-size: 14px; color: var(--text-muted); margin-top: 24px;
        display: flex; justify-content: center; gap: 24px; flex-wrap: wrap;
    }
    .hero .meta strong { color: var(--text-secondary); font-weight: 600; }
    
    .content { max-width: 760px; margin: 0 auto; padding: 40px 32px 100px; position: relative; z-index: 1; }
    .toc {
        background: var(--bg-card); border: 1px solid var(--border-soft);
        border-radius: 12px; padding: 24px 28px; margin-bottom: 56px;
    }
    .toc-title {
        font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em;
        color: var(--gold); font-weight: 700; margin-bottom: 16px;
    }
    .toc ol {
        list-style: none; counter-reset: section;
        display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px;
    }
    .toc li { counter-increment: section; font-size: 13px; padding-left: 28px; position: relative; }
    .toc li::before {
        content: counter(section, decimal-leading-zero);
        position: absolute; left: 0; color: var(--gold);
        font-family: 'JetBrains Mono', monospace; font-size: 11px; font-weight: 600;
    }
    .toc a { color: var(--text-secondary); text-decoration: none; transition: color 0.15s; }
    .toc a:hover { color: var(--gold); }
    
    section.policy {
        margin-bottom: 48px; padding-top: 40px;
        border-top: 1px solid var(--border-soft);
    }
    section.policy:first-of-type { border-top: none; padding-top: 0; }
    
    .section-num {
        font-family: 'JetBrains Mono', monospace; font-size: 11px;
        color: var(--gold); font-weight: 700; letter-spacing: 0.1em;
        text-transform: uppercase; margin-bottom: 8px;
    }
    h2 {
        font-family: 'Cormorant Garamond', serif; font-weight: 500;
        font-size: 32px; line-height: 1.15; margin-bottom: 16px;
    }
    h3 { font-size: 16px; font-weight: 700; color: var(--text-primary); margin-top: 24px; margin-bottom: 8px; }
    p { font-size: 15px; color: var(--text-secondary); margin-bottom: 14px; }
    p strong { color: var(--text-primary); font-weight: 600; }
    ul { margin: 12px 0 16px 0; padding-left: 0; list-style: none; }
    ul li {
        font-size: 14px; color: var(--text-secondary);
        padding-left: 20px; position: relative; margin-bottom: 8px; line-height: 1.65;
    }
    ul li::before { content: '◆'; position: absolute; left: 0; top: 2px; color: var(--gold); font-size: 8px; }
    ul li strong { color: var(--text-primary); font-weight: 600; }
    a.inline-link {
        color: var(--gold); text-decoration: none;
        border-bottom: 1px solid var(--gold-line); transition: border-color 0.2s;
    }
    a.inline-link:hover { border-bottom-color: var(--gold); }
    
    .callout {
        background: var(--bg-card); border-left: 3px solid var(--gold);
        border-radius: 8px; padding: 18px 22px; margin: 20px 0;
        font-size: 13px; color: var(--text-secondary); line-height: 1.65;
    }
    .callout strong { color: var(--gold); font-weight: 600; }
    .callout-warn { border-left-color: var(--warn); }
    .callout-warn strong { color: var(--warn); }
    .callout-danger { border-left-color: var(--sell); background: rgba(226, 116, 116, 0.05); }
    .callout-danger strong { color: var(--sell); }
    
    .defs {
        background: var(--bg-card); border: 1px solid var(--border-soft);
        border-radius: 10px; overflow: hidden; margin: 20px 0;
    }
    .defs-row {
        display: grid; grid-template-columns: 200px 1fr;
        padding: 14px 20px; border-bottom: 1px solid var(--border-soft); font-size: 13px;
    }
    .defs-row:last-child { border-bottom: none; }
    .defs-term {
        font-family: 'JetBrains Mono', monospace; font-size: 12px;
        color: var(--gold); font-weight: 600;
    }
    .defs-meaning { color: var(--text-secondary); }
    
    .contact-box {
        background: linear-gradient(135deg, var(--gold-dim) 0%, var(--bg-card) 70%);
        border: 1px solid var(--gold-line); border-radius: 12px;
        padding: 28px 32px; margin: 40px 0;
    }
    .contact-box h3 { color: var(--gold); margin-top: 0; font-size: 18px; }
    .contact-list { list-style: none; padding: 0; }
    .contact-list li {
        padding: 6px 0; padding-left: 0 !important;
        display: flex; gap: 12px; font-size: 14px;
    }
    .contact-list li::before { display: none; }
    .contact-list strong {
        min-width: 80px; color: var(--text-muted);
        font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em;
        padding-top: 2px; font-weight: 600;
    }
    
    .page-footer {
        max-width: 920px; margin: 0 auto; padding: 40px 32px;
        border-top: 1px solid var(--border-soft);
        display: flex; justify-content: space-between; align-items: center;
        font-size: 12px; color: var(--text-muted); flex-wrap: wrap; gap: 16px;
        position: relative; z-index: 1;
    }
    .page-footer a { color: var(--text-secondary); text-decoration: none; }
    .page-footer a:hover { color: var(--gold); }
    
    @media (max-width: 640px) {
        html { font-size: 14px; }
        .hero h1 { font-size: 38px; }
        h2 { font-size: 26px; }
        .toc ol { grid-template-columns: 1fr; }
        .defs-row { grid-template-columns: 1fr; gap: 4px; }
        .content { padding: 24px 20px 60px; }
        .hero { padding: 60px 20px 40px; }
    }
</style>
@endpush

@section('content')

<header class="header">
    <div class="header-inner">
        <a href="/" class="logo">
            <span class="logo-symbol">Au</span>
            <span class="logo-text">AURUM</span>
        </a>
        <a href="/" class="back-link">← Back to home</a>
    </div>
</header>

<section class="hero">
    <div class="label">Legal</div>
    <h1 class="display">Terms of <em>Service</em></h1>
    <p style="font-size: 16px; color: var(--text-secondary); max-width: 540px; margin: 16px auto 0;">
        The terms and conditions that govern your use of Aurum Trade platform and services.
    </p>
    <div class="meta">
        <span><strong>Last updated:</strong> 15 May 2026</span>
        <span><strong>Effective from:</strong> 15 May 2026</span>
        <span><strong>Version:</strong> 1.0</span>
    </div>
</section>

<main class="content">

    <div class="toc">
        <div class="toc-title">Table of contents</div>
        <ol>
            <li><a href="#acceptance">Acceptance of terms</a></li>
            <li><a href="#definitions">Definitions</a></li>
            <li><a href="#eligibility">Eligibility</a></li>
            <li><a href="#account">Account & access</a></li>
            <li><a href="#services">Services provided</a></li>
            <li><a href="#fees">Fees & charges</a></li>
            <li><a href="#trading-rules">Trading rules</a></li>
            <li><a href="#deposits">Deposits & withdrawals</a></li>
            <li><a href="#user-conduct">User conduct</a></li>
            <li><a href="#intellectual">Intellectual property</a></li>
            <li><a href="#disclaimers">Disclaimers</a></li>
            <li><a href="#liability">Limitation of liability</a></li>
            <li><a href="#indemnity">Indemnification</a></li>
            <li><a href="#termination">Termination</a></li>
            <li><a href="#disputes">Dispute resolution</a></li>
            <li><a href="#governing-law">Governing law</a></li>
            <li><a href="#changes">Changes to terms</a></li>
            <li><a href="#contact">Contact us</a></li>
        </ol>
    </div>

    <section class="policy" id="acceptance">
        <div class="section-num">01 · Acceptance of terms</div>
        <h2 class="display">Agreement to these terms.</h2>
        <p>By accessing or using <strong>Aurum Trade</strong> ("the Platform"), available at <a href="https://aurumtrade.io" class="inline-link">aurumtrade.io</a>, you agree to be bound by these Terms of Service ("Terms"). If you do not agree to these Terms, you must not access or use our services.</p>
        <p>These Terms constitute a legally binding agreement between you ("User", "you", "your") and Aurum Trade ("we", "us", "our").</p>
        <div class="callout">
            <strong>Important:</strong> By creating an account, submitting a request for access, or using any feature of our Platform, you acknowledge that you have read, understood, and agreed to these Terms and our <a href="/privacy" class="inline-link">Privacy Policy</a>.
        </div>
    </section>

    <section class="policy" id="definitions">
        <div class="section-num">02 · Definitions</div>
        <h2 class="display">Key terms used in this document.</h2>
        <div class="defs">
            <div class="defs-row">
                <div class="defs-term">PLATFORM</div>
                <div class="defs-meaning">Aurum Trade website, web app, mobile PWA, and APIs</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">POOL</div>
                <div class="defs-meaning">Collective trading capital from all users</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">USC</div>
                <div class="defs-meaning">USDT Cents · internal accounting unit (100 USC = 1 USDT)</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">XAUUSD</div>
                <div class="defs-meaning">Gold versus US Dollar trading pair</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">MT5</div>
                <div class="defs-meaning">MetaTrader 5 broker platform used for trade execution</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">P2P</div>
                <div class="defs-meaning">Peer-to-peer USDT-INR exchange between users</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">VDA</div>
                <div class="defs-meaning">Virtual Digital Asset (per Indian tax law)</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">TDS</div>
                <div class="defs-meaning">Tax Deducted at Source</div>
            </div>
        </div>
    </section>

    <section class="policy" id="eligibility">
        <div class="section-num">03 · Eligibility</div>
        <h2 class="display">Who can use Aurum Trade.</h2>
        <p>To use our Platform, you must:</p>
        <ul>
            <li><strong>Be at least 18 years old</strong> · Minors are not permitted</li>
            <li><strong>Be an Indian resident</strong> · Currently we serve only India</li>
            <li><strong>Have legal capacity</strong> to enter binding contracts</li>
            <li><strong>Have a valid PAN card</strong> and Aadhaar for KYC</li>
            <li><strong>Have a bank account</strong> in your name for transactions</li>
            <li><strong>Not be on sanctions lists</strong> · No prohibited persons</li>
            <li><strong>Comply with all applicable laws</strong> in your jurisdiction</li>
            <li><strong>Receive an invitation</strong> · Aurum is currently invite-only</li>
        </ul>
        <div class="callout callout-warn">
            <strong>Currently invite-only:</strong> Access is granted at our discretion. We may refuse service to anyone for any reason consistent with applicable laws.
        </div>
    </section>

    <section class="policy" id="account">
        <div class="section-num">04 · Account & access</div>
        <h2 class="display">Your account responsibilities.</h2>
        
        <h3>Account creation</h3>
        <p>You agree to:</p>
        <ul>
            <li>Provide accurate, complete, and current information</li>
            <li>Complete KYC verification before account activation</li>
            <li>Keep your information updated</li>
            <li>Use only your own identity (no proxies or nominees)</li>
        </ul>
        
        <h3>Account security</h3>
        <p>You are responsible for:</p>
        <ul>
            <li>Maintaining the confidentiality of your password</li>
            <li>Enabling two-factor authentication (recommended)</li>
            <li>All activities under your account</li>
            <li>Notifying us immediately of any unauthorized access</li>
            <li>Logging out from shared devices</li>
        </ul>
        
        <h3>One account per person</h3>
        <p>You may maintain only one account. Multiple accounts will be detected and suspended. KYC records are unique per PAN/Aadhaar combination.</p>
    </section>

    <section class="policy" id="services">
        <div class="section-num">05 · Services provided</div>
        <h2 class="display">What we offer.</h2>
        <p>Aurum Trade provides:</p>
        <ul>
            <li><strong>Algorithmic XAUUSD trading</strong> · ML-driven signals on M15 timeframe</li>
            <li><strong>Master pool model</strong> · Combined trading capital with proportional ownership</li>
            <li><strong>Risk management</strong> · 8-layer safety system</li>
            <li><strong>Indian banking</strong> · UPI deposits, bank withdrawals</li>
            <li><strong>P2P exchange</strong> · Internal USDT-INR swaps</li>
            <li><strong>Tax reports</strong> · ITR-2 ready statements</li>
            <li><strong>Grievance support</strong> · 48-hour response SLA</li>
            <li><strong>API access</strong> · For approved integrations</li>
        </ul>
        <p>We reserve the right to modify, suspend, or discontinue any service at any time with reasonable notice.</p>
    </section>

    <section class="policy" id="fees">
        <div class="section-num">06 · Fees & charges</div>
        <h2 class="display">What you pay to use our services.</h2>
        <p>Our fee structure is transparent and locked at:</p>
        <div class="defs">
            <div class="defs-row">
                <div class="defs-term">TRADE PROFIT FEE</div>
                <div class="defs-meaning">10% on net profitable closes (HWM-aware)</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">TRADE LOSS FEE</div>
                <div class="defs-meaning">2% on absolute loss amounts</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">P2P MAKER FEE</div>
                <div class="defs-meaning">0.3% for offer creators</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">P2P TAKER FEE</div>
                <div class="defs-meaning">0.5% for offer acceptors</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">P2P DISPUTE FEE</div>
                <div class="defs-meaning">₹500 charged to losing party</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">DEPOSITS</div>
                <div class="defs-meaning">Free (UPI/bank transfer)</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">WITHDRAWALS</div>
                <div class="defs-meaning">Currently free, subject to change</div>
            </div>
        </div>
        <p>All fees are deducted automatically. Detailed breakdowns are available in your transaction history.</p>
        
        <h3>Tax obligations (TDS)</h3>
        <p>As required by Indian tax law, we deduct:</p>
        <ul>
            <li><strong>1% TDS (Section 194S)</strong> on VDA transfers · auto-deducted on withdrawals</li>
            <li><strong>5% TDS (Section 194H)</strong> on agent commissions</li>
            <li><strong>10% TDS (Section 194J)</strong> on employee professional fees</li>
        </ul>
        <p><strong>30% tax (Section 115BBH)</strong> on VDA gains is YOUR responsibility to file annually.</p>
    </section>

    <section class="policy" id="trading-rules">
        <div class="section-num">07 · Trading rules</div>
        <h2 class="display">How trading works.</h2>
        
        <h3>Auto-trading</h3>
        <ul>
            <li>Disabled by default · Requires explicit opt-in</li>
            <li>Signals generated by ML ensemble (3 brains, consensus required)</li>
            <li>All signals pass 8 safety layer validation</li>
            <li>Single position rule · One trade at a time per user</li>
            <li>Maximum 0.10 lots per trade · No exceptions</li>
        </ul>
        
        <h3>Safety layers (enforced automatically)</h3>
        <ul>
            <li>Daily drawdown: 5% maximum</li>
            <li>Weekly drawdown: 10% maximum</li>
            <li>Monthly drawdown: 15% maximum</li>
            <li>Minimum 50 pip spacing between consecutive trades</li>
            <li>News filter: No trading during NFP, FOMC, CPI releases</li>
        </ul>
        
        <h3>Manual trading</h3>
        <p>Users may execute manual trades subject to:</p>
        <ul>
            <li>Same lot size limits (0.10 max)</li>
            <li>Same safety layer compliance</li>
            <li>Pattern submission for review (optional)</li>
        </ul>
        
        <div class="callout callout-warn">
            <strong>No guarantees:</strong> Past performance does not guarantee future results. Trading involves substantial risk of loss.
        </div>
    </section>

    <section class="policy" id="deposits">
        <div class="section-num">08 · Deposits & withdrawals</div>
        <h2 class="display">Moving money in and out.</h2>
        
        <h3>Deposits</h3>
        <ul>
            <li>INR only via UPI or bank transfer</li>
            <li>Subject to admin approval (typically within 24 hours)</li>
            <li>Minimum deposit: ₹1,000 (configurable)</li>
            <li>Funds credited to USC balance at prevailing rate</li>
            <li>No reversal once approved</li>
        </ul>
        
        <h3>Withdrawals</h3>
        <ul>
            <li>Processed within 48 hours of request</li>
            <li>Subject to KYC verification</li>
            <li>1% TDS auto-deducted (Section 194S)</li>
            <li>Sent to verified bank account only</li>
            <li>May be delayed for security verification</li>
        </ul>
        
        <h3>Anti-money laundering (AML)</h3>
        <p>We monitor transactions for suspicious patterns. We may:</p>
        <ul>
            <li>Request additional documentation</li>
            <li>Delay or refuse transactions</li>
            <li>Report to authorities (FIU-IND) as legally required</li>
            <li>Suspend accounts pending investigation</li>
        </ul>
    </section>

    <section class="policy" id="user-conduct">
        <div class="section-num">09 · User conduct</div>
        <h2 class="display">What you may not do.</h2>
        <p>You agree NOT to:</p>
        <ul>
            <li>Use the Platform for illegal purposes</li>
            <li>Attempt to manipulate or hack our systems</li>
            <li>Reverse engineer our algorithms or code</li>
            <li>Use automated tools (bots) without permission</li>
            <li>Create multiple accounts</li>
            <li>Share account credentials with others</li>
            <li>Misrepresent your identity or intentions</li>
            <li>Engage in market manipulation</li>
            <li>Launder money or finance illegal activities</li>
            <li>Harass other users, agents, or employees</li>
            <li>Spam, phish, or send malware</li>
            <li>Scrape, copy, or republish our content</li>
            <li>Bypass safety layers or risk limits</li>
        </ul>
        <p>Violations may result in account suspension, termination, and legal action.</p>
    </section>

    <section class="policy" id="intellectual">
        <div class="section-num">10 · Intellectual property</div>
        <h2 class="display">Ownership of content.</h2>
        <p>All content on the Platform, including but not limited to:</p>
        <ul>
            <li>Trading algorithms and ML models</li>
            <li>Source code and architecture</li>
            <li>Brand name, logo, and design</li>
            <li>Documentation and educational content</li>
            <li>Mobile app and PWA</li>
        </ul>
        <p>is the exclusive property of Aurum Trade or its licensors, protected by Indian and international intellectual property laws.</p>
        <p>You receive a limited, non-exclusive, non-transferable license to use the Platform for personal trading purposes only. No other rights are granted.</p>
    </section>

    <section class="policy" id="disclaimers">
        <div class="section-num">11 · Disclaimers</div>
        <h2 class="display">Important risk disclosures.</h2>
        
        <div class="callout callout-danger">
            <strong>HIGH RISK WARNING:</strong> Trading XAUUSD involves substantial risk of loss and is not suitable for all investors. You could lose some or all of your invested capital.
        </div>
        
        <h3>No financial advice</h3>
        <p>Aurum Trade is NOT a SEBI-registered investment advisor. Nothing on the Platform constitutes:</p>
        <ul>
            <li>Personalized investment advice</li>
            <li>Solicitation to buy or sell securities</li>
            <li>Guaranteed returns or outcomes</li>
            <li>Tax or legal advice</li>
        </ul>
        
        <h3>Service availability</h3>
        <p>The Platform is provided "AS IS" without warranties. We do not guarantee:</p>
        <ul>
            <li>Uninterrupted access</li>
            <li>Error-free operation</li>
            <li>Specific trading results</li>
            <li>Compatibility with all devices</li>
            <li>Security against all threats</li>
        </ul>
        
        <h3>Third-party services</h3>
        <p>We rely on external providers (MT5 broker, banks, KYC services). We are not responsible for their performance or failures.</p>
    </section>

    <section class="policy" id="liability">
        <div class="section-num">12 · Limitation of liability</div>
        <h2 class="display">Our liability is limited.</h2>
        <p>To the maximum extent permitted by law, Aurum Trade shall NOT be liable for:</p>
        <ul>
            <li>Trading losses or missed opportunities</li>
            <li>Loss of profits, data, or business interruption</li>
            <li>Consequential, indirect, or punitive damages</li>
            <li>Third-party actions or failures</li>
            <li>Force majeure events (natural disasters, government actions)</li>
            <li>System outages or technical failures</li>
            <li>Decisions you make based on Platform information</li>
        </ul>
        <p>Our total aggregate liability shall not exceed the fees paid by you in the 12 months preceding the claim, or ₹50,000, whichever is lower.</p>
    </section>

    <section class="policy" id="indemnity">
        <div class="section-num">13 · Indemnification</div>
        <h2 class="display">You agree to protect us.</h2>
        <p>You agree to indemnify, defend, and hold harmless Aurum Trade, its directors, employees, and agents from any claims arising from:</p>
        <ul>
            <li>Your use of the Platform</li>
            <li>Your violation of these Terms</li>
            <li>Your violation of any third-party rights</li>
            <li>Your false or misleading information</li>
            <li>Tax obligations that are your responsibility</li>
        </ul>
        <p>This includes reasonable attorneys' fees and costs.</p>
    </section>

    <section class="policy" id="termination">
        <div class="section-num">14 · Termination</div>
        <h2 class="display">Ending the relationship.</h2>
        
        <h3>You may terminate</h3>
        <p>You may close your account at any time by:</p>
        <ul>
            <li>Withdrawing all funds</li>
            <li>Closing all open positions</li>
            <li>Emailing <a href="mailto:support@aurumtrade.io" class="inline-link">support@aurumtrade.io</a></li>
            <li>Completing the account closure form</li>
        </ul>
        
        <h3>We may terminate</h3>
        <p>We may suspend or terminate your access immediately, without notice, for:</p>
        <ul>
            <li>Violation of these Terms</li>
            <li>Fraudulent or illegal activity</li>
            <li>Failure to complete KYC</li>
            <li>Inactivity exceeding 12 months</li>
            <li>Regulatory or legal requirements</li>
            <li>Risk to platform integrity</li>
        </ul>
        
        <h3>Effect of termination</h3>
        <ul>
            <li>Your right to use the Platform ends immediately</li>
            <li>Remaining funds will be returned subject to verification</li>
            <li>Outstanding obligations survive termination</li>
            <li>We may retain data as legally required</li>
        </ul>
    </section>

    <section class="policy" id="disputes">
        <div class="section-num">15 · Dispute resolution</div>
        <h2 class="display">Resolving disagreements.</h2>
        
        <h3>Step 1 · Informal resolution</h3>
        <p>Contact us first at <a href="mailto:grievance@aurumtrade.io" class="inline-link">grievance@aurumtrade.io</a>. Most issues resolve within 7 days.</p>
        
        <h3>Step 2 · Mediation</h3>
        <p>If informal resolution fails, we agree to attempt mediation through a mutually agreed mediator in Patna, Bihar.</p>
        
        <h3>Step 3 · Arbitration</h3>
        <p>Unresolved disputes shall be settled by arbitration:</p>
        <ul>
            <li>Sole arbitrator appointed by mutual agreement</li>
            <li>Conducted in English and/or Hindi</li>
            <li>Seat: Patna, Bihar, India</li>
            <li>Arbitration and Conciliation Act, 1996 applies</li>
            <li>Award is final and binding</li>
        </ul>
        
        <h3>Class action waiver</h3>
        <p>You agree to resolve disputes individually. No class actions, collective arbitrations, or representative proceedings.</p>
    </section>

    <section class="policy" id="governing-law">
        <div class="section-num">16 · Governing law</div>
        <h2 class="display">Legal framework.</h2>
        <p>These Terms are governed by the laws of <strong>India</strong>, without regard to conflict of law principles.</p>
        <p>Subject to the arbitration clause, courts in <strong>Patna, Bihar</strong> shall have exclusive jurisdiction over any matter arising from these Terms.</p>
        <p>Applicable Indian laws include but are not limited to:</p>
        <ul>
            <li>Indian Contract Act, 1872</li>
            <li>Information Technology Act, 2000</li>
            <li>Digital Personal Data Protection Act, 2023</li>
            <li>Income Tax Act, 1961</li>
            <li>Prevention of Money Laundering Act, 2002</li>
            <li>Consumer Protection Act, 2019</li>
        </ul>
    </section>

    <section class="policy" id="changes">
        <div class="section-num">17 · Changes to terms</div>
        <h2 class="display">When we update this document.</h2>
        <p>We may modify these Terms from time to time. When we do:</p>
        <ul>
            <li>The "Last updated" date will be revised</li>
            <li>Material changes will be communicated via email (30 days notice)</li>
            <li>A notice will appear on the Platform</li>
            <li>Continued use after changes constitutes acceptance</li>
        </ul>
        <p>If you do not agree to changes, you must stop using the Platform and may close your account.</p>
    </section>

    <section class="policy" id="contact">
        <div class="section-num">18 · Contact us</div>
        <h2 class="display">Get in touch.</h2>
        <div class="contact-box">
            <h3>Aurum Trade</h3>
            <ul class="contact-list">
                <li><strong>Support</strong> <a href="mailto:support@aurumtrade.io" class="inline-link">support@aurumtrade.io</a></li>
                <li><strong>Legal</strong> <a href="mailto:legal@aurumtrade.io" class="inline-link">legal@aurumtrade.io</a></li>
                <li><strong>Grievance</strong> <a href="mailto:grievance@aurumtrade.io" class="inline-link">grievance@aurumtrade.io</a></li>
                <li><strong>Website</strong> <a href="https://aurumtrade.io" class="inline-link">aurumtrade.io</a></li>
                <li><strong>Hours</strong> Monday–Friday, 10 AM–6 PM IST</li>
            </ul>
        </div>
    </section>

</main>

<footer class="page-footer">
    <div>© {{ date('Y') }} Aurum Trade · All rights reserved.</div>
    <div>
        <a href="/">Home</a> · 
        <a href="/terms">Terms</a> · 
        <a href="/privacy">Privacy</a> · 
        <a href="/disclaimer">Disclaimer</a>
    </div>
</footer>

@endsection
