<div class="soma-auth-shell">
    <main class="soma-auth-card">
        <x-soma-brand />

        <h1>SOMA School Management System</h1>
        <p class="soma-auth-intro">Sign in to manage your school, people, and daily operations.</p>

        <form wire:submit="login" class="space-y-5">
            <div>
                <label for="email">Email address</label>
                <input
                    id="email"
                    type="email"
                    wire:model="email"
                    autocomplete="username"
                    placeholder="you@school.edu"
                    @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                    required
                >
                @error('email')
                    <span id="email-error" role="alert" class="text-red-500 text-xs">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label for="password">Password</label>
                <input
                    id="password"
                    type="password"
                    wire:model="password"
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                    required
                >
                @error('password')
                    <span id="password-error" role="alert" class="text-red-500 text-xs">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="soma-auth-submit" wire:loading.attr="disabled" wire:target="login">
                <span wire:loading.remove wire:target="login">Sign in</span>
                <span wire:loading wire:target="login">Signing in...</span>
            </button>
        </form>

        <footer class="soma-auth-footer">SOMA School Management System</footer>
    </main>
</div>
