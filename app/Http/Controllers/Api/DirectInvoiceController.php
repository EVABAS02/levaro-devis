<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\User;
use App\Services\InvoiceSender;
use App\Support\Currencies;
use App\Support\InvoiceColors;
use App\Support\InvoiceNumbers;
use App\Support\PaymentMethods;
use App\Support\QuoteTotals;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Facture directe : pour un client sans téléphone ni e-mail qui veut seulement une facture sur papier ou en PDF.
 * Pas de devis envoyé, pas de portail : le client, le projet, un devis déjà accepté (nécessaire au
 * modèle de données) et la facture sont créés en une seule fois.
 */
class DirectInvoiceController extends Controller
{
    /** Échéances proposées, en jours après la date de la facture. 0 veut dire « à réception ». */
    public const DUE_CHOICES = [0, 7, 15, 30];

    public function store(Request $request, InvoiceSender $sender): JsonResponse
    {
        $data = $this->validated($request, strict: true);
        $user = $request->user();

        // Deux créations simultanées peuvent viser le même numéro : on retente avec le suivant.
        for ($attempt = 0;; $attempt++) {
            try {
                $invoice = DB::transaction(fn() => $this->create($user, $data));
                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 3) {
                    throw $e;
                }
            }
        }

        $client = $invoice->quote->project->client;

        return response()->json([
            'message' => 'Facture ' . $invoice->reference . ' créée.',
            'invoice' => [
                'id' => $invoice->id,
                'reference' => $invoice->reference,
                'amount' => $invoice->amount,
                'currency' => $invoice->currency,
                'due_date' => $invoice->due_date->toDateString(),
            ],
            'project_id' => $invoice->quote->project_id,
            'quote_id' => $invoice->quote_id,
            'client_has_email' => filled($client->email),
            'invoice_url' => $sender->onlineUrl($invoice),
        ], 201);
    }

    /** HTML de la vraie page de facture pour les données saisies, sans rien enregistrer. */
    public function preview(Request $request): JsonResponse
    {
        $data = $this->validated($request, strict: false);
        $user = $request->user();

        $client = new Client([
            'name' => $data['client_name'] ?? null ?: 'Nom du client',
            'email' => $data['client_email'] ?? null,
            'phone' => $data['client_phone'] ?? null,
            'address' => $data['client_address'] ?? null,
        ]);
        $project = new Project([
            'name' => $data['name'] ?? null,
            'currency' => $data['currency'] ?? 'XOF',
            'color' => $data['color'] ?? null,
        ]);
        $project->setRelation('user', $user);
        $project->setRelation('client', $client);

        $totals = QuoteTotals::columnsFor($data['items'], $data);
        $quote = new Quote([
            ...$totals,
            'currency' => $project->currency,
            'terms' => $data['terms'] ?? null,
            'payment_terms' => $data['payment_terms'] ?? null,
            'payment_methods' => $data['payment_methods'] ?? null,
        ]);
        $quote->setRelation('project', $project);
        $quote->setRelation('items', collect($data['items'])->values()->map(
            fn(array $item, int $position) => new QuoteItem([
                'position' => $position,
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit' => $item['unit'] ?? null,
                'unit_price' => $item['unit_price'],
            ])
        ));

        $issued = $this->issuedOn($data);
        $invoice = new Invoice([
            'reference' => InvoiceNumbers::next($user->id),
            'amount' => $totals['amount'],
            // Pendant la saisie, un acompte trop grand est simplement plafonné : l'erreur est donnée à l'enregistrement.
            'deposit_received' => $this->depositReceived($data, (float) $totals['amount'], strict: false),
            'currency' => $project->currency,
            'status' => 'sent',
            'direct' => true,
            'sent_at' => $issued,
            'due_date' => $issued->copy()->addDays($this->dueDays($data))->toDateString(),
        ]);
        $invoice->setRelation('quote', $quote);

        return response()->json([
            'html' => view('invoices.show', ['invoice' => $invoice, 'preview' => true])->render(),
        ]);
    }

    private function create(User $user, array $data): Invoice
    {
        $totals = QuoteTotals::columnsFor($data['items'], $data);
        $issued = $this->issuedOn($data);
        $deposit = $this->depositReceived($data, (float) $totals['amount'], strict: true);
        $reference = InvoiceNumbers::next($user->id);

        $client = $user->clients()->create([
            'name' => trim($data['client_name']),
            'email' => $data['client_email'] ?? null,
            'phone' => $data['client_phone'] ?? null,
            'address' => $data['client_address'] ?? null,
        ]);

        $project = $user->projects()->create([
            'client_id' => $client->id,
            'name' => trim($data['name']),
            'currency' => $data['currency'] ?? 'XOF',
            'color' => $data['color'] ?? null,
        ]);

        $quote = $project->quotes()->create([
            ...$totals,
            // Préfixe à part : la numérotation des devis (DEV-) n'a pas de trou à cause des factures directes.
            'reference' => 'DIR-' . Str::after($reference, 'FAC-'),
            'currency' => $project->currency,
            'terms' => $data['terms'] ?? null,
            'payment_terms' => $data['payment_terms'] ?? null,
            'payment_methods' => $data['payment_methods'] ?? null,
            'status' => 'accepted',
            'responded_at' => $issued,
        ]);

        foreach (array_values($data['items']) as $position => $item) {
            $quote->items()->create([
                'position' => $position,
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit' => $item['unit'] ?? null,
                'unit_price' => $item['unit_price'],
            ]);
        }

        return $quote->invoice()->create([
            'reference' => $reference,
            'amount' => $totals['amount'],
            'deposit_received' => $deposit,
            'currency' => $project->currency,
            // Un acompte égal au total veut dire que la facture est déjà réglée.
            'status' => $deposit !== null && $deposit >= (float) $totals['amount'] ? 'paid' : 'sent',
            'direct' => true,
            'sent_at' => $issued,
            'due_date' => $issued->copy()->addDays($this->dueDays($data))->toDateString(),
        ]);
    }

    /** Acompte déjà reçu : null s'il n'y en a pas. Au-delà du total, refusé à l'enregistrement, plafonné dans l'aperçu. */
    private function depositReceived(array $data, float $total, bool $strict): ?float
    {
        $deposit = round((float) ($data['deposit_received'] ?? 0), 2);

        if ($deposit <= 0) {
            return null;
        }

        if ($deposit > $total) {
            abort_if($strict, 422, "L'acompte reçu ne peut pas dépasser le total de la facture.");

            return $total;
        }

        return $deposit;
    }

    private function issuedOn(array $data): Carbon
    {
        return isset($data['issued_on'])
            ? Carbon::createFromFormat('Y-m-d', $data['issued_on'], config('app.timezone'))->startOfDay()
            : now()->startOfDay();
    }

    private function dueDays(array $data): int
    {
        return (int) ($data['due_days'] ?? Invoice::DUE_DAYS);
    }

    /**
     * Pour l'aperçu (strict = false), le nom du client et de l'objet peuvent encore être vides
     * pendant la saisie : seules les lignes doivent être valides.
     */
    private function validated(Request $request, bool $strict): array
    {
        return $request->validate($this->rules($strict));
    }

    /** Règles de validation, séparées pour pouvoir être testées sans passer par une requête. */
    public function rules(bool $strict): array
    {
        $required = $strict ? 'required' : 'nullable';

        return [
            'name' => [$required, 'string', 'max:255'],
            'client_name' => [$required, 'string', 'max:255'],
            'client_email' => ['nullable', 'email', 'max:255'],
            'client_phone' => ['nullable', 'string', 'max:30'],
            'client_address' => ['nullable', 'string', 'max:255'],
            'currency' => ['nullable', Rule::in(Currencies::codes())],
            'color' => ['nullable', Rule::in(InvoiceColors::PALETTE)],
            'issued_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before_or_equal:' . now()->addYear()->toDateString()],
            'due_days' => ['nullable', 'integer', Rule::in(self::DUE_CHOICES)],
            'terms' => ['nullable', 'string', 'max:2000'],
            'payment_terms' => ['nullable', 'string', 'max:1000'],
            'payment_methods' => ['nullable', 'array', 'max:' . count(PaymentMethods::ALL)],
            'payment_methods.*' => ['string', 'distinct', Rule::in(PaymentMethods::ALL)],
            'deposit_received' => ['nullable', 'numeric', 'min:0', 'max:10000000000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:10000000000'],
            'discount_type' => ['nullable', Rule::in(['percent', 'fixed'])],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:10000000000'],
            'tax_rate' => ['nullable', Rule::in(QuoteTotals::TAX_RATES)],
        ];
    }
}
