<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAccessRequestRequest;
use App\Models\AccessRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * LandingController · Handles the public landing page and access requests
 * 
 * Routes:
 *   GET  /                          · Main landing page
 *   POST /request-access            · Submit access request form
 */
class LandingController extends Controller
{
    /**
     * Show landing page with dynamic data
     */
    public function index(): View
    {
        return view('landing', [
            'heroData' => $this->getHeroData(),
            'tickerData' => $this->getTickerData(),
            'steps' => $this->getSteps(),
            'brains' => $this->getBrains(),
            'ensembleConsensus' => $this->getConsensus(),
            'features' => $this->getFeatures(),
            'fees' => $this->getFees(),
            'safetyLayers' => $this->getSafetyLayers(),
            'roles' => $this->getRoles(),
            'taxSections' => $this->getTaxSections(),
            'faqs' => $this->getFaqs(),
        ]);
    }
    
    /**
     * Handle access request submission
     * Rate-limited to prevent abuse
     */
    public function requestAccess(StoreAccessRequestRequest $request)
    {
        // Honeypot check (anti-spam)
        if (!empty($request->input('website'))) {
            return back()->with('access_request_success', 'Thank you! We\'ll be in touch.')
                         ->withFragment('cta');
        }
        
        // Rate limit by IP (5 requests per hour)
        $key = 'access-request:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()
                ->withErrors(['email' => 'Too many requests. Please try again later.'])
                ->withInput()
                ->withFragment('request-form');
        }
        RateLimiter::hit($key, 3600);
        
        // Create record
        AccessRequest::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'message' => $request->validated('message'),
            'ip_address' => $request->ip(),
            'user_agent' => substr($request->userAgent() ?? '', 0, 500),
            'utm_source' => $request->input('utm_source'),
            'utm_medium' => $request->input('utm_medium'),
            'utm_campaign' => $request->input('utm_campaign'),
        ]);
        
        // Optional: notify admin via email/Telegram
        // \Notification::route('telegram', config('aurum.admin_chat_id'))
        //     ->notify(new NewAccessRequestNotification($request->validated()));
        
        return redirect()->route('landing')
            ->with('access_request_success', 'Thank you! We\'ve received your request and will be in touch within 48 hours.')
            ->withFragment('cta');
    }
    
    // ────────────────────────────────────────────────
    // DATA PROVIDERS (could be moved to a service later)
    // ────────────────────────────────────────────────
    
    /**
     * Hero data · could pull from Phase 19 SystemMetricsService
     * Cache for 60 seconds to avoid hitting Python predictor on every page load
     */
    private function getHeroData(): array
    {
        return Cache::remember('landing:hero', 60, function () {
            // In production, fetch from Phase 19 SystemMetricsService:
            // $metrics = app(\App\Services\Dev\SystemMetricsService::class)->snapshot();
            
            // For now, sample data:
            return [
                'status' => 'LIVE',
                'price' => 2654.20,
                'change' => 12.40,
                'change_pct' => '0.47',
                'confidence' => 71,
            ];
        });
    }
    
    private function getTickerData(): array
    {
        return Cache::remember('landing:ticker', 300, function () {
            return [
                'pool_size' => '$50,000',
                'signals_today' => '3 generated',
                'win_rate_30d' => '62.3%',
                'avg_rr' => '1:2.1',
            ];
        });
    }
    
    private function getSteps(): array
    {
        return [
            [
                'title' => 'Signals are generated',
                'description' => 'Python predictor watches XAUUSD on the 15-minute timeframe. A 3-brain ML ensemble (statistical, pattern, momentum) reaches consensus before a signal is published.',
            ],
            [
                'title' => 'Safety layers validate',
                'description' => 'Each signal passes through 8 checks — daily drawdown, spacing, lot limits, news filters, broker liquidity, user opt-in. Failed checks reject silently.',
            ],
            [
                'title' => 'Pool members benefit',
                'description' => 'MT5 executes through the master account. Profits and losses distribute proportionally. Fees apply only on net positive returns above each user\'s high-water mark.',
            ],
        ];
    }
    
    private function getBrains(): array
    {
        return [
            ['numeral' => 'I', 'name' => 'Statistical Brain', 'description' => 'XGBoost on technical indicators', 'confidence' => 0.68],
            ['numeral' => 'II', 'name' => 'Pattern Brain', 'description' => 'Visual candle pattern matcher', 'confidence' => 0.74],
            ['numeral' => 'III', 'name' => 'Momentum Brain', 'description' => 'Order flow + tick-level', 'confidence' => 0.71],
        ];
    }
    
    private function getConsensus(): array
    {
        return ['value' => 0.71, 'direction' => 'BUY'];
    }
    
    private function getFeatures(): array
    {
        return [
            ['icon' => '◈', 'title' => 'Auto-trading engine', 'description' => 'ML-driven signal generation with MT5 execution. Single position rule. Atomic close with fee calculation.'],
            ['icon' => '✦', 'title' => 'Manual trading', 'description' => 'Override or supplement auto-trades. Pattern collection. Statistical validation before adoption.'],
            ['icon' => '◆', 'title' => 'Backtest engine', 'description' => 'Monte Carlo simulation. 6 months historical. Walk-forward validation. Statistical significance.'],
            // ['icon' => '$', 'title' => 'INR banking', 'description' => 'UPI deposits with admin approval. Bank transfer withdrawals. Section 194S TDS automated.'],
            ['icon' => '⇄', 'title' => 'P2P exchange', 'description' => 'Internal USDT-INR swaps. 30-min auto-release escrow. Dispute resolution with audit log.'],
            ['icon' => '▤', 'title' => 'Tax reports', 'description' => 'Annual statements. 115BBH calculations. ITR-2 ready format. Quarterly TDS summaries.'],
            // ['icon' => '⚙', 'title' => 'Grievance system', 'description' => '48-hour first response. 7-day resolution SLA. Internal notes. User satisfaction tracking.'],
            // ['icon' => '⊞', 'title' => 'Agent panel', 'description' => 'Referral program. Anonymized user IDs. 40% commission. Auto-generated marketing kits.'],
            // ['icon' => '⊟', 'title' => 'Employee panel', 'description' => 'Granular permissions per department. 5 departments. Section 194J TDS on salaries.'],
            // ['icon' => '⌬', 'title' => 'Dev/Admin tools', 'description' => 'Live system metrics. Log viewer. Manual interventions. Audit log every action.'],
            // ['icon' => '⊕', 'title' => 'Mobile PWA', 'description' => 'Installable on home screen. Push notifications. Works offline. Background sync.'],
            // ['icon' => '⊗', 'title' => 'External API', 'description' => 'REST v1 with Bearer auth. 7 scopes. Rate limited. Webhook subscriptions. OpenAPI documented.'],
        ];
    }
    
    private function getFees(): array
    {
        // Pull rates from system_settings if available (Phase 2 SystemSetting)
        // For now, hardcoded to match locked values
        return [
            [
                'name' => 'Trade profit fee',
                'description' => 'Charged only on profitable closes, only above your high-water mark.',
                'rate_number' => '10',
                'rate_unit' => '%',
                'rate_caption' => 'on net profit · HWM-aware',
                'featured' => true,
                'bullets' => [
                    'Only when you make money',
                    'Below 500 USC threshold — no fee',
                    '40% of fee paid to your agent (if referred)',
                    'Admin keeps net 60% as business income',
                ],
            ],
            [
                'name' => 'Trade loss fee',
                'description' => 'Operational maintenance fee on losing closes.',
                'rate_number' => '2',
                'rate_unit' => '%',
                'rate_caption' => 'on absolute loss amount',
                'bullets' => [
                    'Covers infrastructure costs',
                    'Charged on every losing trade',
                    'Encourages disciplined trading',
                    'Lower than industry average (~5%)',
                ],
            ],
            [
                'name' => 'P2P maker fee',
                'description' => 'For seller (offer creator) on internal USDT-INR exchange.',
                'rate_number' => '0.3',
                'rate_unit' => '%',
                'rate_caption' => 'on trade amount',
                'bullets' => [
                    'Below 10 USDT trades — exempt',
                    'Tracked in admin earnings ledger',
                    'Below Wazirx (0.2% × 2) and CoinDCX (0.5% × 2)',
                ],
            ],
            [
                'name' => 'P2P taker fee',
                'description' => 'For buyer (offer acceptor) consuming liquidity.',
                'rate_number' => '0.5',
                'rate_unit' => '%',
                'rate_caption' => 'on trade amount',
                'bullets' => [
                    'Standard market-taker premium',
                    'Combined 0.8% — below most exchanges',
                    '₹500 dispute fee charged to losing party',
                ],
            ],
        ];
    }
    
    private function getSafetyLayers(): array
    {
        return [
            ['numeral' => 'I', 'title' => 'Daily drawdown', 'description' => 'Max 5% loss per day. Trading halts automatically.'],
            ['numeral' => 'II', 'title' => 'Weekly drawdown', 'description' => 'Max 10% loss per week. Cool-down enforced.'],
            ['numeral' => 'III', 'title' => 'Monthly drawdown', 'description' => 'Max 15% loss per month. Hard stop.'],
            ['numeral' => 'IV', 'title' => 'Min trade spacing', 'description' => '50 pip gap between consecutive trades.'],
            ['numeral' => 'V', 'title' => 'Lot size limits', 'description' => 'Max 0.10 lots per trade. No exceptions.'],
            ['numeral' => 'VI', 'title' => 'Single position', 'description' => 'One trade at a time. No simultaneous exposure.'],
            ['numeral' => 'VII', 'title' => 'News filter', 'description' => 'No trading during NFP, FOMC, CPI releases.'],
            ['numeral' => 'VIII', 'title' => 'User opt-in', 'description' => 'Auto-trade disabled by default. Active consent required.'],
        ];
    }
    
    private function getRoles(): array
    {
        return [
            [
                'key' => 'admin',
                'name' => 'Admin',
                'tagline' => 'The Operator',
                'description' => 'Full system control with audit trail of every action.',
                'permissions' => ['Full user management', 'Approve deposits & withdrawals', 'Earnings dashboard', 'System interventions', 'Dev/monitoring tools'],
            ],
            [
                'key' => 'user',
                'name' => 'User',
                'tagline' => 'The Investor',
                'description' => 'Trade, deposit, withdraw, and track everything personally.',
                'permissions' => ['Auto-trade opt-in', 'Manual trades', 'P2P exchange', 'Tax statements (ITR-2)', 'Mobile PWA + push'],
            ],
            [
                'key' => 'agent',
                'name' => 'Agent',
                'tagline' => 'The Referrer',
                'description' => 'Grow the pool through referrals. See anonymized data only.',
                'permissions' => ['Referral tracking (USR-X01)', '40% of fee commissions', 'Marketing kit (WhatsApp/QR)', 'TDS auto-deducted (5%)', 'Payout requests'],
            ],
            [
                'key' => 'employee',
                'name' => 'Employee',
                'tagline' => 'The Specialist',
                'description' => 'Department-specific access. Granular permissions per task.',
                'permissions' => ['Support / KYC / Ops / Tech', '12 granular permissions', 'Anonymized user view', 'Salary with 194J TDS', 'Activity audit logged'],
            ],
        ];
    }
    
    private function getTaxSections(): array
    {
        return [
            ['section' => '115BBH', 'rate' => '30% + 4% cess', 'applies_to' => 'VDA capital gains', 'treatment' => 'Annual taxation on net positive USDT gains. No loss offset allowed.'],
            ['section' => '194S', 'rate' => '1% TDS', 'applies_to' => 'VDA transfers', 'treatment' => 'Auto-deducted at withdrawal time. Reflected in Form 26AS.'],
            ['section' => '194H', 'rate' => '5% TDS', 'applies_to' => 'Agent commissions', 'treatment' => 'Deducted from referral earnings before payout. Form 16A issued annually.'],
            ['section' => '194J', 'rate' => '10% TDS', 'applies_to' => 'Employee professional fees', 'treatment' => 'Deducted from salaries. Quarterly TDS returns filed.'],
        ];
    }
    
    private function getFaqs(): array
    {
        return [
            ['question' => 'How is Aurum different from copy-trading platforms?', 'answer' => 'Copy-trading platforms expose you to a single trader\'s discretion. Aurum is rule-based — a ML ensemble generates signals, 8 safety layers validate them, and execution happens through a shared pool MT5 account. No one human can override the system mid-session.'],
            ['question' => 'Is my money safe?', 'answer' => 'Aurum is a closed-pool model — your funds remain accounted for in the master pool, with proportional ownership tracked per USC balance. The pool MT5 account is on a regulated broker. Withdrawal requests are processed by admin within 48 hours. Daily drawdown protection caps loss at 5%.'],
            ['question' => 'Why XAUUSD (gold) specifically?', 'answer' => 'XAUUSD has high liquidity, predictable volatility, and well-studied ML patterns on M15. Cryptocurrencies are too volatile for risk-controlled algorithmic trading. Forex pairs have lower edge. Gold sits in the sweet spot for our strategy.'],
            ['question' => 'Can I send/receive real USDT?', 'answer' => 'Not currently. Aurum operates a closed-garden model — INR enters via UPI, exits via bank transfer. The USC unit tracks your share of the pool internally. Real blockchain integration is on the roadmap but requires significant compliance infrastructure (FIU-IND, AML/KYC) we haven\'t built yet.'],
            ['question' => 'What\'s the minimum investment?', 'answer' => 'For the current pool model, there\'s no hard minimum from a code standpoint — but practically, ₹50,000 makes sense for meaningful position sizing at 0.10 lots maximum. Below ₹25,000, trade allocation becomes too granular to matter.'],
            ['question' => 'How are taxes handled?', 'answer' => 'Every transaction is tagged with its tax treatment. 115BBH (30% + 4% cess) applies to your net annual VDA gains. 194S (1% TDS) auto-deducts on withdrawals. Aurum generates an annual statement in ITR-2 ready format — you file with your CA. Aurum doesn\'t file on your behalf.'],
            ['question' => 'What happens if the system has a bug or outage?', 'answer' => 'Phase 22 includes a disaster recovery runbook with P0-P3 severity protocols. Daily backups (MySQL + Redis + uploads) to S3. Manual intervention tools for stuck positions. If trading is paused, your existing positions remain open under MT5\'s own SL/TP protection. We notify pool members via Telegram immediately on any issue.'],
            // ['question' => 'Can I scale beyond 5 users?', 'answer' => 'The pool size is configurable in admin settings. The current default is 5 (family pool). Code-wise, the architecture supports up to ~100 users with current single-MT5 design. Beyond that, multi-MT5 orchestration would need to be added. Legal/compliance considerations apply when going beyond known parties.'],
        ];
    }
}
