<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrevoMailer
{
    /**
     * $replyTo : adresse de l'utilisateur de Levaro, pour que la réponse du client lui parvienne.
     * $copyTo : copie cachée envoyée à cet utilisateur, pour qu'il garde une trace dans sa boîte mail.
     */
    public function send(string $toEmail, string $subject, string $htmlContent, ?string $replyTo = null, ?string $copyTo = null): bool
    {
        $payload = [
            'sender' => [
                'name' => config('mail.from.name'),
                'email' => config('mail.from.address'),
            ],
            'to' => [['email' => $toEmail]],
            'subject' => $subject,
            'htmlContent' => $htmlContent,
        ];

        if ($replyTo) {
            $payload['replyTo'] = ['email' => $replyTo];
        }

        // Brevo refuse un destinataire en double : on ignore la copie si c'est la même adresse.
        if ($copyTo && strcasecmp($copyTo, $toEmail) !== 0) {
            $payload['bcc'] = [['email' => $copyTo]];
        }

        $response = Http::withHeaders([
            'api-key' => config('services.brevo.key'),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->failed()) {
            // Sans ce log, un refus de Brevo (expéditeur non validé, clé invalide) reste invisible.
            Log::error('Brevo a refusé l\'envoi', [
                'status' => $response->status(),
                'body' => $response->body(),
                'expediteur' => config('mail.from.address'),
            ]);
        }

        return $response->successful();
    }
}
