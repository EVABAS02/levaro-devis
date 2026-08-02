<!DOCTYPE html>
<html>
<body style="font-family: sans-serif; background: #F5F0E6; padding: 40px 0;">
  <div style="max-width: 480px; margin: 0 auto; background: white; border-radius: 16px; padding: 32px;">
    <h1 style="font-size: 20px; color: #1B1E1D;">Votre facture</h1>
    <p style="color: #4A4D4B; font-size: 15px; line-height: 1.6;">
      Facture <strong>{{ $invoice->reference }}</strong><br>
      Projet : <strong>{{ $invoice->quote->project->name }}</strong>
    </p>
    <p style="font-size: 28px; font-weight: bold; color: #0F5257; margin: 24px 0;">
      {{ number_format($invoice->amount, 0, ',', ' ') }} {{ $invoice->currency }}
    </p>
    <p style="color: #8A8D8B; font-size: 13px;">Merci pour votre confiance.</p>
  </div>
</body>
</html>
