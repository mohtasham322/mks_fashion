<?php

namespace App\Services\Customers;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Finds the customer an order / quote belongs to (port of api.js findOrCreateCustomer):
 *   signed-in user → existing customer with that email → new guest customer (no password).
 * Guest customers can later set a password with "Forgot password" to see their orders.
 */
class CustomerResolver
{
    /** @param array{name: string, email: string, phone?: ?string, company?: ?string, city?: ?string} $contact */
    public function resolve(array $contact, ?User $current = null, array $extra = []): User
    {
        if ($current) {
            return $current;
        }

        $email = Str::lower(trim($contact['email']));
        $existing = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($existing) {
            // Fill gaps only — never overwrite what the customer saved in their account.
            $existing->forceFill(array_filter([
                'phone' => $existing->phone ?: ($contact['phone'] ?? null),
                'company' => $existing->company ?: ($contact['company'] ?? null),
                'city' => $existing->city ?: ($contact['city'] ?? $extra['city'] ?? null),
                'address' => $existing->address ?: ($extra['address'] ?? null),
                'postcode' => $existing->postcode ?: ($extra['postcode'] ?? null),
            ]))->save();

            return $existing;
        }

        $user = new User([
            'name' => trim($contact['name']),
            'email' => $email,
            'phone' => $contact['phone'] ?? null,
            'company' => ($contact['company'] ?? null) ?: null,
            'city' => $contact['city'] ?? $extra['city'] ?? null,
            'address' => $extra['address'] ?? null,
            'postcode' => $extra['postcode'] ?? null,
            'password' => null,
        ]);
        $user->forceFill(['tags' => ['Guest'], 'notes' => 'Created from a guest '.($extra['source'] ?? 'checkout').'.'])->save();

        return $user;
    }
}
