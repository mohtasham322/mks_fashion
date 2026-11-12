<?php

namespace App\Support;

use App\Enums\StaffRole;
use App\Enums\StaffStatus;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Who gets store emails, and a safe way to send them.
 * Staff alerts go to the store contact email (Settings → Contact) or, when that is empty,
 * to every active admin / manager. Each alert type can be switched off in Settings → Staff notifications.
 */
final class StoreMail
{
    /** @return list<string> */
    public static function staffRecipients(string $notification): array
    {
        if (! setting('store.notifications.'.$notification, true)) {
            return [];
        }
        $email = trim((string) setting('store.contact.email', ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [$email];
        }

        return User::whereIn('role', [StaffRole::Admin, StaffRole::Manager])
            ->where('staff_status', StaffStatus::Active)
            ->pluck('email')->filter()->values()->all();
    }

    /** Queue a mailable to a customer address; never lets a mail problem break the request. */
    public static function toCustomer(?string $email, Mailable $mail): void
    {
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        self::send([$email], $mail);
    }

    public static function toStaff(string $notification, Mailable $mail): void
    {
        self::send(self::staffRecipients($notification), $mail);
    }

    /** @param list<string> $to */
    private static function send(array $to, Mailable $mail): void
    {
        if (! $to) {
            return;
        }
        try {
            Mail::to($to)->queue($mail);
        } catch (\Throwable $e) {
            Log::error('Store email could not be queued: '.$e->getMessage(), ['mail' => $mail::class, 'to' => $to]);
        }
    }
}
