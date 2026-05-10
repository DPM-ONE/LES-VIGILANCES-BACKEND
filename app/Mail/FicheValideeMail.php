<?php

namespace App\Mail;

use App\Models\FicheNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FicheValideeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public FicheNotification $fiche) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Les Vigilances] Fiche validée — {$this->fiche->code_fiche}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.fiche_validee');
    }
}
