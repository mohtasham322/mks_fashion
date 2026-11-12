<?php

namespace App\Livewire\Admin\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** Staff sign-in (admin/login.html). Only ACTIVE staff accounts may enter the admin. */
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login()
    {
        $this->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $key = 'admin-login:'.Str::transliterate(Str::lower($this->email).'|'.request()->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key), 'minutes' => ceil(RateLimiter::availableIn($key) / 60)])]);
        }

        // Validate credentials without logging in, then check the account is active staff.
        $valid = Auth::validate(['email' => $this->email, 'password' => $this->password]);
        $user = $valid ? Auth::getProvider()->retrieveByCredentials(['email' => $this->email]) : null;

        if (! $user || ! $user->canAccessAdmin()) {
            RateLimiter::hit($key);
            // Same message for wrong password and non-staff accounts.
            throw ValidationException::withMessages(['email' => 'These details don’t match an active staff account.']);
        }

        RateLimiter::clear($key);
        Auth::login($user, $this->remember);
        session()->regenerate();
        $user->forceFill(['last_active_at' => now()])->saveQuietly();

        return $this->redirectIntended(route('admin.dashboard'), navigate: false);
    }

    public function render()
    {
        return view('livewire.admin.auth.login');
    }
}
