<?php

namespace App\Support;

class QuoteTypes
{
    // Liste fermée : la clé est stockée en base, le libellé s'affiche dans les emails et le portail.
    public const LABELS = [
        'commercial' => 'Devis commercial',
        'prestation_services' => 'Devis de prestation de services',
        'travaux' => 'Devis de travaux',
        'informatique' => 'Devis informatique',
        'maintenance' => 'Devis de maintenance',
        'fournitures' => 'Devis de fournitures',
        'transport' => 'Devis de transport',
        'evenementiel' => 'Devis événementiel',
        'consulting' => 'Devis de consulting',
        'formation' => 'Devis de formation',
        'location' => 'Devis de location',
        'communication' => 'Devis de communication',
        'restauration' => 'Devis de restauration',
        'industriel' => 'Devis industriel',
        'multi_prestations' => 'Devis multi-prestations',
    ];

    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }

    public static function label(?string $key): string
    {
        return self::LABELS[$key] ?? 'Devis';
    }
}
