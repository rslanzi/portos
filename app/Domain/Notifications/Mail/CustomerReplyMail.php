<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Carries the reference only: no subject, message or attachment of the ticket. */
final class CustomerReplyMail extends Mailable
{
    public function __construct(public readonly string $reference, public readonly string $product) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('New answer to your request :reference', ['reference' => $this->reference]));
    }

    public function content(): Content
    {
        return new Content(view: 'notifications.customer-reply');
    }
}
