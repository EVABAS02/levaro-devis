{{-- Email de facture : un résumé et un bouton vers la facture complète (invoices.show).
     Les messageries n'acceptent que des mises en page simples, la facture A4 est donc sur la page en ligne.
     Variables : $invoice, $onlineUrl (lien signé, facultatif). --}}
@php
    $quote = $invoice->quote;
    $project = $quote->project;
    $client = $project->client;
    $owner = $project->user;
    $colors = \App\Support\InvoiceColors::shades($project->color);
    $filled = fn($value) => trim((string) $value) !== '';
    $companyName = $owner->company_name ?: $owner->name;
    $dueOn = $invoice->dueOn();
    // Facture directe avec acompte déjà reçu : on annonce le solde.
    $received = min((float) ($invoice->deposit_received ?? 0), (float) $invoice->amount);
    $payable = $invoice->status === 'paid' ? (float) $invoice->amount : (float) $invoice->amount - $received;
    $dueOnReceipt = $dueOn->isSameDay($invoice->sent_at ?? ($invoice->created_at ?? now()));
    $label = 'margin:0 0 4px; font-size:12px; color:#5B6472; text-transform:uppercase; letter-spacing:0.04em;';
@endphp
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture {{ $invoice->reference }}</title>
</head>

<body style="margin:0; padding:0; background:#F5F0E6; font-family: 'Helvetica Neue', Arial, sans-serif;">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F0E6; padding:32px 16px;">
        <tr>
            <td align="center">

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                    style="max-width:600px; background:#FFFFFF; border-radius:16px; overflow:hidden;">

                    <!-- Bandeau -->
                    <tr>
                        <td style="background:{{ $colors['main'] }}; padding:28px 36px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td>
                                        <span
                                            style="font-size:20px; font-weight:bold; color:{{ $colors['onMain'] }};">{{ $companyName }}</span>
                                    </td>
                                    <td align="right"
                                        style="font-size:13px; font-weight:bold; color:{{ $colors['onMain'] }}; text-transform:uppercase; letter-spacing:0.08em;">
                                        Facture</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Message -->
                    <tr>
                        <td style="padding:28px 36px 0;">
                            <p style="margin:0 0 12px; font-size:15px; color:#1B1E1D;">Bonjour {{ $client->name }},</p>
                            <p style="margin:0; font-size:14px; color:#4A4D4B; line-height:1.6;">
                                Voici votre facture <strong>{{ $invoice->reference }}</strong> pour le projet
                                « {{ $project->name }} ».</p>
                        </td>
                    </tr>

                    <!-- Montant et échéance -->
                    <tr>
                        <td style="padding:20px 36px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                                style="background:{{ $colors['tint'] }}; border-radius:12px;">
                                <tr>
                                    <td style="padding:18px 20px;">
                                        <p
                                            style="margin:0 0 4px; font-size:12px; color:{{ $colors['ink'] }}; text-transform:uppercase; letter-spacing:0.04em;">
                                            {{ $received > 0 && $invoice->status !== 'paid' ? 'Solde dû' : 'Total à payer' }}
                                        </p>
                                        <p
                                            style="margin:0; font-size:26px; color:{{ $colors['ink'] }}; font-weight:bold;">
                                            {{ number_format($payable, 0, ',', ' ') }}
                                            {{ $invoice->currency }}
                                        </p>
                                        <p style="margin:6px 0 0; font-size:13px; color:{{ $colors['ink'] }};">À
                                            régler
                                            {{ $dueOnReceipt ? 'à réception de la facture' : 'avant le ' . $dueOn->format('d/m/Y') }}
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    @if ($filled($owner->payment_details) || $quote->chosen_payment_method)
                        <!-- Règlement -->
                        <tr>
                            <td style="padding:20px 36px 0;">
                                <p style="{{ $label }}">Règlement</p>
                                @if ($quote->chosen_payment_method)
                                    <p style="margin:0 0 6px; font-size:13px; color:#4A4D4B; line-height:1.6;">
                                        Moyen de paiement choisi : {{ $quote->chosen_payment_method }}</p>
                                @endif
                                @if ($filled($owner->payment_details))
                                    <p style="margin:0; font-size:13px; color:#4A4D4B; line-height:1.6;">
                                        {!! nl2br(e($owner->payment_details)) !!}</p>
                                @endif
                            </td>
                        </tr>
                    @endif

                    @if (!empty($onlineUrl))
                        <!-- Bouton -->
                        <tr>
                            <td align="center" style="padding:28px 36px 0;">
                                <a href="{{ $onlineUrl }}"
                                    style="display:inline-block; padding:14px 28px; background:{{ $colors['main'] }}; color:{{ $colors['onMain'] }}; font-size:15px; font-weight:bold; text-decoration:none; border-radius:10px;">Voir
                                    la facture en ligne</a>
                                <p style="margin:12px 0 0; font-size:12px; color:#5B6472;">Vous pourrez l'imprimer ou
                                    l'enregistrer en PDF depuis cette page. Le lien reste valable
                                    {{ \App\Services\InvoiceSender::LINK_DAYS }} jours.</p>
                            </td>
                        </tr>
                    @endif

                    <!-- Pied -->
                    <tr>
                        <td style="padding:28px 36px 32px;">
                            <p style="margin:0; font-size:13px; color:#5B6472; text-align:center;">Merci pour votre
                                confiance.</p>
                            <p style="margin:6px 0 0; font-size:12px; color:#5B6472; text-align:center;">
                                {{ $companyName }}</p>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>

</html>
