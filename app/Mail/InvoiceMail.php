<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

@php $colors = \App\Support\InvoiceColors::shades($invoice->quote->project->color); @endphp

<body style="margin:0; padding:0; background:#F5F0E6; font-family: 'Helvetica Neue', Arial, sans-serif;">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F0E6; padding:32px 16px;">
        <tr>
            <td align="center">

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                    style="max-width:560px; background:#FFFFFF; border-radius:16px; overflow:hidden;">
                    <!-- En-tête -->
                    <tr>
                        <td style="background:{{ $colors['main'] }}; padding:28px 36px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td>
                                        @if ($invoice->quote->project->user->logo_url)
                                        <img src="{{ $invoice->quote->project->user->logo_url }}" alt="Logo"
                                            style="max-height:32px; display:block;">
                                        @else
                                        <span
                                            style="font-size:20px; font-weight:bold; color:#FFFFFF;">{{ $invoice->quote->project->user->company_name ?? $invoice->quote->project->user->name }}</span>
                                        @endif
                                    </td>
                                    <td align="right"
                                        style="font-size:12px; color:{{ $colors['label'] }}; text-transform:uppercase; letter-spacing:0.05em;">
                                        Facture</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Référence + date -->
                    <tr>
                        <td style="padding:28px 36px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td>
                                        <p
                                            style="margin:0; font-size:12px; color:#8A8D8B; text-transform:uppercase; letter-spacing:0.04em;">
                                            Référence</p>
                                        <p style="margin:4px 0 0; font-size:16px; font-weight:bold; color:#1B1E1D;">
                                            {{ $invoice->reference }}
                                        </p>
                                    </td>
                                    <td align="right">
                                        <p
                                            style="margin:0; font-size:12px; color:#8A8D8B; text-transform:uppercase; letter-spacing:0.04em;">
                                            Date</p>
                                        <p style="margin:4px 0 0; font-size:16px; color:#1B1E1D;">
                                            {{ $invoice->sent_at?->format('d/m/Y') ?? now()->format('d/m/Y') }}
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Bloc Émis par / Facturé à -->
                    <tr>
                        <td style="padding:24px 36px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td width="50%" style="vertical-align:top; padding-right:12px;">
                                        <p
                                            style="margin:0 0 6px; font-size:12px; color:#8A8D8B; text-transform:uppercase; letter-spacing:0.04em;">
                                            Émis par</p>
                                        <p style="margin:0; font-size:14px; color:#1B1E1D; font-weight:bold;">
                                            {{ $invoice->quote->project->user->name }}
                                        </p>
                                        <p style="margin:2px 0 0; font-size:13px; color:#4A4D4B; word-break:break-all;">
                                            {{ $invoice->quote->project->user->email }}
                                        </p>
                                    </td>
                                    <td width="50%" style="vertical-align:top;">
                                        <p
                                            style="margin:0 0 6px; font-size:12px; color:#8A8D8B; text-transform:uppercase; letter-spacing:0.04em;">
                                            Facturé à</p>
                                        <p style="margin:0; font-size:14px; color:#1B1E1D; font-weight:bold;">
                                            {{ $invoice->quote->project->client->name }}
                                        </p>
                                        <p style="margin:2px 0 0; font-size:13px; color:#4A4D4B; word-break:break-all;">
                                            {{ $invoice->quote->project->client->email }}
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Tableau de détail -->
                    <tr>
                        <td style="padding:28px 36px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                                style="border-collapse:collapse;">
                                <tr>
                                    <td
                                        style="padding:0 0 8px; font-size:12px; color:#8A8D8B; text-transform:uppercase; letter-spacing:0.04em; border-bottom:1px solid #E3DDCC;">
                                        Description</td>
                                    <td align="right"
                                        style="padding:0 0 8px; font-size:12px; color:#8A8D8B; text-transform:uppercase; letter-spacing:0.04em; border-bottom:1px solid #E3DDCC;">
                                        Montant</td>
                                </tr>
                                <tr>
                                    <td
                                        style="padding:14px 0; font-size:14px; color:#1B1E1D; border-bottom:1px solid #F1F0EA;">
                                        {{ $invoice->quote->project->name }}
                                    </td>
                                    <td align="right"
                                        style="padding:14px 0; font-size:14px; color:#1B1E1D; border-bottom:1px solid #F1F0EA;">
                                        {{ number_format($invoice->amount, 0, ',', ' ') }} {{ $invoice->currency }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Total -->
                    <tr>
                        <td style="padding:20px 36px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                                style="background:{{ $colors['tint'] }}; border-radius:12px;">
                                <tr>
                                    <td style="padding:18px 20px; font-size:14px; color:{{ $colors['main'] }}; font-weight:bold;">
                                        Total à payer</td>
                                    <td align="right"
                                        style="padding:18px 20px; font-size:24px; color:{{ $colors['main'] }}; font-weight:bold;">
                                        {{ number_format($invoice->amount, 0, ',', ' ') }} {{ $invoice->currency }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding:28px 36px 32px;">
                            <p style="margin:0; font-size:13px; color:#8A8D8B; text-align:center;">Merci pour votre
                                confiance.</p>
                            <p style="margin:6px 0 0; font-size:12px; color:#B4B2A9; text-align:center;">
                                {{ $invoice->quote->project->user->company_name ?? $invoice->quote->project->user->name }}
                            </p>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>

</html>
