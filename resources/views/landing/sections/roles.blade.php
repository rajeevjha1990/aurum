<section class="section">
    <div class="wrapper">
        <div class="section-label">Built for everyone</div>
        <h2 class="section-title display">Four roles. <em>Four perspectives.</em></h2>
        <p class="section-subtitle">
            Aurum isn't just for traders. Agents grow the network, employees handle support, admin sees everything — and each interface respects what the role should and shouldn't see.
        </p>
        <div class="roles-grid">
            @foreach($roles as $role)
                <div class="role role-{{ $role['key'] }}">
                    <span class="role-badge">{{ $role['name'] }}</span>
                    <div class="role-name display">{{ $role['tagline'] }}</div>
                    <p class="role-tagline">{{ $role['description'] }}</p>
                    <ul class="role-perms">
                        @foreach($role['permissions'] as $perm)
                            <li>{{ $perm }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</section>
