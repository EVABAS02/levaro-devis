{{-- Facture complète : page en ligne et PDF (impression A4 du navigateur).
     Variables : $invoice, $preview (facultatif : aperçu dans le formulaire, sans bouton d'impression). La couleur du projet pilote le bandeau, l'en-tête du tableau et le total. --}}
@php
    $quote = $invoice->quote->loadMissing('items');
    $project = $quote->project;
    $client = $project->client;
    $owner = $project->user;
    $colors = \App\Support\InvoiceColors::shades($project->color);
    $filled = fn($value) => trim((string) $value) !== '';
    $money = fn($value) => number_format((float) $value, 0, ',', ' ') . ' ' . $invoice->currency;
    $quantity = fn($value) => \App\Support\QuoteTotals::quantity($value);
    $companyName = $owner->company_name ?: $owner->name;
    $isPaid = $invoice->status === 'paid';
    $issuedOn = $invoice->sent_at ?? ($invoice->created_at ?? now());
    $dueOn = $invoice->dueOn();
    // Échéance le jour même de la facture : on écrit « à réception » plutôt qu'une date.
    $dueOnReceipt = $dueOn->isSameDay($issuedOn);
    $direct = (bool) $invoice->direct;
    $preview = $preview ?? false;
    // Acompte déjà encaissé (facture directe) : déduit du solde dû.
    $received = min((float) ($invoice->deposit_received ?? 0), (float) $invoice->amount);
    $balance = (float) $invoice->amount - $received;
    $payable = $isPaid ? (float) $invoice->amount : $balance;
    $acceptedMethods = collect($quote->payment_methods ?? [])
        ->filter(fn($method) => $filled($method))
        ->implode(', ');
    $deposit =
        (float) $quote->deposit_percent > 0
            ? round(((float) $invoice->amount * (float) $quote->deposit_percent) / 100)
            : null;
    $hasSummary = (float) $quote->discount_amount > 0 || (float) $quote->tax_amount > 0;
@endphp
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Facture {{ $invoice->reference }}</title>
    <style>
        :root {
            --main: {{ $colors['main'] }};
            --on-main: {{ $colors['onMain'] }};
            --ink: {{ $colors['ink'] }};
            --tint: {{ $colors['tint'] }};
            --zebra: {{ $colors['zebra'] }};
            --line: {{ $colors['line'] }};
            --text: #1B1E1D;
            --muted: #5B6472;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Première page sans marge (le bandeau touche les bords) ; les suivantes gardent un espace en haut et en bas. */
        @page {
            size: A4;
            margin: 12mm 0;
        }

        @page :first {
            margin: 0;
        }

        html {
            background: #E5E7EB;
        }

        body {
            margin: 0;
            font-family: 'Helvetica Neue', Arial, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            color: var(--text);
        }

        p {
            margin: 0;
        }

        .toolbar {
            text-align: center;
            padding: 20px 16px 0;
        }

        .toolbar button {
            min-height: 44px;
            padding: 0 24px;
            border: 0;
            border-radius: 10px;
            background: var(--main);
            color: var(--on-main);
            font: inherit;
            font-weight: bold;
            cursor: pointer;
        }

        .toolbar button:focus-visible {
            outline: 3px solid var(--text);
            outline-offset: 3px;
        }

        .sheet {
            display: flex;
            flex-direction: column;
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            background: #FFFFFF;
            box-shadow: 0 8px 30px rgba(13, 27, 42, 0.18);
        }

        /* Bandeau */
        .band {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 22px 40px;
            background: var(--main);
            color: var(--on-main);
        }

        .logo-chip {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 10px;
            background: #FFFFFF;
        }

        .logo-chip img {
            display: block;
            max-height: 40px;
            max-width: 180px;
        }

        .brand-name {
            font-size: 22px;
            font-weight: bold;
        }

        .doc-title {
            margin: 0;
            font-size: 32px;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        /* Références */
        .meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 16px;
            margin: 0;
            padding: 14px 40px;
            border-bottom: 1px solid var(--line);
        }

        .meta dt,
        .label {
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .meta dd {
            margin: 2px 0 0;
            font-size: 15px;
            font-weight: bold;
        }

        /* Parties et montant */
        .parties {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 24px;
            padding: 22px 40px 0;
        }

        .party-name {
            font-weight: bold;
        }

        .party p {
            overflow-wrap: anywhere;
        }

        .party .label {
            margin-bottom: 6px;
        }

        .party .detail {
            color: #4A4D4B;
        }

        .amount-box {
            align-self: start;
            padding: 16px 18px;
            border-radius: 12px;
            background: var(--tint);
            color: var(--ink);
        }

        .amount-box .label {
            color: var(--ink);
        }

        .amount-box strong {
            display: block;
            margin-top: 4px;
            font-size: 24px;
            line-height: 1.2;
            white-space: nowrap;
        }

        .amount-box .due {
            margin-top: 6px;
            font-size: 13px;
        }

        /* Tableau */
        .lines-wrap {
            padding: 22px 40px 0;
        }

        table.lines {
            width: 100%;
            border-collapse: collapse;
        }

        .lines thead {
            display: table-header-group;
        }

        .lines th {
            padding: 11px 14px;
            background: var(--main);
            color: var(--on-main);
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 0.06em;
            text-align: right;
            text-transform: uppercase;
        }

        .lines th:first-child {
            border-radius: 10px 0 0 10px;
            text-align: left;
        }

        .lines th:last-child {
            border-radius: 0 10px 10px 0;
        }

        .lines td {
            padding: 12px 14px;
            vertical-align: top;
            text-align: right;
            white-space: nowrap;
        }

        .lines td:first-child {
            text-align: left;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .lines tbody tr {
            break-inside: avoid;
        }

        .lines tbody tr:nth-child(even) td {
            background: var(--zebra);
        }

        /* Totaux */
        .totals {
            width: 320px;
            margin: 16px 40px 0 auto;
            break-inside: avoid;
        }

        .totals .row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 4px 14px;
            color: #4A4D4B;
        }

        .totals .row span:last-child {
            white-space: nowrap;
        }

        .totals .grand {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-top: 8px;
            padding: 12px 14px;
            border-radius: 10px;
            background: var(--main);
            color: var(--on-main);
            font-weight: bold;
        }

        .totals .grand strong {
            font-size: 20px;
            white-space: nowrap;
        }

        /* Paiement, conditions, signature */
        .info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 28px;
            padding: 22px 40px 0;
            break-inside: avoid;
        }

        .info.single {
            grid-template-columns: 1fr;
        }

        .info h2 {
            margin: 0 0 8px;
            padding-bottom: 6px;
            border-bottom: 2px solid var(--main);
            font-size: 12px;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--ink);
        }

        .info p {
            margin-bottom: 4px;
            color: #4A4D4B;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .signature-row {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 24px;
            padding: 20px 40px 0;
        }

        .accepted {
            margin-top: 2px;
            font-size: 12px;
            color: #4A4D4B;
        }

        .sign-box {
            width: 240px;
            padding-top: 44px;
            border-bottom: 1px solid var(--muted);
        }

        .sign-col {
            display: flex;
            flex-direction: column;
        }

        .sign-client {
            flex: 1;
            max-width: 300px;
        }

        .sign-issuer {
            margin-left: auto;
        }

        .sign-box.has-image {
            display: flex;
            align-items: flex-end;
            justify-content: center;
            height: 72px;
            padding-top: 0;
        }

        .sign-box img {
            display: block;
            max-width: 100%;
            max-height: 68px;
        }

        .sign-caption {
            width: 240px;
            margin-top: 4px;
            font-size: 12px;
            color: var(--muted);
        }

        /* Fin de page : signature, remerciement et pied restent groupés et collés en bas de la dernière page. */
        .closing {
            margin-top: auto;
            break-inside: avoid;
        }

        .foot {
            padding: 14px 40px;
            background: var(--main);
            color: var(--on-main);
            text-align: center;
        }

        .thanks {
            margin-top: 20px;
            padding: 0 40px 16px;
            text-align: center;
            color: var(--muted);
        }

        .foot strong {
            display: block;
            font-size: 15px;
        }

        .foot span {
            display: block;
            margin-top: 2px;
            font-size: 12px;
            overflow-wrap: anywhere;
        }

        @media screen and (max-width: 820px) {
            html {
                background: #FFFFFF;
            }

            .sheet {
                width: 100%;
                min-height: 0;
                margin: 0;
                box-shadow: none;
            }

            .band,
            .meta,
            .parties,
            .lines-wrap,
            .info,
            .signature-row,
            .foot,
            .thanks {
                padding-left: 20px;
                padding-right: 20px;
            }

            .parties,
            .info {
                grid-template-columns: 1fr;
            }

            .doc-title {
                font-size: 24px;
            }

            .lines-wrap {
                overflow-x: auto;
            }

            table.lines {
                font-size: 13px;
            }

            .lines th,
            .lines td {
                padding: 10px 6px;
            }

            .lines th {
                font-size: 11px;
                letter-spacing: 0.03em;
            }

            .totals {
                width: auto;
                margin: 16px 20px 0;
            }

            .signature-row {
                flex-direction: column;
                align-items: flex-start;
            }

            .sign-issuer {
                margin-left: 0;
            }
        }

        @media print {

            html,
            body {
                background: #FFFFFF;
            }

            .no-print {
                display: none !important;
            }

            .sheet {
                width: 210mm;
                min-height: 296mm;
                margin: 0;
                box-shadow: none;
            }

            /* Espacements réduits à l'impression : une facture courante tient sur une seule page A4. */
            .band {
                padding-top: 16px;
                padding-bottom: 16px;
            }

            .meta {
                padding-top: 10px;
                padding-bottom: 10px;
            }

            .parties,
            .lines-wrap,
            .info {
                padding-top: 12px;
            }

            .lines td {
                padding-top: 6px;
                padding-bottom: 6px;
            }

            .signature-row {
                padding-top: 12px;
            }

            .sign-box {
                padding-top: 28px;
            }

            .sign-box.has-image {
                height: 48px;
                padding-top: 0;
            }

            .sign-box img {
                max-height: 44px;
            }

            .thanks {
                margin-top: 8px;
                padding-bottom: 10px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            * {
                transition: none !important;
                animation: none !important;
            }
        }
    </style>
</head>

<body>

    @unless ($preview)
        <div class="toolbar no-print">
            <button type="button" onclick="window.print()">Imprimer ou enregistrer en PDF</button>
        </div>
    @endunless

    <main class="sheet">

        <header class="band">
            @if ($filled($owner->logo_url))
                <span class="logo-chip"><img src="{{ $owner->logo_url }}" alt="Logo de {{ $companyName }}"></span>
            @else
                <span class="brand-name">{{ $companyName }}</span>
            @endif
            <h1 class="doc-title">Facture</h1>
        </header>

        <dl class="meta">
            <div>
                <dt>Référence</dt>
                <dd>{{ $invoice->reference }}</dd>
            </div>
            <div>
                <dt>Date d'émission</dt>
                <dd>{{ $issuedOn->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt>Échéance</dt>
                <dd>{{ $dueOnReceipt ? 'À réception' : $dueOn->format('d/m/Y') }}</dd>
            </div>
            @if (!$direct && $filled($quote->reference))
                <div>
                    <dt>Devis</dt>
                    <dd>{{ $quote->reference }}</dd>
                </div>
            @endif
        </dl>

        <section class="parties">
            <div class="party">
                <p class="label">Émis par</p>
                @include('partials.issuer', ['user' => $owner])
            </div>

            <div class="party">
                <p class="label">Facturé à</p>
                <p class="party-name">{{ $client->name }}</p>
                @if ($filled($client->company ?? null))
                    <p class="detail">{{ $client->company }}</p>
                @endif
                @if ($filled($client->address ?? null))
                    <p class="detail">{{ $client->address }}</p>
                @endif
                @if ($filled($client->phone))
                    <p class="detail">Tél : {{ $client->phone }}</p>
                @endif
                @if ($filled($client->email))
                    <p class="detail">{{ $client->email }}</p>
                @endif
            </div>

            <div class="amount-box">
                <p class="label">{{ $isPaid ? 'Facture réglée' : 'Montant à payer' }}</p>
                <strong>{{ $money($payable) }}</strong>
                @unless ($isPaid)
                    <p class="due">
                        {{ $dueOnReceipt ? 'à réception de la facture' : 'avant le ' . $dueOn->format('d/m/Y') }}</p>
                @endunless
            </div>
        </section>

        <section class="lines-wrap">
            <table class="lines">
                <thead>
                    <tr>
                        <th scope="col">Description</th>
                        <th scope="col">Qté</th>
                        <th scope="col">Prix unitaire</th>
                        <th scope="col">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($quote->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td>{{ $quantity($item->quantity) }}{{ $item->unit ? ' ' . $item->unit : '' }}</td>
                            <td>{{ $money($item->unit_price) }}</td>
                            <td>{{ $money($item->quantity * $item->unit_price) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td>{{ $project->name }}</td>
                            <td>1</td>
                            <td>{{ $money($invoice->amount) }}</td>
                            <td>{{ $money($invoice->amount) }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="totals">
            @if ($hasSummary && $quote->items->isNotEmpty())
                <div class="row"><span>Sous-total</span><span>{{ $money($quote->subtotal) }}</span></div>
                @if ((float) $quote->discount_amount > 0)
                    <div class="row">
                        <span>Remise{{ $quote->discount_type === 'percent' ? ' (' . $quantity($quote->discount_value) . ' %)' : '' }}</span>
                        <span>- {{ $money($quote->discount_amount) }}</span>
                    </div>
                @endif
                @if ((float) $quote->tax_amount > 0)
                    <div class="row"><span>TVA ({{ $quantity($quote->tax_rate) }}
                            %)</span><span>{{ $money($quote->tax_amount) }}</span></div>
                @endif
            @endif
            @if ($received > 0 && !$isPaid)
                <div class="row"><span>Total</span><span>{{ $money($invoice->amount) }}</span></div>
                <div class="row"><span>Acompte reçu</span><span>- {{ $money($received) }}</span></div>
            @endif
            <div class="grand">
                <span>{{ $isPaid ? 'Total réglé' : ($received > 0 ? 'Solde dû' : 'Total à payer') }}</span>
                <strong>{{ $money($payable) }}</strong>
            </div>
        </section>

        <section class="info {{ $filled($quote->terms) ? '' : 'single' }}">
            <div>
                <h2>Paiement</h2>
                @if ($quote->chosen_payment_method)
                    <p>Moyen de paiement choisi : {{ $quote->chosen_payment_method }}</p>
                @elseif ($direct && $filled($acceptedMethods))
                    <p>Moyens de paiement acceptés : {{ $acceptedMethods }}.</p>
                @endif
                @if (!$isPaid)
                    <p>{{ $dueOnReceipt ? 'À régler à réception de la facture.' : 'À régler avant le ' . $dueOn->format('d/m/Y') . '.' }}
                    </p>
                @endif
                @if ($deposit)
                    <p>Acompte à la commande ({{ $quantity($quote->deposit_percent) }} %) : {{ $money($deposit) }}.
                        Solde : {{ $money((float) $invoice->amount - $deposit) }}.</p>
                @endif
                @if ($filled($quote->payment_terms))
                    <p>{{ $quote->payment_terms }}</p>
                @endif
                @if ($filled($owner->payment_details))
                    <p>{{ $owner->payment_details }}</p>
                @endif
            </div>

            @if ($filled($quote->terms))
                <div>
                    <h2>Conditions</h2>
                    <p>{{ $quote->terms }}</p>
                </div>
            @endif
        </section>

        <div class="closing">
            <section class="signature-row">
                @if ($filled($quote->accepted_by_name))
                    <div class="sign-col sign-client">
                        @if ($filled($quote->accepted_signature))
                            <div class="sign-box has-image"><img src="{{ $quote->accepted_signature }}"
                                    alt="Signature du client"></div>
                            <p class="sign-caption">Signature du client</p>
                        @endif
                        <p class="accepted">Devis accepté par {{ $quote->accepted_by_name }}@if ($quote->responded_at)
                                le {{ $quote->responded_at->format('d/m/Y') }}
                            @endif (bon pour accord).</p>
                    </div>
                @endif
                <div class="sign-col sign-issuer">
                    <div class="sign-box @if ($filled($owner->signature)) has-image @endif">
                        @if ($filled($owner->signature))
                            <img src="{{ $owner->signature }}" alt="Signature de l'émetteur">
                        @endif
                    </div>
                    <p class="sign-caption">Signature de l'émetteur</p>
                </div>
            </section>

            <p class="thanks">Merci pour votre confiance.</p>

            <footer class="foot">
                <strong>{{ $companyName }}</strong>
                <span>
                    {{ collect([$owner->phone, $owner->email])->filter(fn($value) => $filled($value))->implode(' · ') }}
                </span>
            </footer>
        </div>

    </main>

</body>

</html>
