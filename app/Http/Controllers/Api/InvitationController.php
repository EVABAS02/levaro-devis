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

        try {
            Mail::to($project->client->email)->send(new QuoteInvitationMail($invitation, $quote));
        } catch (\Throwable $e) {
            Log::error('Echec envoi email invitation', [
                'invitation_id' => $invitation->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Invitation créée, mais l\'email n\'a pas pu être envoyé. Réessaie dans quelques instants.',
            ], 201);
        }

        return response()->json(['message' => 'Invitation envoyée.'], 201);
    }
}
