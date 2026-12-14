<?php

use App\Livewire\Concerns\HasFormValidationMessages;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    use HasFormValidationMessages;

    public $email = '';

    public $password = '';

    protected $rules = [
        'email' => 'required|email|max:255',
        'password' => 'required|string|max:255',
    ];

    protected function validationAttributes(): array
    {
        return [
            'email' => 'email address',
            'password' => 'password',
        ];
    }

    protected function customValidationMessages(): array
    {
        return [
            'email.required' => 'Enter your email address.',
            'password.required' => 'Enter your password.',
        ];
    }

    public function login()
    {
        $this->validate();

        // Throttle by email + IP so credential stuffing cannot brute-force the web login.
        $key = 'web-login:'.mb_strtolower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            RateLimiter::clear($key);
            session()->regenerate();

            return redirect()->intended('/dashboard');
        }

        RateLimiter::hit($key, 60);

        $this->addError('email', 'The email address or password is incorrect.');
    }
};
