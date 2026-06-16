<section class="section safety" id="safety">
    <div class="wrapper">
        <div class="section-label">8 safety layers</div>
        <h2 class="section-title display">Every signal proves itself <em>eight times</em>.</h2>
        <p class="section-subtitle">
            A signal that fails any layer is silently rejected. No retries, no overrides — discipline is what protects pool capital.
        </p>
        <div class="safety-grid">
            @foreach($safetyLayers as $layer)
                <div class="safety-item">
                    <div class="safety-num">{{ $layer['numeral'] }}</div>
                    <div class="safety-title">{{ $layer['title'] }}</div>
                    <p class="safety-desc">{{ $layer['description'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
