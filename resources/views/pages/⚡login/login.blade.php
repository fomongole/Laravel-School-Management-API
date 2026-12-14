<div class="soma-auth-shell">
    <section class="soma-auth-brand" aria-label="SOMA SMS">
        <x-soma-brand />
        <div class="soma-auth-brand-copy">
            <h2>One place for your school to thrive.</h2>
            <p>Manage academics, attendance, assessments, and school operations with SOMA SMS.</p>
        </div>
    </section>

    <main class="soma-auth-content">
        <div class="soma-auth-content-inner soma-auth-card">
            <h1>SOMA School Management System</h1>
            <p class="soma-auth-intro">Sign in to manage your school, people, and daily operations.</p>

            <form wire:submit="login" novalidate class="space-y-5">
                <div>
                    <label for="email" class="soma-required">Email address</label>
                    <input
                        id="email"
                        type="email"
                        wire:model="email"
                        autocomplete="username"
                        placeholder="you@school.edu"
                        @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                        required
                    >
                    <x-field-error field="email" id="email-error" />
                </div>

                <div>
                    <label for="password" class="soma-required">Password</label>
                    <input
                        id="password"
                        type="password"
                        wire:model="password"
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                        required
                    >
                    <x-field-error field="password" id="password-error" />
                </div>

                <button type="submit" class="soma-auth-submit" wire:loading.attr="disabled" wire:target="login">
                    <span wire:loading.remove wire:target="login">Sign in</span>
                    <span wire:loading wire:target="login">Signing in...</span>
                </button>
            </form>

            <footer class="soma-auth-footer">SOMA School Management System</footer>
        </div>
    </main>
</div>
