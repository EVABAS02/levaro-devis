<?php

namespace App\Http\Controllers;

use App\Mail\QuoteDeclinedMail;
use App\Models\Invitation;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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

    Log::info('Devis accepté', ['quote_id' => $quote->id, 'project_id' => $invitation->project_id]);

    try {
        $userId = $invitation->project->user_id;

        $lastNumber = (int) \Illuminate\Support\Str::after(
            Invoice::whereHas('quote.project', fn ($q) => $q->where('user_id', $userId))
                ->where('reference', 'like', 'FAC-' . now()->format('Y') . '-%')
                ->max('reference') ?? 'FAC-0000-0000',
            '-' . now()->format('Y') . '-'
        );

        $invoice = $quote->invoice()->create([
            'reference' => 'FAC-' . now()->format('Y') . '-' . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT),
            'amount' => $quote->amount,
            'currency' => $quote->currency,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $html = view('emails.invoice', ['invoice' => $invoice])->render();
        app(\App\Services\BrevoMailer::class)->send($invitation->project->client->email, 'Votre facture Levaro — ' . $invoice->reference, $html);

    } catch (\Throwable $e) {
        Log::error('Echec creation/envoi facture', [
            'quote_id' => $quote->id,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        return view('portal.closed', ['message' => 'Le devis a été accepté, mais un problème technique est survenu. Le freelance a été notifié.']);
    }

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

        Log::info('Devis refusé', ['quote_id' => $quote->id, 'reason' => $validated['reason']]);

        $html = view('emails.quote-declined', ['quote' => $quote])->render();
        app(\App\Services\BrevoMailer::class)->send($invitation->project->user->email, 'Un devis a été décliné', $html);

        return view('portal.closed', ['message' => 'Votre réponse a bien été transmise.']);
    }
}
