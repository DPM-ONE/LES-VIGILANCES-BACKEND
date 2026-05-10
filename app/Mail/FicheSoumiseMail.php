<?php

namespace App\Mail;

use App\Models\FicheNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FicheSoumiseMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public FicheNotification $fiche,
        public string $nomDestinataire,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Les Vigilances] Nouvelle fiche soumise — {$this->fiche->code_fiche}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.fiche_soumise');
    }
}
