<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

class EmailVerification
{
    public const LINK_HOURS = 24;

    public function __construct(private BrevoMailer $mailer) {}

    public function url(User $user): string
    {
        // Le hash lie le lien à l'adresse : un lien reçu pour une autre adresse ne confirme rien.
        return URL::temporarySignedRoute('verification.verify', now()->addHours(self::LINK_HOURS), [
            'user' => $user->id,
            'hash' => sha1($user->email),
        ]);
    }

    /** Renvoie false si l'e-mail n'a pas pu partir : le compte existe déjà, l'utilisateur peut demander un renvoi. */
    public function send(User $user): bool
    {
        $html = view('emails.verify-email', [
            'user' => $user,
            'verificationUrl' => $this->url($user),
            'hours' => self::LINK_HOURS,
        ])->render();

        try {
            return $this->mailer->send($user->email, 'Confirmez votre adresse e-mail Levaro', $html);
        } catch (Throwable $exception) {
            // Brevo injoignable ou délai dépassé : sans ce filet, l'inscription échouerait alors que le compte est créé.
            Log::error("Envoi de l'e-mail de confirmation impossible", ['message' => $exception->getMessage()]);

            return false;
        }
    }
}
