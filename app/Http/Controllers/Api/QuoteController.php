<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Quote;
use App\Support\Currencies;
use App\Support\QuoteTotals;
use App\Support\PaymentMethods;
use App\Support\QuoteTypes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class QuoteController extends Controller
{
    public function index(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        return response()->json($project->quotes()->with('items')->latest()->get());
    }

    public function store(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'amount' => ['required_without:items', 'numeric', 'min:0'],
            'currency' => ['nullable', Rule::in(Currencies::codes())],
            'type' => ['nullable', Rule::in(QuoteTypes::keys())],
            'custom_type' => ['nullable', 'string', 'max:80', 'required_if:type,' . QuoteTypes::OTHER],
            ...$this->detailRules(),
        ]);

        // Le type saisi à la main n'a de sens que pour « Autre ».
        if (array_key_exists('type', $validated) && $validated['type'] !== QuoteTypes::OTHER) {
            $validated['custom_type'] = null;
        }

        $items = $validated['items'] ?? null;
        unset($validated['items']);

        // Validité de 30 jours par défaut, comme l'usage.
        $validated['valid_days'] = $validated['valid_days'] ?? 30;

        if ($items) {
            $validated = array_merge($validated, $this->totalsFor($items, $validated));
        } else {
            // Sans lignes, la remise et la TVA n'ont rien sur quoi s'appliquer.
            unset($validated['discount_type'], $validated['discount_value'], $validated['tax_rate']);
        }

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
                $quote = DB::transaction(function () use ($project, $validated, $items) {
                    $quote = $project->quotes()->create($validated);

                    if ($items) {
                        $this->replaceItems($quote, $items);
                    }

                    return $quote;
                });
                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 4) {
                    throw $e;
                }
            }
        }

        return response()->json($quote->load('items'), 201);
    }

    public function show(Request $request, Project $project, Quote $quote)
    {
        $this->authorize('view', $project);

        return response()->json($quote->load('items'));
    }

    public function update(Request $request, Project $project, Quote $quote)
    {
        $this->authorize('update', $project);

        // Un devis accepté ou refusé est figé : la facture en découle.
        if ($quote->status !== 'pending') {
            return response()->json(['message' => 'Ce devis a déjà été traité et ne peut plus être modifié.'], 409);
        }

        $validated = $request->validate([
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['nullable', Rule::in(Currencies::codes())],
            'type' => ['nullable', Rule::in(QuoteTypes::keys())],
            'custom_type' => ['nullable', 'string', 'max:80', 'required_if:type,' . QuoteTypes::OTHER],
            ...$this->detailRules(),
        ]);

        // Le type saisi à la main n'a de sens que pour « Autre ».
        if (array_key_exists('type', $validated) && $validated['type'] !== QuoteTypes::OTHER) {
            $validated['custom_type'] = null;
        }

        $items = $validated['items'] ?? null;
        unset($validated['items']);

        // Avec des lignes, le montant est toujours recalculé : on ignore celui du navigateur.
        $hasLines = $items !== null || $quote->items()->exists();
        if ($hasLines) {
            unset($validated['amount']);
            $lines = $items ?? $quote->items->map->only(['quantity', 'unit_price'])->all();
            $current = $quote->only(['discount_type', 'discount_value', 'tax_rate']);
            $validated = array_merge($validated, $this->totalsFor($lines, $validated + $current));
        }

        DB::transaction(function () use ($quote, $validated, $items) {
            $quote->update($validated);

            if ($items !== null) {
                $this->replaceItems($quote, $items);
            }
        });

        return response()->json($quote->fresh('items'));
    }

    private function detailRules(): array
    {
        return [
            'items' => ['sometimes', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:10000000000'],
            'discount_type' => ['nullable', Rule::in(['percent', 'fixed'])],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:10000000000'],
            'tax_rate' => ['nullable', Rule::in(QuoteTotals::TAX_RATES)],
            // Conditions du devis, toutes facultatives.
            'valid_days' => ['nullable', 'integer', 'between:1,365'],
            'delivery_delay' => ['nullable', 'string', 'max:255'],
            'deposit_percent' => ['nullable', 'numeric', 'between:0,100'],
            'payment_methods' => ['nullable', 'array', 'max:10'],
            'payment_methods.*' => ['string', 'distinct', Rule::in(PaymentMethods::ALL)],
            'payment_terms' => ['nullable', 'string', 'max:1000'],
            'terms' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** Colonnes de totaux à enregistrer pour des lignes et des réglages donnés. */
    private function totalsFor(array $items, array $settings): array
    {
        $type = $settings['discount_type'] ?? null;
        $value = (float) ($settings['discount_value'] ?? 0);
        $rate = (float) ($settings['tax_rate'] ?? 0);

        if ($type === 'percent' && $value > 100) {
            abort(422, 'La remise en pourcentage ne peut pas dépasser 100.');
        }

        $discounted = $type !== null && $value > 0;

        return [
            'discount_type' => $discounted ? $type : null,
            'discount_value' => $discounted ? $value : null,
            'tax_rate' => $rate,
            ...QuoteTotals::compute($items, $type, $value, $rate),
        ];
    }

    private function replaceItems(Quote $quote, array $items): void
    {
        $quote->items()->delete();

        foreach (array_values($items) as $position => $item) {
            $quote->items()->create([
                'position' => $position,
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit' => $item['unit'] ?? null,
                'unit_price' => $item['unit_price'],
            ]);
        }
    }
}
