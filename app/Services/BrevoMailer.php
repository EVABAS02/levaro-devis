<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrevoMailer
{
    public function send(string $toEmail, string $subject, string $htmlContent): bool
    {
        $response = Http::withHeaders([
            'api-key' => config('services.brevo.key'),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->post('https://api.brevo.com/v3/smtp/email', [
            'sender' => [
                'name' => config('mail.from.name'),
                'email' => config('mail.from.address'),
            ],
            'to' => [['email' => $toEmail]],
            'subject' => $subject,
            'htmlContent' => $htmlContent,
        ]);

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
