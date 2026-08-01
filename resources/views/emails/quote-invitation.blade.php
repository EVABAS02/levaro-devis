<!DOCTYPE html>
<html>
<body style="font-family: sans-serif; background: #F5F0E6; padding: 40px 0;">
  <div style="max-width: 480px; margin: 0 auto; background: white; border-radius: 16px; padding: 32px;">
    <h1 style="font-size: 20px; color: #1B1E1D;">Vous avez reçu un devis</h1>
    <p style="color: #4A4D4B; font-size: 15px; line-height: 1.6;">
      {{ $invitation->project->user->name }} vous a envoyé un devis pour le projet
      <strong>{{ $invitation->project->name }}</strong>, d'un montant de
      <strong>{{ number_format($quote->amount, 0, ',', ' ') }} {{ $quote->currency }}</strong>.
    </p>
    <p style="text-align: center; margin: 32px 0;">
      <a href="{{ $portalUrl }}" style="background: #0F5257; color: white; padding: 14px 28px; border-radius: 10px; text-decoration: none; font-weight: 500;">
        Consulter le devis
      </a>
    </p>
    <p style="color: #8A8D8B; font-size: 13px;">Ce lien expire dans 14 jours.</p>
  </div>
</body>
</html>
