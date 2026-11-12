<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;

/** Staff: contact form message (reply goes straight to the customer). */
class StaffContactMessage extends StoreMailable
{
    public function __construct(public ContactMessage $contactMessage) {}

    protected function subjectLine(): string
    {
        return 'Website message from '.$this->contactMessage->name.($this->contactMessage->topic ? ' — '.$this->contactMessage->topic : '');
    }

    protected function viewName(): string
    {
        return 'emails.staff-contact';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine(), replyTo: [new Address($this->contactMessage->email, $this->contactMessage->name)]);
    }

    protected function data(): array
    {
        return ['msg' => $this->contactMessage];
    }
}
