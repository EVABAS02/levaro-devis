<!DOCTYPE html>
<html>
<body style="font-family: sans-serif; background: #F5F0E6; padding: 40px 0;">
  <div style="max-width: 480px; margin: 0 auto; background: white; border-radius: 16px; padding: 32px;">
    <h1 style="font-size: 20px; color: #1B1E1D;">Devis décliné</h1>
    <p style="color: #4A4D4B; font-size: 15px; line-height: 1.6;">
      Le client <strong>{{ $quote->project->client->name }}</strong> a décliné le devis
      <strong>{{ $quote->reference }}</strong> ({{ number_format($quote->amount, 0, ',', ' ') }} {{ $quote->currency }}).
    </p>
    <p style="background: #F6E3E0; color: #B23A2E; padding: 14px 18px; border-radius: 10px; font-size: 14px;">
      Raison : {{ $quote->decline_reason }}
    </p>
  </div>
</body>
</html>
