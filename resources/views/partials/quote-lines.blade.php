{{-- Tableau des lignes d'un devis, avec sous-total, remise et TVA. Styles en ligne : utilisé dans les emails et le portail.
     Variables : $quote (avec items), $colors (teintes de InvoiceColors), $fallbackLabel (libellé si le devis n'a pas de lignes) --}}
@php
    $money = fn($value) => number_format((float) $value, 0, ',', ' ') . ' ' . $quote->currency;
    $head =
        'padding:0 0 8px; font-size:12px; color:#8A8D8B; text-transform:uppercase; letter-spacing:0.04em; border-bottom:1px solid #E3DDCC;';
    $cell = 'padding:12px 0; font-size:14px; color:#1B1E1D; border-bottom:1px solid #F1F0EA; vertical-align:top;';
    $sumLabel = 'padding:6px 0 0; font-size:13px; color:#4A4D4B;';
    $sumValue = 'padding:6px 0 0; font-size:13px; color:#4A4D4B;';
@endphp

@if ($quote->items->isEmpty())
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
        <tr>
            <td style="{{ $head }}">Description</td>
            <td align="right" style="{{ $head }}">Montant</td>
        </tr>
        <tr>
            <td style="{{ $cell }}">{{ $fallbackLabel }}</td>
            <td align="right" style="{{ $cell }}">{{ $money($quote->amount) }}</td>
        </tr>
    </table>
@else
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
        <tr>
            <td style="{{ $head }}">Description</td>
            <td align="right" style="{{ $head }} padding-left:8px;">Qté</td>
            <td align="right" style="{{ $head }} padding-left:8px;">Prix unitaire</td>
            <td align="right" style="{{ $head }} padding-left:8px;">Total</td>
        </tr>
        @foreach ($quote->items as $item)
            <tr>
                <td style="{{ $cell }}">{{ $item->description }}</td>
                <td align="right" style="{{ $cell }} padding-left:8px; white-space:nowrap;">
                    {{ \App\Support\QuoteTotals::quantity($item->quantity) }}{{ $item->unit ? ' ' . $item->unit : '' }}
                </td>
                <td align="right" style="{{ $cell }} padding-left:8px; white-space:nowrap;">
                    {{ $money($item->unit_price) }}</td>
                <td align="right" style="{{ $cell }} padding-left:8px; white-space:nowrap;">
                    {{ $money($item->quantity * $item->unit_price) }}</td>
            </tr>
        @endforeach
    </table>

    @if ((float) $quote->discount_amount > 0 || (float) $quote->tax_amount > 0)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
            style="border-collapse:collapse; margin-top:4px;">
            <tr>
                <td align="right" style="{{ $sumLabel }}">Sous-total</td>
                <td align="right" width="130" style="{{ $sumValue }} white-space:nowrap;">
                    {{ $money($quote->subtotal) }}</td>
            </tr>
            @if ((float) $quote->discount_amount > 0)
                <tr>
                    <td align="right" style="{{ $sumLabel }}">
                        Remise{{ $quote->discount_type === 'percent' ? ' (' . \App\Support\QuoteTotals::quantity($quote->discount_value) . ' %)' : '' }}
                    </td>
                    <td align="right" width="130" style="{{ $sumValue }} white-space:nowrap;">-
                        {{ $money($quote->discount_amount) }}</td>
                </tr>
            @endif
            @if ((float) $quote->tax_amount > 0)
                <tr>
                    <td align="right" style="{{ $sumLabel }}">TVA
                        ({{ \App\Support\QuoteTotals::quantity($quote->tax_rate) }} %)</td>
                    <td align="right" width="130" style="{{ $sumValue }} white-space:nowrap;">
                        {{ $money($quote->tax_amount) }}</td>
                </tr>
            @endif
        </table>
    @endif
@endif
