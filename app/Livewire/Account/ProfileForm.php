<?php

namespace App\Livewire\Account;

use App\Rules\Phone;
use App\Rules\Postcode;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

/** Customer profile + password (account.js profile view, plus real password change). */
class ProfileForm extends Component
{
    public string $name = '';

    public string $company = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public string $city = '';

    public string $postcode = '';

    public bool $marketing = false;

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public function mount(): void
    {
        $u = Auth::user();
        $this->fill([
            'name' => $u->name, 'company' => (string) $u->company, 'email' => $u->email, 'phone' => (string) $u->phone,
            'address' => (string) $u->address, 'city' => (string) $u->city, 'postcode' => (string) $u->postcode,
            'marketing' => (bool) $u->marketing_opt_in,
        ]);
    }

    public function save(): void
    {
        $u = Auth::user();
        $data = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'company' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($u->id)],
            'phone' => ['required', new Phone],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'postcode' => ['nullable', new Postcode],
        ], [], ['postcode' => 'postal code']);

        $emailChanged = strcasecmp($u->email, $data['email']) !== 0;
        $u->fill([
            'name' => $data['name'], 'company' => $data['company'] ?: null, 'email' => $data['email'], 'phone' => $data['phone'],
            'address' => $data['address'] ?: null, 'city' => $data['city'] ?: null, 'postcode' => $data['postcode'] ?: null,
            'marketing_opt_in' => $this->marketing,
        ]);
        if ($emailChanged) {
            $u->email_verified_at = null;
        }
        $u->save();

        $this->dispatch('toast', message: 'Profile saved.', type: 'success');
    }

    public function changePassword(): void
    {
        $u = Auth::user();
        $rules = ['newPassword' => ['required', 'confirmed', Password::defaults()]];
        if ($u->password) {
            $rules['currentPassword'] = ['required', 'current_password'];
        }
        $this->validate($rules, ['currentPassword.current_password' => 'Your current password is incorrect.'], [
            'newPassword' => 'new password', 'currentPassword' => 'current password',
        ]);

        $u->forceFill(['password' => Hash::make($this->newPassword)])->save();
        $this->reset('currentPassword', 'newPassword', 'newPassword_confirmation');
        $this->dispatch('toast', message: 'Password updated.', type: 'success');
    }

    public function render()
    {
        return view('livewire.account.profile-form');
    }
}
