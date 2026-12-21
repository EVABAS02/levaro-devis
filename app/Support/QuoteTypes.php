<?php

namespace App\Support;

class QuoteTypes
{
    public const OTHER = 'autre';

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
        'developpement_web' => 'Devis de développement web',
        'design' => 'Devis de design et graphisme',
        'photo_video' => 'Devis photo et vidéo',
        'marketing' => 'Devis de marketing digital',
        'architecture' => "Devis d'architecture",
        'plomberie_electricite' => 'Devis de plomberie et électricité',
        'renovation' => 'Devis de rénovation et peinture',
        'nettoyage' => 'Devis de nettoyage',
        'securite' => 'Devis de sécurité et gardiennage',
        'agricole' => 'Devis agricole',
        'traduction' => 'Devis de traduction',
        'juridique_comptable' => 'Devis juridique et comptable',
        'impression' => "Devis d'impression",
        'import_export' => "Devis d'import-export",
        'equipement' => "Devis d'équipement et de matériel",
        self::OTHER => 'Autre',
    ];

    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }

    // Libellé affiché au client. Pour « Autre », c'est le type saisi à la main.
    public static function label(?string $key, ?string $customType = null): string
    {
        if ($key === self::OTHER && trim((string) $customType) !== '') {
            return trim($customType);
        }

        return self::LABELS[$key] ?? 'Devis';
    }
}
