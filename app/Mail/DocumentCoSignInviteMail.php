<?php

namespace App\Mail;

use App\Models\Document;
use App\Models\DocumentCollaborator;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DocumentCoSignInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Document $document,
        public readonly DocumentCollaborator $collaborator,
        public readonly string $editorUrl,
        public readonly string $inviterName
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Permintaan Tanda Tangan Digital (E-TTD): ' . $this->document->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.document-cosign-invite',
        );
    }
}
