<?php

namespace App\Mail;

use App\Models\Publication;
use App\Models\PublicationDownload;
use App\Models\Tenant;
use App\Services\MediaService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/**
 * The publication's file link, sent to the visitor who requested it.
 *
 * Not ShouldQueue for the same reason as ContactMessageReceived: the
 * controller records whether the send succeeded, which needs it inline. Plain
 * Blade with escaped output, never Markdown, so visitor-supplied text cannot
 * become a link.
 */
class PublicationDownloadLink extends Mailable
{
    use Queueable;

    public readonly string $title;

    public readonly string $fileUrl;

    public function __construct(
        public readonly PublicationDownload $download,
        public readonly Publication $publication,
        public readonly Tenant $tenant,
    ) {
        // Resolved now, in the request's locale (public.locale middleware),
        // rather than at render time.
        $this->title = (string) $publication->trans('title');
        $this->fileUrl = (string) app(MediaService::class)->url($publication->file_path);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '['.$this->tenant->name.'] Tautan unduhan: '.Str::limit($this->title, 80),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.publication-download',
            text: 'mail.publication-download-text',
        );
    }
}
