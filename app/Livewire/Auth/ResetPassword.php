<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ResetPassword extends Component
{
    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token, ?string $email = null): void
    {
        $this->token = $token;
        $this->email = (string) $email;
    }

    public function resetPassword()
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            ['email' => $this->email, 'password' => $this->password, 'password_confirmation' => $this->password_confirmation, 'token' => $this->token],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)]);
                // Clicking the emailed link proves ownership of the address.
                $user->email_verified_at ??= now();
                // Invited staff become active once they set their password from the invite email.
                if ($user->role !== null && $user->staff_status === \App\Enums\StaffStatus::Invited) {
                    $user->staff_status = \App\Enums\StaffStatus::Active;
                }
                $user->save();
                event(new PasswordReset($user));
                Auth::login($user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            $this->addError('email', __($status));

            return null;
        }

        session()->regenerate();
        session()->flash('toast', ['message' => 'Your password has been updated.', 'type' => 'success']);

        return $this->redirect(Auth::user()->canAccessAdmin() ? route('admin.dashboard') : route('account'));
    }

    public function render()
    {
        return view('livewire.auth.reset-password');
    }
}
