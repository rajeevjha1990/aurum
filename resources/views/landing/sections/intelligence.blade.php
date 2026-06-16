<section class="section ml-section">
    <div class="wrapper">
        <div class="ml-grid">
            <div>
                <div class="section-label">Intelligence</div>
                <h2 class="section-title display">Three brains. <em>One decision.</em></h2>
                <p class="section-subtitle">
                    No single ML model is right all the time. Aurum's ensemble combines three independent perspectives — and only acts when they agree. Disagreement means standing aside.
                </p>
                <p style="font-size: 15px; color: var(--text-secondary); line-height: 1.7; margin-bottom: 20px;">
                    Each brain trains on different features: statistical indicators (RSI, MACD, Bollinger), candlestick patterns recognized through visual encoding, and short-term momentum derived from order flow. Signals fire only at consensus.
                </p>
                <p style="font-size: 13px; color: var(--text-muted); line-height: 1.7;">
                    Pattern matching uses 6 months of XAUUSD M15 history. Backtest must show ≥70% win rate at 30+ matches with profit factor ≥1.5 before any pattern reaches production.
                </p>
            </div>
            <div>
                <div class="brains">
                    @foreach($brains as $brain)
                        <div class="brain">
                            <div class="brain-num">{{ $brain['numeral'] }}</div>
                            <div class="brain-info">
                                <div class="brain-name">{{ $brain['name'] }}</div>
                                <div class="brain-desc">{{ $brain['description'] }}</div>
                            </div>
                            <div class="brain-conf">{{ number_format($brain['confidence'], 2) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="consensus">
                    <div class="consensus-label">Ensemble consensus</div>
                    <div class="consensus-val">{{ number_format($ensembleConsensus['value'] ?? 0.71, 2) }} · {{ $ensembleConsensus['direction'] ?? 'BUY' }}</div>
                </div>
            </div>
        </div>
    </div>
</section>
