<footer class="footer">
    <div class="wrapper">
        <div class="footer-grid">
            <div class="footer-brand">
                <h3>Aurum Trade</h3>
                <p>Algorithmic XAUUSD trading platform built for disciplined traders. Visit {{ config('aurum.domain', 'aurumtrade.io') }}</p>
            </div>
            <div class="footer-col">
                <h4>Product</h4>
                <ul>
                    <li><a href="#how">How it works</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#fees">Pricing</a></li>
                    <li><a href="#safety">Safety</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Platform</h4>
                <ul>
                    <li><a href="#">Web app</a></li>
                    <li><a href="#">Mobile PWA</a></li>
                    <li><a href="/docs/openapi.yaml">API docs</a></li>
                    <li><a href="#">Telegram bot</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Compliance</h4>
                <ul>
                    <li><a href="#compliance">Tax sections</a></li>
                    <li><a href="{{ route('legal.terms') ?? '#' }}">Terms</a></li>
                    <li><a href="{{ route('legal.privacy') ?? '#' }}">Privacy</a></li>
                    <li><a href="{{ route('legal.disclaimer') ?? '#' }}">Disclaimer</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Contact</h4>
                <ul>
                    <li><a href="mailto:{{ config('aurum.contact_email', 'hello@aurumtrade.io') }}">{{ config('aurum.contact_email', 'hello@aurumtrade.io') }}</a></li>
                    <li><a href="#">Support</a></li>
                    <li><a href="#">Grievance</a></li>
                    <li><a href="https://{{ config('aurum.domain', 'aurumtrade.io') }}">{{ config('aurum.domain', 'aurumtrade.io') }}</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-disclaimer">
            <strong>Risk disclaimer:</strong> Trading XAUUSD involves substantial risk and is not suitable for all investors. Past performance does not guarantee future results. Aurum is not a SEBI-registered investment advisor. The platform operates as a private pool among consenting members. Tax obligations are the user's responsibility. Consult a qualified CA before investing.
        </div>
        <div class="footer-bottom">
            <div>© {{ date('Y') }} Aurum Trade. All rights reserved.</div>
            <!-- <div class="mono" style="color: var(--gold);">v{{ config('app.version', '1.0') }} · Phase 22 / 22 shipped</div> -->
        </div>
    </div>
</footer>
