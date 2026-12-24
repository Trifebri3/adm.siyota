<?php

namespace App\Mail;

use App\Models\UserInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly UserInvitation $invitation,
        public readonly string $inviteUrl,
        public readonly string $inviterName = 'Administrator YOTA'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Undangan Akses Sistem E-TTD YOTA — ' . $this->invitation->position,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.user-invitation',
        );
    }
}
