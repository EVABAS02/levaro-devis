<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\QuoteInvitationMail;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class InvitationController extends Controller
{
    public function store(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $quote = $project->quotes()->where('status', 'pending')->latest()->first();

        if (!$quote) {
            return response()->json(['message' => 'Aucun devis en attente pour ce projet.'], 422);
        }

        $invitation = $project->invitations()->create([
            'client_id' => $project->client_id,
            'expires_at' => now()->addDays(14),
        ]);

        $html = view('emails.quote-invitation', ['invitation' => $invitation, 'quote' => $quote, 'portalUrl' => (new QuoteInvitationMail($invitation, $quote))->portalUrl])->render();
        $sent = app(\App\Services\BrevoMailer::class)->send(
            $project->client->email,
            'Vous avez reçu un devis sur Levaro',
            $html,
            $request->user()->email,
            $request->user()->email
        );

        if (!$sent) {
            return response()->json(['message' => "Invitation créée, mais l'email n'a pas pu être envoyé."], 201);
        }

        return response()->json(['message' => 'Invitation envoyée.'], 201);
    }
}
