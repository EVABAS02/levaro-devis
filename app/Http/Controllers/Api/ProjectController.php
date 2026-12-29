<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Support\Currencies;
use App\Support\InvoiceColors;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request)
    {
        // Par pages : sans cette limite, un utilisateur ayant beaucoup de projets les recevrait tous d'un coup.
        $projects = $request->user()
            ->projects()
            ->with(['client', 'quotes' => fn($q) => $q->latest('id')->with('invoice:id,quote_id,reference,direct')])
            ->latest()
            ->latest('id')
            ->simplePaginate(self::PER_PAGE);

        return response()->json($projects);
    }

    /**
     * Les chiffres du haut du tableau de bord. Ils sont calculés dans la base : la liste des projets
     * est par pages et ne peut plus servir à les additionner. L'état d'un projet est celui de son devis le plus récent.
     */
    public function stats(Request $request)
    {
        $userId = $request->user()->id;

        $totals = DB::table('quotes')
            ->leftJoin('invoices', 'invoices.quote_id', '=', 'quotes.id')
            ->whereIn('quotes.id', function ($query) use ($userId) {
                $query->from('quotes as latest')
                    ->join('projects', 'projects.id', '=', 'latest.project_id')
                    ->where('projects.user_id', $userId)
                    ->groupBy('latest.project_id')
                    ->selectRaw('max(latest.id)');
            })
            ->selectRaw("sum(case when quotes.status = 'pending' then 1 else 0 end) as pending")
            ->selectRaw("sum(case when quotes.status = 'accepted' then 1 else 0 end) as accepted")
            ->selectRaw('sum(case when invoices.direct = ? then 1 else 0 end) as direct', [true])
            ->selectRaw("sum(case when quotes.status = 'accepted' and invoices.direct = ? then 1 else 0 end) as accepted_direct", [true])
            ->first();

        // Facturé ce mois, devise par devise : additionner des FCFA et des dollars n'a pas de sens.
        $invoicedThisMonth = DB::table('invoices')
            ->join('quotes', 'quotes.id', '=', 'invoices.quote_id')
            ->join('projects', 'projects.id', '=', 'quotes.project_id')
            ->where('projects.user_id', $userId)
            ->where('invoices.created_at', '>=', now()->startOfMonth())
            ->groupBy('invoices.currency')
            ->orderBy('invoices.currency')
            ->selectRaw('invoices.currency, sum(invoices.amount) as total')
            ->get()
            ->map(fn($row) => ['currency' => $row->currency, 'total' => (float) $row->total])
            ->all();

        $projectsCount = $request->user()->projects()->count();
        $directCount = (int) $totals->direct;

        // Le taux d'acceptation ne porte que sur les devis : une facture directe n'a pas de devis à accepter.
        $quoteProjectsCount = $projectsCount - $directCount;
        $acceptedQuotes = (int) $totals->accepted - (int) $totals->accepted_direct;

        return response()->json([
            'projects' => $projectsCount,
            'pending' => (int) $totals->pending,
            'acceptance_rate' => $quoteProjectsCount > 0 ? (int) round($acceptedQuotes / $quoteProjectsCount * 100) : 0,
            'invoiced_this_month' => $invoicedThisMonth,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // Le client doit appartenir à l'utilisateur connecté.
            'client_id' => ['required', Rule::exists('clients', 'id')->where('user_id', $request->user()->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'currency' => ['nullable', Rule::in(Currencies::codes())],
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
