<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\URL;

class InvoiceSender
{
    // Durée de validité du lien « voir la facture en ligne ». Un lien signé ne peut pas être
    // révoqué : on le limite dans le temps, et chaque renvoi en génère un nouveau.
    public const LINK_DAYS = 90;

    public function __construct(private BrevoMailer $mailer) {}

    public function onlineUrl(Invoice $invoice): string
    {
        return URL::temporarySignedRoute('invoice.show', now()->addDays(self::LINK_DAYS), ['invoice' => $invoice->id]);
    }

    /** Envoie la facture au client, avec réponse et copie vers l'émetteur. */
    public function send(Invoice $invoice): bool
    {
        $project = $invoice->quote->project;
        $owner = $project->user;

        $html = view('emails.invoice', [
            'invoice' => $invoice,
            'onlineUrl' => $this->onlineUrl($invoice),
        ])->render();

        return $this->mailer->send(
            $project->client->email,
            'Votre facture Levaro — ' . $invoice->reference,
            $html,
            $owner->email,
            $owner->email
        );
    }
}
