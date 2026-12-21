<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body
    style="margin: 0; padding: 0; background-color: #FFF3E0; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;">
    <table width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color: #FFF3E0; padding: 40px 0;">
        <tr>
            <td align="center">
                <table width="100%" border="0" cellspacing="0" cellpadding="0"
                    style="max-width: 500px; background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
                    <tr>
                        <td style="padding: 40px 36px;">
                            <div
                                style="font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: #00897B; margin-bottom: 8px;">
                                {{ \App\Support\QuoteTypes::label($quote->type, $quote->custom_type) }}</div>
                            <h1 style="font-size: 22px; color: #1B1E1D; margin: 0 0 16px 0; font-weight: 700;">Vous avez
                                reçu un devis</h1>
                            <p style="color: #4A4D4B; font-size: 15px; line-height: 1.6; margin: 0 0 28px 0;">
                                <strong style="color: #1B1E1D;">{{ $invitation->project->user->name }}</strong> vous a
                                envoyé un devis pour le projet
                                <strong style="color: #1B1E1D;">{{ $invitation->project->name }}</strong>, d'un montant
                                de
                                <strong style="color: #00897B;">{{ number_format($quote->amount, 0, ',', ' ') }}
                                    {{ $quote->currency }}</strong>.
                            </p>

                            @if ($quote->valid_days)
                                <p style="color: #4A4D4B; font-size: 14px; margin: 0 0 8px 0;">Devis valable jusqu'au
                                    {{ $quote->created_at->copy()->addDays($quote->valid_days)->format('d/m/Y') }}.</p>
                            @endif

                            <!-- Bouton d'action en Coral (#FF6F61) -->
                            <div style="text-align: center; margin: 32px 0;">
                                <a href="{{ $portalUrl }}"
                                    style="background: #FF6F61; color: white; padding: 14px 32px; border-radius: 10px; text-decoration: none; font-weight: 600; display: inline-block; font-size: 15px; box-shadow: 0 4px 12px rgba(255, 111, 97, 0.3);">
                                    Consulter le devis
                                </a>
                            </div>

                            <p
                                style="color: #8A8D8B; font-size: 13px; margin: 0; border-top: 1px solid #FFF3E0; padding-top: 20px; text-align: center;">
                                Ce lien expire dans 14 jours.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
