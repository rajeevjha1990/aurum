@extends('layouts.public')

@section('title', 'Risk Disclaimer · Aurum Trade')
@section('description', 'Risk disclosures for trading on Aurum Trade platform.')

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
        background: radial-gradient(circle at 20% 5%, rgba(226, 116, 116, 0.04) 0%, transparent 40%),
                    radial-gradient(circle at 80% 95%, rgba(212, 169, 91, 0.03) 0%, transparent 40%);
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
        font-size: 11px; font-weight: 600; color: var(--warn);
        letter-spacing: 0.18em; text-transform: uppercase; margin-bottom: 20px;
    }
    .label::before, .label::after { content: ''; width: 28px; height: 1px; background: var(--warn); }
    .hero h1 {
        font-size: 56px; font-family: 'Cormorant Garamond', serif;
        font-weight: 500; line-height: 1.05; margin-bottom: 16px;
    }
    .hero h1 em { font-style: italic; color: var(--warn); }
    .hero .meta {
        font-size: 14px; color: var(--text-muted); margin-top: 24px;
        display: flex; justify-content: center; gap: 24px; flex-wrap: wrap;
    }
    .hero .meta strong { color: var(--text-secondary); font-weight: 600; }
    
    .content { max-width: 760px; margin: 0 auto; padding: 40px 32px 100px; position: relative; z-index: 1; }
    
    /* Big warning at top */
    .warning-banner {
        background: linear-gradient(135deg, rgba(226, 116, 116, 0.15) 0%, rgba(255, 159, 64, 0.05) 100%);
        border: 1px solid rgba(226, 116, 116, 0.3);
        border-left: 4px solid var(--sell);
        border-radius: 12px;
        padding: 28px 32px; margin-bottom: 56px;
    }
    .warning-banner h2 {
        color: var(--sell); font-family: 'Manrope', sans-serif;
        font-size: 14px; font-weight: 800; letter-spacing: 0.1em;
        text-transform: uppercase; margin-bottom: 12px;
    }
    .warning-banner h2::before { content: '⚠ '; }
    .warning-banner p {
        font-size: 16px; color: var(--text-primary); margin-bottom: 0;
        line-height: 1.7;
    }
    
    section.policy {
        margin-bottom: 48px; padding-top: 40px;
        border-top: 1px solid var(--border-soft);
    }
    section.policy:first-of-type { border-top: none; padding-top: 0; }
    
    .section-num {
        font-family: 'JetBrains Mono', monospace; font-size: 11px;
        color: var(--warn); font-weight: 700; letter-spacing: 0.1em;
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
    ul li::before { content: '◆'; position: absolute; left: 0; top: 2px; color: var(--warn); font-size: 8px; }
    ul li strong { color: var(--text-primary); font-weight: 600; }
    a.inline-link {
        color: var(--gold); text-decoration: none;
        border-bottom: 1px solid var(--gold-line); transition: border-color 0.2s;
    }
    a.inline-link:hover { border-bottom-color: var(--gold); }
    
    .callout {
        background: var(--bg-card); border-left: 3px solid var(--warn);
        border-radius: 8px; padding: 18px 22px; margin: 20px 0;
        font-size: 13px; color: var(--text-secondary); line-height: 1.65;
    }
    .callout strong { color: var(--warn); font-weight: 600; }
    .callout-danger { border-left-color: var(--sell); background: rgba(226, 116, 116, 0.05); }
    .callout-danger strong { color: var(--sell); }
    .callout-info { border-left-color: var(--gold); }
    .callout-info strong { color: var(--gold); }
    
    .risk-grid {
        display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin: 24px 0;
    }
    .risk-card {
        background: var(--bg-card); border: 1px solid var(--border-soft);
        border-radius: 10px; padding: 20px;
    }
    .risk-icon {
        font-family: 'JetBrains Mono', monospace; font-size: 18px;
        color: var(--warn); font-weight: 700; margin-bottom: 8px;
    }
    .risk-card h4 {
        font-size: 14px; font-weight: 700; margin-bottom: 6px; color: var(--text-primary);
    }
    .risk-card p {
        font-size: 13px; color: var(--text-muted); line-height: 1.6; margin: 0;
    }
    
    .acknowledge-box {
        background: linear-gradient(135deg, rgba(255, 159, 64, 0.08) 0%, var(--bg-card) 70%);
        border: 1px solid rgba(255, 159, 64, 0.3); border-radius: 12px;
        padding: 28px 32px; margin: 40px 0; text-align: center;
    }
    .acknowledge-box h3 { color: var(--warn); margin-top: 0; font-size: 16px; }
    .acknowledge-box p { font-size: 14px; }
    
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
        .risk-grid { grid-template-columns: 1fr; }
        .content { padding: 24px 20px 60px; }
        .hero { padding: 60px 20px 40px; }
        .warning-banner { padding: 20px 24px; }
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
    <div class="label">Legal · Important</div>
    <h1 class="display">Risk <em>Disclaimer</em></h1>
    <p style="font-size: 16px; color: var(--text-secondary); max-width: 580px; margin: 16px auto 0;">
        Critical risk information you must read and understand before trading on Aurum Trade.
    </p>
    <div class="meta">
        <span><strong>Last updated:</strong> 15 May 2026</span>
        <span><strong>Mandatory reading</strong></span>
    </div>
</section>

<main class="content">

    <div class="warning-banner">
        <h2>HIGH RISK · READ CAREFULLY</h2>
        <p>
            Trading XAUUSD (gold) involves <strong>substantial risk of loss</strong> and is not suitable for all investors. 
            You could lose <strong>some or all</strong> of your invested capital. 
            Past performance does not guarantee future results. 
            Only trade with money you can afford to lose entirely.
        </p>
    </div>

    <section class="policy">
        <div class="section-num">01 · No investment advice</div>
        <h2 class="display">We are not your financial advisor.</h2>
        <p><strong>Aurum Trade is NOT a SEBI-registered investment advisor.</strong> Nothing on our Platform constitutes:</p>
        <ul>
            <li>Personalized investment advice or recommendations</li>
            <li>Solicitation to buy or sell any security or asset</li>
            <li>Guaranteed returns or specific outcomes</li>
            <li>Tax, legal, or financial planning advice</li>
            <li>An endorsement of any trading strategy</li>
        </ul>
        <p>All trading decisions and their consequences are <strong>your sole responsibility</strong>. Before trading, consult with qualified professionals:</p>
        <ul>
            <li>SEBI-registered investment advisor for investment decisions</li>
            <li>Chartered Accountant for tax implications</li>
            <li>Lawyer for legal questions</li>
        </ul>
    </section>

    <section class="policy">
        <div class="section-num">02 · Trading risks</div>
        <h2 class="display">What can go wrong.</h2>
        
        <div class="risk-grid">
            <div class="risk-card">
                <div class="risk-icon">[01]</div>
                <h4>Market volatility</h4>
                <p>Gold prices can move sharply in minutes. Sudden moves can trigger stop losses and create losses faster than you can react.</p>
            </div>
            <div class="risk-card">
                <div class="risk-icon">[02]</div>
                <h4>Leverage risk</h4>
                <p>MT5 broker leverage amplifies both gains AND losses. A 1% market move with 100:1 leverage = 100% account impact.</p>
            </div>
            <div class="risk-card">
                <div class="risk-icon">[03]</div>
                <h4>Slippage</h4>
                <p>Actual execution prices may differ from intended prices during volatility. Stop losses may not execute at exact levels.</p>
            </div>
            <div class="risk-card">
                <div class="risk-icon">[04]</div>
                <h4>Gap risk</h4>
                <p>Weekend or news gaps can open prices far from your stop loss, causing larger losses than expected.</p>
            </div>
            <div class="risk-card">
                <div class="risk-icon">[05]</div>
                <h4>Algorithm risk</h4>
                <p>ML algorithms can fail in unprecedented market conditions. Past 62%+ win rate doesn't guarantee future performance.</p>
            </div>
            <div class="risk-card">
                <div class="risk-icon">[06]</div>
                <h4>Technical risk</h4>
                <p>Platform outages, internet failures, or broker issues can prevent trade execution at critical moments.</p>
            </div>
            <div class="risk-card">
                <div class="risk-icon">[07]</div>
                <h4>Pool concentration</h4>
                <p>Your funds share a master MT5 account. Broker insolvency or account issues affect all pool members proportionally.</p>
            </div>
            <div class="risk-card">
                <div class="risk-icon">[08]</div>
                <h4>Liquidity risk</h4>
                <p>Withdrawal requests may be delayed during high volatility, system maintenance, or compliance reviews.</p>
            </div>
        </div>
    </section>

    <section class="policy">
        <div class="section-num">03 · No guaranteed returns</div>
        <h2 class="display">Profits are NOT guaranteed.</h2>
        <div class="callout callout-danger">
            <strong>WARNING:</strong> Any claims of guaranteed returns, "risk-free" trading, or specific profit targets are misleading and should be ignored.
        </div>
        <p>The reality of algorithmic trading:</p>
        <ul>
            <li><strong>Win rates fluctuate:</strong> Our target 57–65% win rate is historical, not guaranteed</li>
            <li><strong>Drawdowns happen:</strong> Even profitable strategies experience losing streaks</li>
            <li><strong>Markets change:</strong> What worked yesterday may not work tomorrow</li>
            <li><strong>Black swan events:</strong> Unprecedented events can destroy years of gains in days</li>
            <li><strong>Past ≠ future:</strong> Backtest results never perfectly predict live trading</li>
        </ul>
        <p>If something sounds too good to be true, it is. <strong>There are no shortcuts in trading.</strong></p>
    </section>

    <section class="policy">
        <div class="section-num">04 · Loss potential</div>
        <h2 class="display">You could lose everything.</h2>
        <p>While we implement 8 safety layers to limit losses, in extreme scenarios you could lose:</p>
        <ul>
            <li><strong>Daily drawdown breach:</strong> Up to 5% of pool capital in a single day</li>
            <li><strong>Cascading losses:</strong> Multiple bad trades before safety triggers activate</li>
            <li><strong>Black swan events:</strong> 20-50% in extreme scenarios (rare but possible)</li>
            <li><strong>Broker failure:</strong> Loss of funds if MT5 broker becomes insolvent</li>
            <li><strong>Catastrophic events:</strong> Complete loss in worst-case scenarios</li>
        </ul>
        <div class="callout callout-danger">
            <strong>Golden rule:</strong> Never trade with money you cannot afford to lose entirely. This includes rent, school fees, medical funds, or emergency savings.
        </div>
    </section>

    <section class="policy">
        <div class="section-num">05 · Tax responsibility</div>
        <h2 class="display">Tax obligations are yours.</h2>
        <p>Under Indian tax law, you are responsible for:</p>
        <ul>
            <li><strong>Section 115BBH:</strong> 30% + 4% cess on net VDA gains (annual filing)</li>
            <li><strong>No loss offset:</strong> VDA losses cannot be set off against other income</li>
            <li><strong>Tracking transactions:</strong> Maintain records for ITR-2 filing</li>
            <li><strong>TDS reconciliation:</strong> Match Form 26AS with Aurum statements</li>
            <li><strong>Advance tax:</strong> Pay quarterly if liability exceeds ₹10,000</li>
        </ul>
        <p>We provide reports but <strong>filing is your responsibility</strong>. Penalties for non-compliance can be severe.</p>
        <div class="callout callout-info">
            <strong>Recommendation:</strong> Engage a CA familiar with crypto/VDA taxation. The 30% rate plus surcharges and cess make this not optional.
        </div>
    </section>

    <section class="policy">
        <div class="section-num">06 · Regulatory uncertainty</div>
        <h2 class="display">Laws may change.</h2>
        <p>India's regulatory landscape for Virtual Digital Assets is evolving:</p>
        <ul>
            <li><strong>SEBI regulations:</strong> May classify certain activities as regulated</li>
            <li><strong>RBI directives:</strong> Banking access to crypto-related businesses can change</li>
            <li><strong>Cryptocurrency Bill:</strong> Pending legislation may impose new restrictions</li>
            <li><strong>Tax rules:</strong> Rates and treatment can be modified</li>
            <li><strong>KYC requirements:</strong> May become stricter over time</li>
        </ul>
        <p>We comply with all applicable laws, but cannot predict future regulatory changes. Such changes may affect:</p>
        <ul>
            <li>Your ability to use the Platform</li>
            <li>Withdrawal and deposit processes</li>
            <li>Tax obligations</li>
            <li>Service availability in certain regions</li>
        </ul>
    </section>

    <section class="policy">
        <div class="section-num">07 · Suitability self-assessment</div>
        <h2 class="display">Is this suitable for you?</h2>
        <p>Before trading, honestly answer:</p>
        <ul>
            <li>Can I afford to lose 100% of my invested capital without affecting my lifestyle?</li>
            <li>Do I understand how algorithmic trading works?</li>
            <li>Do I understand leverage and margin requirements?</li>
            <li>Have I traded before, or am I a beginner?</li>
            <li>Am I emotionally prepared for drawdowns and losses?</li>
            <li>Do I have time to monitor my account regularly?</li>
            <li>Am I trading for the right reasons (not desperation)?</li>
        </ul>
        <div class="callout callout-warn">
            <strong>If you answered "no" to any of these,</strong> trading on Aurum Trade may not be suitable for you. Consider safer investment alternatives first.
        </div>
    </section>

    <section class="policy">
        <div class="section-num">08 · No solicitation</div>
        <h2 class="display">We don't push you to trade.</h2>
        <p>Aurum Trade does not:</p>
        <ul>
            <li>Send unsolicited trading recommendations</li>
            <li>Pressure users to deposit more funds</li>
            <li>Promise quick riches or guaranteed profits</li>
            <li>Use high-pressure sales tactics</li>
            <li>Hide risks or downsides</li>
            <li>Encourage borrowing to trade</li>
        </ul>
        <p>If anyone claiming to represent Aurum Trade does any of the above, <strong>report them immediately</strong> to <a href="mailto:grievance@aurumtrade.io" class="inline-link">grievance@aurumtrade.io</a>.</p>
    </section>

    <section class="policy">
        <div class="section-num">09 · Third-party risk</div>
        <h2 class="display">External dependencies.</h2>
        <p>Aurum Trade relies on third parties whose failures may affect you:</p>
        <ul>
            <li><strong>MT5 broker:</strong> Trade execution, fund custody</li>
            <li><strong>Banks:</strong> Deposits and withdrawals</li>
            <li><strong>Payment processors:</strong> UPI and bank transfers</li>
            <li><strong>KYC services:</strong> Identity verification</li>
            <li><strong>Hosting providers:</strong> Platform availability</li>
            <li><strong>Internet providers:</strong> Connectivity</li>
        </ul>
        <p>We carefully select partners but cannot guarantee their performance. Failures by these parties may impact your trading.</p>
    </section>

    <section class="policy">
        <div class="section-num">10 · Acknowledgment</div>
        <h2 class="display">By using Aurum Trade, you confirm:</h2>
        <ul>
            <li>You have read and understood this Risk Disclaimer</li>
            <li>You understand trading involves substantial risk</li>
            <li>You can afford to lose your invested capital</li>
            <li>You are NOT relying on Aurum Trade for investment advice</li>
            <li>You will consult qualified professionals as needed</li>
            <li>You are responsible for tax compliance</li>
            <li>You accept all consequences of your trading decisions</li>
            <li>You will not hold Aurum Trade liable for losses</li>
        </ul>
        
        <div class="acknowledge-box">
            <h3>If you do not agree with the above</h3>
            <p>Please <strong>do not use Aurum Trade</strong>. Close your account and seek safer investment options that match your risk tolerance.</p>
        </div>
    </section>

    <section class="policy">
        <div class="section-num">11 · Need help?</div>
        <h2 class="display">Where to learn more.</h2>
        <p>If you're new to trading or have questions:</p>
        <ul>
            <li><strong>Read:</strong> Books on risk management and algorithmic trading</li>
            <li><strong>Practice:</strong> Demo accounts before real money</li>
            <li><strong>Consult:</strong> SEBI-registered advisors for personalized guidance</li>
            <li><strong>Learn:</strong> SEBI Investor Education portal (investor.sebi.gov.in)</li>
            <li><strong>Contact us:</strong> <a href="mailto:support@aurumtrade.io" class="inline-link">support@aurumtrade.io</a> for platform-specific questions</li>
        </ul>
        <p>If you are in financial distress, please reach out to:</p>
        <ul>
            <li><strong>iCall (helpline):</strong> 9152987821</li>
            <li><strong>NIMHANS Helpline:</strong> 080-46110007</li>
            <li><strong>Vandrevala Foundation:</strong> 1860-2662-345</li>
        </ul>
        <p>Trading should never compromise your mental health or financial security.</p>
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
