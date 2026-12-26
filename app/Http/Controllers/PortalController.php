<?php

namespace App\Http\Controllers;

use App\Mail\QuoteDeclinedMail;
use App\Models\Invitation;
use App\Models\Invoice;
use App\Services\InvoiceSender;
use App\Support\SignatureImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class PortalController extends Controller
{
    public function show(Request $request, Invitation $invitation)
    {
        // Le devis en attente s'il y en a un ; sinon le dernier devis, déjà accepté ou refusé,
        // pour que la page affiche « Ce devis a déjà été traité » au lieu de planter.
        $quote = $invitation->project->quotes()->where('status', 'pending')->latest()->first()
            ?? $invitation->project->quotes()->latest()->first();
        abort_if($quote === null, 404);

        $acceptUrl = URL::temporarySignedRoute('portal.accept', $invitation->expires_at, ['invitation' => $invitation->id]);
        $declineUrl = URL::temporarySignedRoute('portal.decline', $invitation->expires_at, ['invitation' => $invitation->id]);

        return view('portal.show', [
            'invitation' => $invitation,
            'quote' => $quote,
            'acceptUrl' => $acceptUrl,
            'declineUrl' => $declineUrl,
        ]);
    }

    /** Page de la facture, ouverte depuis le lien signé de l'email. */
    public function invoice(Request $request, Invoice $invoice)
    {
        return view('invoices.show', ['invoice' => $invoice]);
    }

    public function accept(Request $request, Invitation $invitation)
    {
        // « Bon pour accord » : le client tape son nom et dessine sa signature, enregistrés avec la date de l'acceptation.
        $validated = $request->validate([
            'accepted_by_name' => ['required', 'string', 'min:2', 'max:120'],
            'signature' => ['required', 'string', SignatureImage::rule()],
        ], [
            'accepted_by_name.required' => 'Indiquez votre nom pour accepter le devis.',
            'accepted_by_name.min' => 'Indiquez votre nom complet pour accepter le devis.',
            'signature.required' => 'Signez dans le cadre pour accepter le devis.',
        ]);

        $quote = $invitation->project->quotes()->where('status', 'pending')->latest()->first();

        if (!$quote) {
            return view('portal.closed', ['message' => 'Ce devis a déjà été traité.']);
        }

        // Si le freelance propose des moyens de paiement, le client en choisit un parmi eux.
        $offered = $quote->payment_methods ?? [];
        $chosenMethod = null;
        if (!empty($offered)) {
            $chosenMethod = $request->input('payment_method');
            if (!in_array($chosenMethod, $offered, true)) {
                return back()
                    ->withInput()
                    ->withErrors(['payment_method' => 'Choisissez votre moyen de paiement pour accepter le devis.']);
            }
        }

        $quote->update([
            'status' => 'accepted',
            'responded_at' => now(),
            'accepted_by_name' => trim($validated['accepted_by_name']),
            'accepted_signature' => $validated['signature'],
            'chosen_payment_method' => $chosenMethod,
        ]);
        $invitation->update(['accepted_at' => now()]);

        Log::info('Devis accepté', ['quote_id' => $quote->id, 'project_id' => $invitation->project_id]);

        try {
            $userId = $invitation->project->user_id;
            $year = now()->format('Y');

            $attempt = 0;
            do {
                $lastNumber = (int) \Illuminate\Support\Str::after(
                    Invoice::whereHas('quote.project', fn($q) => $q->where('user_id', $userId))
                        ->where('reference', 'like', "FAC-{$year}-%")
                        ->max('reference') ?? "FAC-0000-0000",
                    "-{$year}-"
                );

                $reference = 'FAC-' . $year . '-' . str_pad($lastNumber + 1 + $attempt, 4, '0', STR_PAD_LEFT);
                $attempt++;
            } while (Invoice::where('reference', $reference)->exists() && $attempt < 20);

            $invoice = $quote->invoice()->create([
                'reference' => $reference,
                'amount' => $quote->amount,
                'currency' => $quote->currency,
                'status' => 'sent',
                'sent_at' => now(),
                'due_date' => now()->addDays(Invoice::DUE_DAYS)->toDateString(),
            ]);

            app(InvoiceSender::class)->send($invoice);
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
