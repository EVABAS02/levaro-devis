<?php

namespace App\Mail;

use App\Models\Invitation;
use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class QuoteInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $portalUrl;

    public function __construct(public Invitation $invitation, public Quote $quote)
    {
        $this->portalUrl = URL::temporarySignedRoute(
            'portal.show',
            $invitation->expires_at,
            ['invitation' => $invitation->id]
        );
    }

    public function build()
    {
        return $this->subject('Vous avez reçu un devis sur Levaro')
            ->view('emails.quote-invitation');
    }
}
