<?php

namespace App\Mail;

use App\Models\ContactMessage;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/**
 * Developer notification for a new public contact message.
 *
 * Deliberately not ShouldQueue: the controller catches a failed send so it can
 * never cost the visitor their message, and that only works when the send
 * happens inline.
 *
 * The body is a plain Blade view with escaped output rather than a Markdown
 * mail — Markdown would turn a visitor's `[klik](http://…)` into a live link
 * in the developer's inbox.
 */
class ContactMessageReceived extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly ContactMessage $contact,
        public readonly Tenant $tenant,
    ) {}

    public function envelope(): Envelope
    {
        // The visitor's subject is validated free of line breaks, but it is
        // still clipped so a long one cannot crowd out the tenant name.
        $subject = Str::limit($this->contact->subject ?: 'Tanpa subjek', 80);

        return new Envelope(
            subject: "[{$this->tenant->name}] Pesan kontak baru: {$subject}",
            replyTo: [new Address($this->contact->email, $this->contact->name)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.contact-message',
            text: 'mail.contact-message-text',
        );
    }
}
