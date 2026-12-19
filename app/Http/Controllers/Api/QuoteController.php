<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Quote;
use App\Support\QuoteTypes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class QuoteController extends Controller
{
    public function index(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        return response()->json($project->quotes()->latest()->get());
    }

    public function store(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'type' => ['nullable', Rule::in(QuoteTypes::keys())],
        ]);

        $year = now()->format('Y');

        // La colonne reference est unique sur toute la table : la numérotation
        // doit donc l'être aussi (un compteur par utilisateur créait des doublons).
        // Le nouvel essai couvre deux créations simultanées.
        for ($attempt = 0;; $attempt++) {
            $lastNumber = (int) Str::after(
                Quote::where('reference', 'like', "DEV-{$year}-%")->max('reference') ?? "DEV-{$year}-0000",
                "-{$year}-"
            );

            $validated['reference'] = "DEV-{$year}-" . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
            $validated['status'] = 'pending';

            try {
                $quote = $project->quotes()->create($validated);
                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 4) {
                    throw $e;
                }
            }
        }

        return response()->json($quote, 201);
    }

    public function show(Request $request, Project $project, Quote $quote)
    {
        $this->authorize('view', $project);

        return response()->json($quote);
    }

    public function update(Request $request, Project $project, Quote $quote)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'type' => ['nullable', Rule::in(QuoteTypes::keys())],
        ]);

        $quote->update($validated);

        return response()->json($quote);
    }
}
