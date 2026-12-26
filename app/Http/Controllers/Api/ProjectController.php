<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Support\InvoiceColors;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $projects = $request->user()
            ->projects()
            ->with(['client', 'quotes' => fn($q) => $q->latest()->with('invoice:id,quote_id,reference,direct')])
            ->latest()
            ->get();

        return response()->json($projects);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // Le client doit appartenir à l'utilisateur connecté.
            'client_id' => ['required', Rule::exists('clients', 'id')->where('user_id', $request->user()->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'currency' => ['nullable', 'string', 'size:3'],
            'locale' => ['nullable', 'string', 'max:5'],
            'color' => ['nullable', Rule::in(InvoiceColors::PALETTE)],
        ]);

        $project = $request->user()->projects()->create($validated);

        return response()->json($project->load('client'), 201);
    }

    public function show(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        // Le devis le plus récent en premier, avec ses lignes : la page de modification lit quotes[0].
        return response()->json($project->load([
            'client',
            'quotes' => fn($q) => $q->latest('id')->with(['items', 'invoice:id,quote_id,reference,direct']),
        ]));
    }

    public function update(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'color' => ['nullable', Rule::in(InvoiceColors::PALETTE)],
        ]);

        $project->update($validated);

        return response()->json($project->load('client'));
    }

    public function destroy(Request $request, Project $project)
    {
        $this->authorize('delete', $project);

        $project->delete();

        return response()->json(null, 204);
    }
}
