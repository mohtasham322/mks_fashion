<?php

namespace App\Livewire\Admin;

use App\Enums\Permission;
use App\Enums\StaffRole;
use App\Enums\StaffStatus;
use App\Livewire\Admin\Concerns\AdminComponent;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Settings & staff (admin/settings.js): store details, contact, bank details, order/quote rules, payment methods,
 * staff notifications; staff list with role / status changes, invites (password-reset email), removal;
 * permissions matrix. Admin only.
 */
class Settings extends Component
{
    use AdminComponent;

    #[Url(except: 'store')]
    public string $tab = 'store';

    public array $s = [];

    public bool $inviting = false;

    public array $invite = ['name' => '', 'email' => '', 'role' => 'support'];

    protected function permission(): ?Permission
    {
        return Permission::Settings;
    }

    public function mount(): void
    {
        if (! in_array($this->tab, ['store', 'staff'], true)) {
            $this->tab = 'store';
        }
        $this->loadStore();
    }

    private function loadStore(): void
    {
        $st = Setting::get('store', []);
        $c = $st['contact'] ?? [];
        $b = $st['bank'] ?? [];
        $this->s = [
            'storeName' => (string) ($st['storeName'] ?? ''), 'domain' => (string) ($st['domain'] ?? ''),
            'currencyCode' => (string) ($st['currencyCode'] ?? 'PKR'), 'currencySymbol' => (string) ($st['currencySymbol'] ?? 'Rs'),
            'lowStockThreshold' => (int) ($st['lowStockThreshold'] ?? 5),
            'contact' => ['phone' => (string) ($c['phone'] ?? ''), 'whatsapp' => (string) ($c['whatsapp'] ?? ''), 'email' => (string) ($c['email'] ?? ''), 'hours' => (string) ($c['hours'] ?? ''), 'address' => (string) ($c['address'] ?? '')],
            'whatsappButton' => [
                'enabled' => (bool) ($st['whatsappButton']['enabled'] ?? true),
                'label' => (string) ($st['whatsappButton']['label'] ?? 'Chat with us'),
                'message' => (string) ($st['whatsappButton']['message'] ?? 'Hi MKS Fashion, I have a question about printing.'),
            ],
            'social' => ['facebook' => (string) ($st['social']['facebook'] ?? ''), 'instagram' => (string) ($st['social']['instagram'] ?? ''), 'tiktok' => (string) ($st['social']['tiktok'] ?? '')],
            'orderPrefix' => (string) ($st['orderPrefix'] ?? 'MKS-'), 'quotePrefix' => (string) ($st['quotePrefix'] ?? 'Q-'),
            'quoteValidityDays' => (int) ($st['quoteValidityDays'] ?? 14),
            'requireArtworkApproval' => (bool) ($st['requireArtworkApproval'] ?? true),
            'payments' => ['cod' => (bool) ($st['payments']['cod'] ?? true), 'transfer' => (bool) ($st['payments']['transfer'] ?? true)],
            'bank' => [
                'accountTitle' => (string) ($b['accountTitle'] ?? ''), 'bankName' => (string) ($b['bankName'] ?? ''),
                'accountNumber' => (string) ($b['accountNumber'] ?? ''), 'iban' => (string) ($b['iban'] ?? ''),
                'instructions' => (string) ($b['instructions'] ?? ''),
            ],
            'notifications' => [
                'newOrder' => (bool) ($st['notifications']['newOrder'] ?? true), 'newQuote' => (bool) ($st['notifications']['newQuote'] ?? true),
                'artworkChange' => (bool) ($st['notifications']['artworkChange'] ?? true),
            ],
        ];
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['store', 'staff'], true)) {
            $this->tab = $tab;
        }
    }

    /* ---------------- store ---------------- */

    public function saveStore(): void
    {
        $phone = ['nullable', 'string', 'max:30', 'regex:/^[+0-9 ()-]{7,}$/'];
        $this->validate([
            's.storeName' => ['required', 'string', 'max:100'],
            's.domain' => ['nullable', 'string', 'max:120'],
            's.currencyCode' => ['required', 'string', 'size:3', 'alpha'],
            's.currencySymbol' => ['required', 'string', 'max:4'],
            's.lowStockThreshold' => ['required', 'integer', 'min:0', 'max:10000'],
            's.contact.phone' => $phone,
            's.contact.whatsapp' => $phone,
            's.contact.email' => ['nullable', 'email', 'max:190'],
            's.whatsappButton.label' => ['nullable', 'string', 'max:30'],
            's.whatsappButton.message' => ['nullable', 'string', 'max:300'],
            's.contact.hours' => ['nullable', 'string', 'max:120'],
            's.contact.address' => ['nullable', 'string', 'max:255'],
            's.social.*' => ['nullable', 'url', 'max:255'],
            's.orderPrefix' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9-]+$/'],
            's.quotePrefix' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9-]+$/'],
            's.quoteValidityDays' => ['required', 'integer', 'min:1', 'max:365'],
            's.bank.accountTitle' => ['nullable', 'string', 'max:120'],
            's.bank.bankName' => ['nullable', 'string', 'max:120'],
            's.bank.accountNumber' => ['nullable', 'string', 'max:60'],
            's.bank.iban' => ['nullable', 'string', 'max:60'],
            's.bank.instructions' => ['nullable', 'string', 'max:500'],
        ], [
            's.contact.phone.regex' => 'Enter a valid phone number.',
            's.contact.whatsapp.regex' => 'Enter a valid WhatsApp number.',
            's.social.*.url' => 'Social links must be full URLs (https://…).',
            's.orderPrefix.regex' => 'Use letters, numbers and dashes only.',
            's.quotePrefix.regex' => 'Use letters, numbers and dashes only.',
        ]);

        if (! $this->s['payments']['cod'] && ! $this->s['payments']['transfer']) {
            $this->addError('s.payments', 'Keep at least one payment method enabled.');

            return;
        }
        if ($this->s['whatsappButton']['enabled'] && trim($this->s['contact']['whatsapp']) !== '' && ! whatsapp_url($this->s['contact']['whatsapp'])) {
            $this->addError('s.contact.whatsapp', 'This number can’t be used for WhatsApp — enter it like 0300 1234567 or +92 300 1234567.');

            return;
        }
        if ($this->s['payments']['transfer'] && trim($this->s['bank']['accountNumber'].$this->s['bank']['iban']) === '') {
            $this->addError('s.bank.accountNumber', 'Add an account number or IBAN so customers can pay by bank transfer.');

            return;
        }

        $trim = fn ($v) => is_string($v) ? trim($v) : $v;
        $clean = array_map(fn ($v) => is_array($v) ? array_map($trim, $v) : $trim($v), $this->s);
        $clean['currencyCode'] = Str::upper($clean['currencyCode']);
        $clean['lowStockThreshold'] = (int) $clean['lowStockThreshold'];
        $clean['quoteValidityDays'] = (int) $clean['quoteValidityDays'];
        Setting::put('store', array_replace_recursive(Setting::get('store', []), $clean));
        \App\Services\Pricing\PricingRules::flush();
        $this->loadStore();
        $this->toast('Settings saved.');
    }

    /* ---------------- staff ---------------- */

    private function activeAdmins(): int
    {
        return User::where('role', StaffRole::Admin)->where('staff_status', StaffStatus::Active)->count();
    }

    private function member(int $id): User
    {
        return User::staff()->findOrFail($id);
    }

    public function setRole(int $id, string $role): void
    {
        $r = StaffRole::tryFrom($role);
        $m = $this->member($id);
        if (! $r || $m->role === $r) {
            return;
        }
        if ($m->role === StaffRole::Admin && $m->staff_status === StaffStatus::Active && $this->activeAdmins() <= 1) {
            $this->toast('The store needs at least one active admin.', 'error');

            return;
        }
        $m->forceFill(['role' => $r])->save();
        $this->toast($m->name.' is now '.$r->label().'.');
    }

    public function setStatus(int $id, string $status): void
    {
        $st = StaffStatus::tryFrom($status);
        $m = $this->member($id);
        if (! $st || $st === StaffStatus::Invited) {
            return;
        }
        if ($m->id === $this->staff()->id && $st === StaffStatus::Disabled) {
            $this->toast('You can’t disable your own account.', 'error');

            return;
        }
        if ($st === StaffStatus::Disabled && $m->role === StaffRole::Admin && $m->staff_status === StaffStatus::Active && $this->activeAdmins() <= 1) {
            $this->toast('The store needs at least one active admin.', 'error');

            return;
        }
        if ($st === StaffStatus::Active && ! $m->password) {
            $this->toast($m->name.' hasn’t set a password yet — resend the invite instead.', 'error');

            return;
        }
        $m->forceFill(['staff_status' => $st])->save();
        $this->toast($m->name.($st === StaffStatus::Active ? ' can sign in again.' : ' can no longer sign in to the admin.'));
    }

    public function remove(int $id): void
    {
        $m = $this->member($id);
        if ($m->id === $this->staff()->id) {
            $this->toast('You can’t remove your own account.', 'error');

            return;
        }
        if ($m->role === StaffRole::Admin && $m->staff_status === StaffStatus::Active && $this->activeAdmins() <= 1) {
            $this->toast('The store needs at least one active admin.', 'error');

            return;
        }
        $m->forceFill(['role' => null, 'staff_status' => null])->save();
        $this->toast($m->name.' was removed from staff. Their account stays as a customer account.');
    }

    public function openInvite(): void
    {
        $this->resetValidation();
        $this->invite = ['name' => '', 'email' => '', 'role' => 'support'];
        $this->inviting = true;
    }

    public function closeInvite(): void
    {
        $this->inviting = false;
    }

    public function sendInvite(): void
    {
        $this->invite['email'] = Str::lower(trim($this->invite['email']));
        $this->validate([
            'invite.name' => ['required', 'string', 'min:2', 'max:120'],
            'invite.email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'invite.role' => ['required', Rule::enum(StaffRole::class)],
        ], [
            'invite.email.unique' => 'An account with this email already exists.',
            'invite.name.*' => 'Enter their name.',
        ]);

        $user = DB::transaction(function () {
            $u = User::create(['name' => trim($this->invite['name']), 'email' => $this->invite['email']]);
            $u->forceFill(['role' => StaffRole::from($this->invite['role']), 'staff_status' => StaffStatus::Invited])->save();

            return $u;
        });
        $status = Password::sendResetLink(['email' => $user->email]);

        $this->inviting = false;
        $this->tab = 'staff';
        $this->toast($status === Password::RESET_LINK_SENT
            ? 'Invitation sent to '.$user->email.'. They become active once they set a password.'
            : 'Staff member added, but the email could not be sent: '.__($status), $status === Password::RESET_LINK_SENT ? 'success' : 'error');
    }

    public function resendInvite(int $id): void
    {
        $m = $this->member($id);
        if ($m->staff_status !== StaffStatus::Invited) {
            return;
        }
        $status = Password::sendResetLink(['email' => $m->email]);
        $this->toast($status === Password::RESET_LINK_SENT ? 'Invitation re-sent to '.$m->email.'.' : __($status), $status === Password::RESET_LINK_SENT ? 'success' : 'error');
    }

    public function render()
    {
        return view('livewire.admin.settings', [
            'staffMembers' => $this->tab === 'staff' ? User::staff()->orderByRaw("case role when 'admin' then 0 when 'manager' then 1 when 'production' then 2 else 3 end")->orderBy('name')->get() : collect(),
            'me' => $this->staff(),
        ]);
    }
}
