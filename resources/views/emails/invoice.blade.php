<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin: 0; padding: 0; background-color: #FFF3E0; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;">
  <table width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color: #FFF3E0; padding: 40px 0;">
    <tr>
      <td align="center">
        <table width="100%" border="0" cellspacing="0" cellpadding="0" style="max-width: 500px; background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
          <tr>
            <td style="padding: 40px 36px;">
              <div style="font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: #00897B; margin-bottom: 8px;">Facture officielle</div>
              <h1 style="font-size: 22px; color: #1B1E1D; margin: 0 0 16px 0; font-weight: 700;">Votre facture</h1>
              <p style="color: #4A4D4B; font-size: 15px; line-height: 1.6; margin: 0 0 24px 0;">
                Facture <strong style="color: #1B1E1D;">{{ $invoice->reference }}</strong><br>
                Projet : <strong style="color: #1B1E1D;">{{ $invoice->quote->project->name }}</strong>
              </p>

              <!-- Bloc montant mis en valeur en Teal -->
              <div style="background: #FAFAF8; border-radius: 12px; padding: 20px; margin-bottom: 24px; border: 1px solid #EFECE6;">
                <div style="font-size: 11px; color: #8A8D8B; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 4px;">Montant total</div>
                <div style="font-size: 32px; font-weight: 800; color: #00897B; letter-spacing: -0.5px;">
                  {{ number_format($invoice->amount, 0, ',', ' ') }} <span style="font-size: 18px; font-weight: 600;">{{ $invoice->currency }}</span>
                </div>
              </div>

              <p style="color: #8A8D8B; font-size: 13px; margin: 0; border-top: 1px solid #EFECE6; padding-top: 20px;">Merci pour votre confiance.</p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
