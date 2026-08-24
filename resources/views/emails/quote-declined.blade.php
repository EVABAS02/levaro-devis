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
              <div style="font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: #FF6F61; margin-bottom: 8px;">Mise à jour devis</div>
              <h1 style="font-size: 22px; color: #1B1E1D; margin: 0 0 16px 0; font-weight: 700;">Devis décliné</h1>
              <p style="color: #4A4D4B; font-size: 15px; line-height: 1.6; margin: 0 0 24px 0;">
                Le client <strong style="color: #1B1E1D;">{{ $quote->project->client->name }}</strong> a décliné le devis
                <strong style="color: #1B1E1D;">{{ $quote->reference }}</strong> (<span style="font-weight: 600; color: #1B1E1D;">{{ number_format($quote->amount, 0, ',', ' ') }} {{ $quote->currency }}</span>).
              </p>

              <!-- Alerte raison en Coral (#FF6F61) -->
              <div style="background: #FFF3E0; border-left: 4px solid #FF6F61; color: #1B1E1D; padding: 16px 18px; border-radius: 0 10px 10px 0; font-size: 14px; line-height: 1.5;">
                <strong style="display: block; font-size: 11px; text-transform: uppercase; margin-bottom: 4px; letter-spacing: 0.5px; color: #FF6F61;">Raison :</strong>
                {{ $quote->decline_reason }}
              </div>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
