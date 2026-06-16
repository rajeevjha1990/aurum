<section class="section architecture">
    <div class="wrapper">
        <div class="arch-grid">
            <div>
                <div class="section-label">Architecture</div>
                <h2 class="section-title display">Built like a <em>trading desk</em>, not a website.</h2>
                <p class="section-subtitle">
                    Three independent layers — each replaceable, each optimized for its job. The Python layer reads markets. Laravel manages users and money. The browser stays thin.
                </p>
                <ul style="list-style: none; font-size: 14px; color: var(--text-secondary); line-height: 2;">
                    <li style="display: flex; gap: 12px;"><strong style="color: var(--gold); min-width: 120px;">Python layer</strong> MT5 bridge + ML ensemble + pattern matcher</li>
                    <li style="display: flex; gap: 12px;"><strong style="color: var(--gold); min-width: 120px;">Laravel cloud</strong> Users + wallets + queues + reporting</li>
                    <li style="display: flex; gap: 12px;"><strong style="color: var(--gold); min-width: 120px;">Browser</strong> PWA dashboard + WebSocket live updates</li>
                    <li style="display: flex; gap: 12px;"><strong style="color: var(--gold); min-width: 120px;">Telegram</strong> Real-time alerts + 2FA + admin commands</li>
                </ul>
            </div>
            <div class="arch-diagram">
                <div class="layer layer-1">
                    <div class="layer-name">Layer 1 · Trading Brain</div>
                    <div class="layer-title">Python · MT5 VPS</div>
                    <div class="layer-desc">3-brain ML ensemble · pattern matcher · signal generator · MT5 execution</div>
                </div>
                <div class="layer-flow">↓</div>
                <div class="layer layer-2">
                    <div class="layer-name">Layer 2 · Application</div>
                    <div class="layer-title">Laravel · MySQL · Redis</div>
                    <div class="layer-desc">User accounts · wallets · queues · reports · admin tools · API</div>
                </div>
                <div class="layer-flow">↓</div>
                <div class="layer layer-3">
                    <div class="layer-name">Layer 3 · Experience</div>
                    <div class="layer-title">React PWA + Telegram</div>
                    <div class="layer-desc">Mobile-first dashboard · push notifications · offline support · instant alerts</div>
                </div>
            </div>
        </div>
    </div>
</section>
