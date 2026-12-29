<?php

namespace App\Support;

/**
 * Devises proposées dans les formulaires. Toutes comptent 0 ou 2 décimales, comme les montants enregistrés en base.
 * La même liste figure dans dashboard/new-project.html et dashboard/edit-project.html (un test vérifie qu'elles concordent).
 */
class Currencies
{
    public const LIST = [
        'XOF' => "FCFA, Afrique de l'Ouest",
        'XAF' => 'FCFA, Afrique centrale',
        'EUR' => 'Euro',
        'USD' => 'Dollar américain',
        'GBP' => 'Livre sterling',
        'CHF' => 'Franc suisse',
        'CAD' => 'Dollar canadien',
        'MAD' => 'Dirham marocain',
        'DZD' => 'Dinar algérien',
        'NGN' => 'Naira nigérian',
        'GHS' => 'Cedi ghanéen',
        'KES' => 'Shilling kényan',
        'ZAR' => 'Rand sud-africain',
        'EGP' => 'Livre égyptienne',
        'TZS' => 'Shilling tanzanien',
        'UGX' => 'Shilling ougandais',
        'RWF' => 'Franc rwandais',
        'ETB' => 'Birr éthiopien',
        'CDF' => 'Franc congolais',
        'GNF' => 'Franc guinéen',
        'MGA' => 'Ariary malgache',
        'MUR' => 'Roupie mauricienne',
        'ZMW' => 'Kwacha zambien',
        'AOA' => 'Kwanza angolais',
        'MZN' => 'Metical mozambicain',
        'AED' => 'Dirham des Émirats',
        'SAR' => 'Riyal saoudien',
        'QAR' => 'Riyal qatari',
        'TRY' => 'Livre turque',
        'CNY' => 'Yuan chinois',
        'JPY' => 'Yen japonais',
        'KRW' => 'Won sud-coréen',
        'INR' => 'Roupie indienne',
        'PKR' => 'Roupie pakistanaise',
        'THB' => 'Baht thaïlandais',
        'VND' => 'Dong vietnamien',
        'IDR' => 'Roupie indonésienne',
        'MYR' => 'Ringgit malaisien',
        'SGD' => 'Dollar de Singapour',
        'PHP' => 'Peso philippin',
        'AUD' => 'Dollar australien',
        'NZD' => 'Dollar néo-zélandais',
        'BRL' => 'Réal brésilien',
        'MXN' => 'Peso mexicain',
        'ARS' => 'Peso argentin',
        'CLP' => 'Peso chilien',
        'COP' => 'Peso colombien',
        'RUB' => 'Rouble russe',
        'PLN' => 'Zloty polonais',
        'SEK' => 'Couronne suédoise',
    ];

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::LIST);
    }
}
