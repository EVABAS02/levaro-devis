<?php

namespace App\Http\Controllers;

use App\Mail\QuoteDeclinedMail;
use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class PortalController extends Controller
{
    public function show(Request $request, Invitation $invitation)
    {
        $quote = $invitation->project->quotes()->where('status', 'pending')->latest()->first();

        $invitation->update(['accepted_at' => $invitation->accepted_at ?? now()]);

        $acceptUrl = URL::temporarySignedRoute('portal.accept', $invitation->expires_at, ['invitation' => $invitation->id]);
        $declineUrl = URL::temporarySignedRoute('portal.decline', $invitation->expires_at, ['invitation' => $invitation->id]);

        return view('portal.show', [
            'invitation' => $invitation,
            'quote' => $quote,
            'acceptUrl' => $acceptUrl,
            'declineUrl' => $declineUrl,
        ]);
    }

    public function accept(Request $request, Invitation $invitation)
    {
        $quote = $invitation->project->quotes()->where('status', 'pending')->latest()->first();

        if (!$quote) {
            return view('portal.closed', ['message' => 'Ce devis a déjà été traité.']);
        }

        $quote->update(['status' => 'accepted', 'responded_at' => now()]);

        return view('portal.closed', ['message' => 'Merci ! Le devis a été accepté. Une facture vous parviendra sous peu.']);
    }

    public function decline(Request $request, Invitation $invitation)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $quote = $invitation->project->quotes()->where('status', 'pending')->latest()->first();

        if (!$quote) {
            return view('portal.closed', ['message' => 'Ce devis a déjà été traité.']);
        }

        $quote->update([
            'status' => 'declined',
            'decline_reason' => $validated['reason'],
            'responded_at' => now(),
        ]);

        Mail::to($invitation->project->user->email)->send(new QuoteDeclinedMail($quote));

        return view('portal.closed', ['message' => 'Votre réponse a bien été transmise.']);
    }
}
