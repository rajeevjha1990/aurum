@extends('layouts.public')

@section('title', 'Privacy Policy · Aurum Trade')
@section('description', 'How Aurum Trade collects, uses, and protects your personal information. DPDP Act 2023 compliant.')

@push('head')
<style>
    :root {
        --gold: #D4A95B;
        --gold-bright: #E8BC68;
        --gold-dim: rgba(212, 169, 91, 0.12);
        --gold-line: rgba(212, 169, 91, 0.25);
        --bg: #0a0a0c;
        --bg-elev0: #101012;
        --bg-elev1: #16161a;
        --bg-card: #131316;
        --border-soft: rgba(255, 255, 255, 0.05);
        --border-mid: rgba(255, 255, 255, 0.10);
        --text-primary: #F5F5F7;
        --text-secondary: #B8B8C0;
        --text-muted: #707078;
        --buy: #5DCAA5;
        --warn: #FFA947;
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
    
    /* Header */
    .header {
        position: sticky; top: 0; z-index: 100;
        background: rgba(10,10,12,0.92); backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-bottom: 1px solid var(--border-soft);
        padding: 16px 0;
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
    
    /* Hero */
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
    .label::before { content: ''; width: 28px; height: 1px; background: var(--gold); }
    .label::after { content: ''; width: 28px; height: 1px; background: var(--gold); }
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
    
    /* Content */
    .content {
        max-width: 760px; margin: 0 auto; padding: 40px 32px 100px;
        position: relative; z-index: 1;
    }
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
    .toc li {
        counter-increment: section; font-size: 13px;
        padding-left: 28px; position: relative;
    }
    .toc li::before {
        content: counter(section, decimal-leading-zero);
        position: absolute; left: 0; color: var(--gold);
        font-family: 'JetBrains Mono', monospace; font-size: 11px;
        font-weight: 600;
    }
    .toc a {
        color: var(--text-secondary); text-decoration: none;
        transition: color 0.15s;
    }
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
        letter-spacing: -0.015em;
    }
    h3 {
        font-size: 16px; font-weight: 700; color: var(--text-primary);
        margin-top: 24px; margin-bottom: 8px;
    }
    p { font-size: 15px; color: var(--text-secondary); margin-bottom: 14px; }
    p strong { color: var(--text-primary); font-weight: 600; }
    ul { margin: 12px 0 16px 0; padding-left: 0; list-style: none; }
    ul li {
        font-size: 14px; color: var(--text-secondary);
        padding-left: 20px; position: relative; margin-bottom: 8px; line-height: 1.65;
    }
    ul li::before {
        content: '◆'; position: absolute; left: 0; top: 2px;
        color: var(--gold); font-size: 8px;
    }
    ul li strong { color: var(--text-primary); font-weight: 600; }
    a.inline-link {
        color: var(--gold); text-decoration: none;
        border-bottom: 1px solid var(--gold-line);
        transition: border-color 0.2s;
    }
    a.inline-link:hover { border-bottom-color: var(--gold); }
    
    /* Callouts */
    .callout {
        background: var(--bg-card); border-left: 3px solid var(--gold);
        border-radius: 8px; padding: 18px 22px; margin: 20px 0;
        font-size: 13px; color: var(--text-secondary); line-height: 1.65;
    }
    .callout strong { color: var(--gold); font-weight: 600; }
    .callout-warn { border-left-color: var(--warn); }
    .callout-warn strong { color: var(--warn); }
    
    /* Definition table */
    .defs {
        background: var(--bg-card); border: 1px solid var(--border-soft);
        border-radius: 10px; overflow: hidden; margin: 20px 0;
    }
    .defs-row {
        display: grid; grid-template-columns: 200px 1fr;
        padding: 14px 20px; border-bottom: 1px solid var(--border-soft);
        font-size: 13px;
    }
    .defs-row:last-child { border-bottom: none; }
    .defs-term {
        font-family: 'JetBrains Mono', monospace; font-size: 12px;
        color: var(--gold); font-weight: 600;
    }
    .defs-meaning { color: var(--text-secondary); }
    
    /* Contact box */
    .contact-box {
        background: linear-gradient(135deg, var(--gold-dim) 0%, var(--bg-card) 70%);
        border: 1px solid var(--gold-line); border-radius: 12px;
        padding: 28px 32px; margin: 40px 0;
    }
    .contact-box h3 { color: var(--gold); margin-top: 0; font-size: 18px; }
    .contact-box p { font-size: 14px; }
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
    
    /* Footer */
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
        <a href="{{ route('landing') }}" class="logo">
            <span class="logo-symbol">Au</span>
            <span class="logo-text">AURUM</span>
        </a>
        <a href="{{ route('landing') }}" class="back-link">← Back to home</a>
    </div>
</header>

<section class="hero">
    <div class="label">Legal</div>
    <h1 class="display">Privacy <em>Policy</em></h1>
    <p style="font-size: 16px; color: var(--text-secondary); max-width: 540px; margin: 16px auto 0;">
        How Aurum Trade collects, uses, stores, and protects your personal information.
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
            <li><a href="#introduction">Introduction</a></li>
            <li><a href="#data-collected">Data we collect</a></li>
            <li><a href="#how-we-use">How we use data</a></li>
            <li><a href="#legal-basis">Legal basis (DPDP Act)</a></li>
            <li><a href="#sharing">Sharing & disclosure</a></li>
            <li><a href="#cookies">Cookies & tracking</a></li>
            <li><a href="#security">Security measures</a></li>
            <li><a href="#retention">Data retention</a></li>
            <li><a href="#your-rights">Your rights</a></li>
            <li><a href="#children">Minors</a></li>
            <li><a href="#international">International transfers</a></li>
            <li><a href="#changes">Changes to this policy</a></li>
            <li><a href="#grievance">Grievance officer</a></li>
            <li><a href="#contact">Contact us</a></li>
        </ol>
    </div>

    <section class="policy" id="introduction">
        <div class="section-num">01 · Introduction</div>
        <h2 class="display">Who we are.</h2>
        <p>
            <strong>Aurum Trade</strong> ("Aurum", "we", "us", "our") operates an algorithmic gold trading platform accessible at <a href="https://aurumtrade.io" class="inline-link">aurumtrade.io</a>. We are committed to protecting your privacy and being transparent about how we handle your personal information.
        </p>
        <p>
            This Privacy Policy explains what data we collect, why we collect it, how we use it, and what rights you have. It applies to all visitors, registered users, agents, employees, and anyone who interacts with our services.
        </p>
        <div class="callout">
            <strong>In plain language:</strong> We collect only what we need to run the platform, never sell your data, and give you full control over what we have. Indian law (DPDP Act 2023) requires this — we follow it.
        </div>
    </section>

    <section class="policy" id="data-collected">
        <div class="section-num">02 · Data we collect</div>
        <h2 class="display">What information we gather.</h2>
        
        <h3>Information you provide directly</h3>
        <ul>
            <li><strong>Access request:</strong> Name, email address, optional message when you request access</li>
            <li><strong>Account registration (when launched):</strong> Full name, email, phone, address, date of birth</li>
            <li><strong>KYC documents (when launched):</strong> PAN card, Aadhaar (last 4 digits only), bank account details, selfie for liveness verification</li>
            <li><strong>Profile data:</strong> Trading preferences, risk tolerance, communication preferences</li>
            <li><strong>Support communications:</strong> Messages, complaints, grievance details</li>
        </ul>

        <h3>Information collected automatically</h3>
        <ul>
            <li><strong>Technical data:</strong> IP address, browser type, device information, operating system</li>
            <li><strong>Usage data:</strong> Pages visited, time spent, actions taken on the platform</li>
            <li><strong>Cookies:</strong> Session identifiers, preferences (see Section 6)</li>
            <li><strong>Marketing data:</strong> UTM parameters (source, medium, campaign) if you arrived via a referral link</li>
        </ul>

        <h3>Information from third parties</h3>
        <ul>
            <li><strong>Payment partners:</strong> Transaction confirmations from UPI, bank transfers</li>
            <li><strong>KYC verification services:</strong> Identity validation results from authorized providers</li>
            <li><strong>Public records:</strong> PAN validation through Income Tax Department APIs</li>
        </ul>
    </section>

    <section class="policy" id="how-we-use">
        <div class="section-num">03 · How we use data</div>
        <h2 class="display">Why we need your information.</h2>
        <p>We process personal data only for specific, legitimate purposes:</p>
        <ul>
            <li><strong>Service delivery:</strong> Running your account, executing trades, processing deposits and withdrawals</li>
            <li><strong>Identity verification:</strong> KYC/AML compliance as required by Indian financial regulations</li>
            <li><strong>Tax compliance:</strong> Section 115BBH, 194S, 194H, 194J calculations and TDS deduction</li>
            <li><strong>Communication:</strong> Trade alerts, account notifications, important platform updates</li>
            <li><strong>Customer support:</strong> Resolving issues, answering questions, handling grievances</li>
            <li><strong>Fraud prevention:</strong> Detecting suspicious patterns, protecting your account</li>
            <li><strong>Legal compliance:</strong> Responding to lawful requests from authorities</li>
            <li><strong>Analytics:</strong> Improving platform performance and user experience (anonymized)</li>
        </ul>
        
        <div class="callout">
            <strong>We do NOT:</strong> Sell your data to third parties · Share your trading strategies with anyone · Use your data for advertising · Process sensitive data without explicit consent.
        </div>
    </section>

    <section class="policy" id="legal-basis">
        <div class="section-num">04 · Legal basis</div>
        <h2 class="display">Why we're allowed to process your data.</h2>
        <p>Under the <strong>Digital Personal Data Protection Act, 2023 (DPDP Act)</strong>, we process data on these legal grounds:</p>
        
        <div class="defs">
            <div class="defs-row">
                <div class="defs-term">CONSENT</div>
                <div class="defs-meaning">Marketing communications, optional features, cookies</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">CONTRACT</div>
                <div class="defs-meaning">Account services, transactions, support</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">LEGAL OBLIGATION</div>
                <div class="defs-meaning">KYC, tax reporting, regulatory compliance</div>
            </div>
            <div class="defs-row">
                <div class="defs-term">LEGITIMATE INTEREST</div>
                <div class="defs-meaning">Fraud prevention, security, service improvement</div>
            </div>
        </div>
        
        <p>You may withdraw consent at any time for data processed under consent. Other bases may require account closure.</p>
    </section>

    <section class="policy" id="sharing">
        <div class="section-num">05 · Sharing & disclosure</div>
        <h2 class="display">Who we share data with.</h2>
        <p>We share your data only with these categories of third parties, under strict confidentiality:</p>
        <ul>
            <li><strong>Service providers:</strong> Hosting (Hostinger), email delivery, SMS gateway, payment processors — bound by data protection agreements</li>
            <li><strong>KYC verification providers:</strong> Licensed identity verification services for compliance</li>
            <li><strong>Government authorities:</strong> When legally compelled (court orders, regulatory requests, tax authorities)</li>
            <li><strong>Auditors:</strong> Accounting firms for financial audits, under confidentiality agreements</li>
            <li><strong>Banking partners:</strong> For deposit/withdrawal processing only</li>
            <li><strong>Trading broker:</strong> MT5 broker for trade execution (only aggregated pool data, not individual)</li>
        </ul>
        <div class="callout">
            <strong>We never sell, rent, or trade your personal data to advertisers or marketers.</strong> Period.
        </div>
    </section>

    <section class="policy" id="cookies">
        <div class="section-num">06 · Cookies & tracking</div>
        <h2 class="display">How we use cookies.</h2>
        <p>We use the following types of cookies:</p>
        <ul>
            <li><strong>Essential cookies:</strong> Required for login, session management, security (cannot be disabled)</li>
            <li><strong>Functional cookies:</strong> Remember preferences like language, theme</li>
            <li><strong>Analytics cookies:</strong> Anonymized usage statistics via Google Analytics or Plausible (optional)</li>
            <li><strong>Security cookies:</strong> CSRF tokens, fraud detection</li>
        </ul>
        <p>You can manage cookies through your browser settings. Disabling essential cookies may break core functionality.</p>
    </section>

    <section class="policy" id="security">
        <div class="section-num">07 · Security measures</div>
        <h2 class="display">How we protect your data.</h2>
        <p>We implement multiple layers of security:</p>
        <ul>
            <li><strong>Encryption in transit:</strong> All data sent to/from our servers uses TLS 1.3 (HTTPS)</li>
            <li><strong>Encryption at rest:</strong> Sensitive fields (bank details, PAN) encrypted in the database</li>
            <li><strong>Password security:</strong> Passwords hashed with bcrypt (industry standard)</li>
            <li><strong>Access controls:</strong> Role-based permissions, audit logging of admin actions</li>
            <li><strong>Two-factor authentication:</strong> Available for all users, mandatory for admins</li>
            <li><strong>Rate limiting:</strong> Protection against brute force attacks</li>
            <li><strong>Regular backups:</strong> Daily encrypted backups, tested recovery procedures</li>
            <li><strong>Server security:</strong> Hosted on Hostinger India (Mumbai) with SOC 2 compliance</li>
        </ul>
        <div class="callout callout-warn">
            <strong>No system is 100% secure.</strong> If we discover a data breach, we will notify affected users within 72 hours as required by the DPDP Act.
        </div>
    </section>

    <section class="policy" id="retention">
        <div class="section-num">08 · Data retention</div>
        <h2 class="display">How long we keep your data.</h2>
        <p>We retain data only as long as necessary:</p>
        <ul>
            <li><strong>Access requests:</strong> 2 years from submission</li>
            <li><strong>Active account data:</strong> Duration of your relationship with us</li>
            <li><strong>Transaction records:</strong> 8 years (Income Tax Act requirement)</li>
            <li><strong>KYC documents:</strong> 5 years after account closure (PMLA requirement)</li>
            <li><strong>Communications:</strong> 3 years after last interaction</li>
            <li><strong>Marketing data:</strong> Until you unsubscribe</li>
            <li><strong>Backups:</strong> 90 days rolling, then permanently deleted</li>
        </ul>
        <p>After retention periods expire, data is permanently deleted or anonymized.</p>
    </section>

    <section class="policy" id="your-rights">
        <div class="section-num">09 · Your rights</div>
        <h2 class="display">What you can ask us to do.</h2>
        <p>Under the DPDP Act, 2023, you have the following rights:</p>
        <ul>
            <li><strong>Right to access:</strong> Get a copy of your personal data we hold</li>
            <li><strong>Right to correction:</strong> Fix inaccurate or incomplete information</li>
            <li><strong>Right to erasure:</strong> Request deletion (subject to legal retention requirements)</li>
            <li><strong>Right to withdraw consent:</strong> Stop processing based on consent</li>
            <li><strong>Right to portability:</strong> Receive your data in machine-readable format</li>
            <li><strong>Right to grievance redressal:</strong> Lodge complaints with our grievance officer (see Section 13)</li>
            <li><strong>Right to nominate:</strong> Designate someone to act on your behalf if you become incapacitated</li>
        </ul>
        <p>To exercise any of these rights, email <a href="mailto:privacy@aurumtrade.io" class="inline-link">privacy@aurumtrade.io</a>. We will respond within 30 days.</p>
    </section>

    <section class="policy" id="children">
        <div class="section-num">10 · Minors</div>
        <h2 class="display">Age restrictions.</h2>
        <p>Aurum Trade services are <strong>not available to anyone under 18 years of age</strong>. We do not knowingly collect personal data from minors. If we discover that a minor has registered, we will:</p>
        <ul>
            <li>Immediately suspend the account</li>
            <li>Delete all personal data within 30 days</li>
            <li>Return any deposited funds to the verified source</li>
        </ul>
        <p>Parents/guardians who suspect their child has registered should contact us immediately.</p>
    </section>

    <section class="policy" id="international">
        <div class="section-num">11 · International transfers</div>
        <h2 class="display">Where your data lives.</h2>
        <p>Your data is primarily stored on servers located in <strong>Mumbai, India</strong>. We do not transfer personal data outside India except in these limited cases:</p>
        <ul>
            <li><strong>Email delivery:</strong> Email service providers may process data internationally</li>
            <li><strong>Analytics services:</strong> Anonymized usage data may be processed by service providers in the EU or USA</li>
            <li><strong>Cloud backups:</strong> Encrypted backups may be stored in geographically distributed locations for disaster recovery</li>
        </ul>
        <p>All international transfers comply with DPDP Act requirements and use Standard Contractual Clauses where applicable.</p>
    </section>

    <section class="policy" id="changes">
        <div class="section-num">12 · Changes to this policy</div>
        <h2 class="display">When we update this document.</h2>
        <p>We may update this Privacy Policy from time to time to reflect:</p>
        <ul>
            <li>Changes in our services or features</li>
            <li>New legal or regulatory requirements</li>
            <li>Improved security or privacy practices</li>
            <li>User feedback and clarifications</li>
        </ul>
        <p>When we make material changes, we will:</p>
        <ul>
            <li>Update the "Last updated" date at the top</li>
            <li>Notify registered users via email at least 30 days before changes take effect</li>
            <li>Highlight changes in a notice on our platform</li>
        </ul>
        <p>Continued use of Aurum Trade after the effective date constitutes acceptance of the updated policy.</p>
    </section>

    <section class="policy" id="grievance">
        <div class="section-num">13 · Grievance officer</div>
        <h2 class="display">If you're not satisfied.</h2>
        <p>As required by the DPDP Act, we have appointed a Grievance Officer to address privacy concerns:</p>
        <div class="contact-box">
            <h3>Grievance Officer</h3>
            <ul class="contact-list">
                <li><strong>Email</strong> <a href="mailto:grievance@aurumtrade.io" class="inline-link">grievance@aurumtrade.io</a></li>
                <li><strong>Response</strong> Within 48 hours of receipt</li>
                <li><strong>Resolution</strong> Within 7 working days for standard issues</li>
                <li><strong>Escalation</strong> Complex matters within 30 days</li>
            </ul>
        </div>
        <p>If you are unsatisfied with our response, you may approach the <strong>Data Protection Board of India</strong> for further redressal.</p>
    </section>

    <section class="policy" id="contact">
        <div class="section-num">14 · Contact us</div>
        <h2 class="display">Get in touch.</h2>
        <p>For any privacy-related questions, concerns, or requests:</p>
        <div class="contact-box">
            <h3>Aurum Trade</h3>
            <ul class="contact-list">
                <li><strong>General</strong> <a href="mailto:hello@aurumtrade.io" class="inline-link">hello@aurumtrade.io</a></li>
                <li><strong>Privacy</strong> <a href="mailto:privacy@aurumtrade.io" class="inline-link">privacy@aurumtrade.io</a></li>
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
        <a href="{{ route('landing') }}">Home</a> · 
        <a href="#">Terms</a> · 
        <a href="{{ route('legal.privacy') }}">Privacy</a>
    </div>
</footer>

@endsection
