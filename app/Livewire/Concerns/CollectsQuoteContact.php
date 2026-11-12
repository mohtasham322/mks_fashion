<?php

namespace App\Livewire\Concerns;

use App\Rules\Phone;
use Illuminate\Support\Facades\Auth;

/**
 * Contact fields of the shared "Request a quote" dialog (ui.requestQuoteModal).
 * Use with the partial livewire/partials/quote-contact-fields.blade.php.
 */
trait CollectsQuoteContact
{
    public bool $showQuote = false;

    public ?string $sentQuote = null;

    public string $qName = '';

    public string $qCompany = '';

    public string $qEmail = '';

    public string $qPhone = '';

    public string $qCity = '';

    public string $qDeadline = '';

    public string $qNotes = '';

    public bool $qConsent = false;

    protected function prefillContact(): void
    {
        $u = Auth::user();
        $this->qName = $this->qName ?: (string) $u?->name;
        $this->qEmail = $this->qEmail ?: (string) $u?->email;
        $this->qPhone = $this->qPhone ?: (string) $u?->phone;
        $this->qCompany = $this->qCompany ?: (string) $u?->company;
        $this->qCity = $this->qCity ?: (string) $u?->city;
    }

    protected function validateContact(): void
    {
        $this->validate([
            'qName' => ['required', 'string', 'min:2', 'max:120'],
            'qEmail' => ['required', 'email', 'max:190'],
            'qPhone' => ['required', new Phone],
            'qCity' => ['required', 'string', 'max:100'],
            'qCompany' => ['nullable', 'string', 'max:150'],
            'qDeadline' => ['nullable', 'date', 'after:today'],
            'qNotes' => ['nullable', 'string', 'max:2000'],
            'qConsent' => ['accepted'],
        ], [
            'qConsent.accepted' => 'Please confirm we may contact you.',
            'qDeadline.after' => 'Deadline must be at least 1 day from today.',
        ], [
            'qName' => 'full name', 'qEmail' => 'email', 'qPhone' => 'phone', 'qCity' => 'city', 'qDeadline' => 'deadline',
        ]);
    }

    protected function contactPayload(): array
    {
        return [
            'name' => trim($this->qName), 'email' => trim($this->qEmail), 'phone' => trim($this->qPhone),
            'company' => trim($this->qCompany), 'city' => trim($this->qCity), 'preferred' => 'whatsapp',
        ];
    }

    public function closeQuote(): void
    {
        $this->showQuote = false;
        $this->sentQuote = null;
    }
}
