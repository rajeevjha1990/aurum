<section class="section compliance" id="compliance">
    <div class="wrapper">
        <div class="section-label">Indian compliance</div>
        <h2 class="section-title display">Built to file. <em>Not to hide.</em></h2>
        <p class="section-subtitle">
            Every transaction tagged with the right tax section. Every TDS calculated at source. Every report generated in ITR-ready format.
        </p>
        <div class="tax-table">
            <div class="tax-row header">
                <div>Section</div>
                <div>Rate</div>
                <div>Applies to</div>
                <div>Treatment</div>
            </div>
            @foreach($taxSections as $tax)
                <div class="tax-row">
                    <div class="tax-section">{{ $tax['section'] }}</div>
                    <div class="tax-rate">{{ $tax['rate'] }}</div>
                    <div class="tax-applies">{{ $tax['applies_to'] }}</div>
                    <div class="tax-desc">{{ $tax['treatment'] }}</div>
                </div>
            @endforeach
        </div>
        <p style="margin-top: 28px; font-size: 13px; color: var(--text-muted); text-align: center;">
            Aurum is built to make tax season simple. Annual reports include section-wise breakdowns. Consult your CA for filing.
        </p>
    </div>
</section>
