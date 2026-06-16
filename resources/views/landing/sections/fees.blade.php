<section class="section fees" id="fees">
    <div class="wrapper">
        <div class="section-label">Transparent fees</div>
        <h2 class="section-title display">What you pay. <em>What we earn.</em></h2>
        <p class="section-subtitle">
            No hidden charges, no surprise deductions. Every fee documented, every transaction logged, every payout reconciled.
        </p>
        <div class="fee-grid">
            @foreach($fees as $fee)
                <div class="fee-card @if($fee['featured'] ?? false) featured @endif">
                    <div class="fee-name">{{ $fee['name'] }}</div>
                    <p class="fee-desc">{{ $fee['description'] }}</p>
                    <div class="fee-rate">{{ $fee['rate_number'] }}<small>{{ $fee['rate_unit'] ?? '%' }}</small></div>
                    <p style="font-size: 13px; color: var(--text-secondary);">{{ $fee['rate_caption'] }}</p>
                    <ul class="fee-bullets">
                        @foreach($fee['bullets'] as $bullet)
                            <li>{{ $bullet }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</section>
