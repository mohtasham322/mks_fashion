<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Base for every store email: queued, branded layout (emails/layout), plain subject + view.
 * Replies go to the store contact email when one is set.
 */
abstract class StoreMailable extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [60, 300];

    abstract protected function subjectLine(): string;

    abstract protected function viewName(): string;

    /** @return array<string, mixed> */
    protected function data(): array
    {
        return [];
    }

    public function envelope(): Envelope
    {
        $reply = trim((string) setting('store.contact.email', ''));

        return new Envelope(
            subject: $this->subjectLine(),
            replyTo: $reply && filter_var($reply, FILTER_VALIDATE_EMAIL) ? [new Address($reply, setting('store.storeName', 'MKS Fashion'))] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: $this->viewName(), with: $this->data() + [
            'storeName' => setting('store.storeName', 'MKS Fashion'),
            'subject' => $this->subjectLine(),
        ]);
    }
}
