<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

/**
 * Customer registration.
 * If a guest customer already exists with this email (created by a guest checkout / quote),
 * we do NOT let anyone claim it here — they must use "Forgot password", which proves email ownership.
 */
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $marketing = false;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{7,}$/'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    protected function messages(): array
    {
        return [
            'email.unique' => 'An account with this email already exists. Sign in, or use “Forgot password” to set a password for it.',
            'phone.regex' => 'Enter a valid phone number.',
        ];
    }

    public function register()
    {
        $data = $this->validate();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?: null,
            'password' => $data['password'],
            'marketing_opt_in' => $this->marketing,
        ]);

        event(new Registered($user));
        Auth::login($user);
        session()->regenerate();

        session()->flash('toast', ['message' => 'Welcome to MKS Fashion, '.strtok($user->name, ' ').'!', 'type' => 'success']);

        return $this->redirect(route('account'));
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
