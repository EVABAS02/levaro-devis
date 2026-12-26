<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Quote;
use App\Services\InvoiceSender;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function resend(Request $request, Project $project, Quote $quote, InvoiceSender $sender)
    {
        $this->authorize('update', $project);

        $invoice = $quote->invoice;

        if (!$invoice) {
            return response()->json(['message' => "Ce devis n'a pas encore de facture."], 404);
        }

        if (blank($project->client->email)) {
            return response()->json(['message' => "Ce client n'a pas d'adresse e-mail. Ouvrez la facture pour l'imprimer ou copier son lien."], 422);
        }

        if (!$sender->send($invoice)) {
            return response()->json(['message' => "La facture n'a pas pu être envoyée. Réessayez dans un instant."], 502);
        }

        return response()->json(['message' => 'Facture renvoyée à ' . $project->client->email . '.']);
    }

    /** Lien signé vers la page de la facture : à ouvrir, imprimer ou transmettre au client. */
    public function link(Request $request, Project $project, Quote $quote, InvoiceSender $sender)
    {
        $this->authorize('view', $project);

        $invoice = $quote->invoice;

        if (!$invoice) {
            return response()->json(['message' => "Ce devis n'a pas encore de facture."], 404);
        }

        return response()->json(['url' => $sender->onlineUrl($invoice)]);
    }
}
