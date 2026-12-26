<?php

namespace App\Support;

class QuoteTotals
{
    public const TAX_RATES = [0, 18];

    /**
     * Calcule les totaux d'un devis. Le serveur est la seule source des montants :
     * le navigateur n'envoie que les lignes, la remise et le taux de TVA.
     *
     * Ordre : sous-total, remise, TVA sur le montant remisé, total.
     * Les calculs se font en centimes entiers pour éviter les écarts d'arrondi.
     *
     * @param  iterable<array{quantity: float|int|string, unit_price: float|int|string}>  $items
     */
    public static function compute(iterable $items, ?string $discountType, float $discountValue, float $taxRate): array
    {
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += (int) round((float) $item['quantity'] * (float) $item['unit_price'] * 100);
        }

        $discount = 0;
        if ($discountType === 'percent') {
            $discount = (int) round($subtotal * min($discountValue, 100) / 100);
        } elseif ($discountType === 'fixed') {
            $discount = (int) round($discountValue * 100);
        }
        // La remise ne peut jamais dépasser le sous-total.
        $discount = min($discount, $subtotal);

        $taxable = $subtotal - $discount;
        $tax = (int) round($taxable * $taxRate / 100);

        return [
            'subtotal' => $subtotal / 100.0,
            'discount_amount' => $discount / 100.0,
            'tax_amount' => $tax / 100.0,
            'amount' => ($taxable + $tax) / 100.0,
        ];
    }

    /**
     * Colonnes de totaux à enregistrer pour des lignes et des réglages donnés
     * (discount_type, discount_value, tax_rate, subtotal, discount_amount, tax_amount, amount).
     * Partagé par les devis et par les factures directes.
     */
    public static function columnsFor(array $items, array $settings): array
    {
        $type = $settings['discount_type'] ?? null;
        $value = (float) ($settings['discount_value'] ?? 0);
        $rate = (float) ($settings['tax_rate'] ?? 0);

        if ($type === 'percent' && $value > 100) {
            abort(422, 'La remise en pourcentage ne peut pas dépasser 100.');
        }

        $discounted = $type !== null && $value > 0;

        return [
            'discount_type' => $discounted ? $type : null,
            'discount_value' => $discounted ? $value : null,
            'tax_rate' => $rate,
            ...self::compute($items, $type, $value, $rate),
        ];
    }

    /** Quantité sans zéros inutiles : 2.00 devient 2, 1.50 devient 1,5. */
    public static function quantity(float|string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, ',', ' '), '0'), ',');
    }
}
