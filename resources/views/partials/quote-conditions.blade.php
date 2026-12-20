{{-- Conditions d'un devis : validité, délai, acompte et règlement, réserves.
     Variables : $quote, $user (l'émetteur). Rien ne s'affiche si aucune condition n'est renseignée. --}}
@php
    $filled = fn($value) => trim((string) $value) !== '';
    $money = fn($value) => number_format((float) $value, 0, ',', ' ') . ' ' . $quote->currency;
    $validUntil = $quote->valid_days ? $quote->created_at->copy()->addDays($quote->valid_days) : null;
    $deposit =
        (float) $quote->deposit_percent > 0
            ? round(((float) $quote->amount * (float) $quote->deposit_percent) / 100)
            : null;
    $title = 'margin:0 0 4px; font-size:12px; color:#8A8D8B; text-transform:uppercase; letter-spacing:0.04em;';
    $text = 'margin:0 0 14px; font-size:13px; color:#4A4D4B; line-height:1.6; white-space:pre-line;';
    $hasAny =
        $validUntil ||
        $filled($quote->delivery_delay) ||
        $deposit ||
        !empty($quote->payment_methods) ||
        $filled($quote->payment_terms) ||
        $filled($user->payment_details) ||
        $filled($quote->terms);
@endphp

@if ($hasAny)
    <div style="margin-top:24px; padding-top:18px; border-top:1px solid #E3DDCC;">
        @if ($validUntil)
            <p style="{{ $title }}">Validité</p>
            <p style="{{ $text }}">Ce devis est valable jusqu'au {{ $validUntil->format('d/m/Y') }}
                ({{ $quote->valid_days }} jours).</p>
        @endif

        @if ($filled($quote->delivery_delay))
            <p style="{{ $title }}">Délai de livraison ou d'exécution</p>
            <p style="{{ $text }}">{{ $quote->delivery_delay }}</p>
        @endif

        @if ($deposit || !empty($quote->payment_methods) || $filled($quote->payment_terms) || $filled($user->payment_details))
            <p style="{{ $title }}">Conditions de paiement</p>
            @if ($deposit)
                <p style="{{ $text }}">Acompte à la commande
                    ({{ \App\Support\QuoteTotals::quantity($quote->deposit_percent) }} %) :
                    {{ $money($deposit) }}. Solde : {{ $money((float) $quote->amount - $deposit) }}.</p>
            @endif
            @if (!empty($quote->payment_methods))
                <p style="{{ $text }}">Moyens de paiement acceptés :
                    {{ implode(', ', $quote->payment_methods) }}.</p>
            @endif
            @if ($filled($quote->payment_terms))
                <p style="{{ $text }}">{{ $quote->payment_terms }}</p>
            @endif
            @if ($filled($user->payment_details))
                <p style="{{ $text }}">Règlement : {{ $user->payment_details }}</p>
            @endif
        @endif

        @if ($filled($quote->terms))
            <p style="{{ $title }}">Réserves et exclusions</p>
            <p style="{{ $text }}">{{ $quote->terms }}</p>
        @endif
    </div>
@endif
