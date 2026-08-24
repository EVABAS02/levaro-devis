<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Quote;
use Illuminate\Http\Request;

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
        ]);

        $lastNumber = (int) \Illuminate\Support\Str::after(
            Quote::whereHas('project', fn ($q) => $q->where('user_id', $request->user()->id))
                ->where('reference', 'like', 'DEV-' . now()->format('Y') . '-%')
                ->max('reference') ?? 'DEV-0000-0000',
            '-' . now()->format('Y') . '-'
        );

        $validated['reference'] = 'DEV-' . now()->format('Y') . '-' . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        $validated['status'] = 'pending';

        $quote = $project->quotes()->create($validated);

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
        ]);

        $quote->update($validated);

        return response()->json($quote);
    }
}
