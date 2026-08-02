<?php

namespace App\Http\Controllers;

use App\Mail\InvoiceMail;
use App\Mail\QuoteDeclinedMail;
use App\Models\Invitation;
use App\Models\Invoice;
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

        $invoice = $quote->invoice()->create([
            'reference' => 'FAC-' . now()->format('Y') . '-' . str_pad(Invoice::count() + 1, 4, '0', STR_PAD_LEFT),
            'amount' => $quote->amount,
            'currency' => $quote->currency,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        Mail::to($invitation->project->client->email)->send(new InvoiceMail($invoice));

        return view('portal.closed', ['message' => 'Merci ! Le devis a été accepté. Votre facture vous a été envoyée par email.']);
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
