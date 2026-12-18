<?php

namespace App\Support;

class InvoiceColors
{
    public const DEFAULT = '#0F5257';

    // Liste fermée : la couleur est écrite telle quelle dans le HTML de l'email,
    // on n'accepte donc que des valeurs connues, jamais du texte libre.
    public const PALETTE = [
        '#0F5257', // vert canard (défaut)
        '#2563EB', // bleu
        '#4F46E5', // indigo
        '#7C3AED', // violet
        '#059669', // vert
        '#334155', // ardoise
        '#B45309', // ambre foncé
        '#BE123C', // rose foncé
    ];

    /**
     * Les trois teintes utilisées dans l'email de facture :
     * principale (en-tête, textes), claire (libellé sur l'en-tête), très claire (bloc du total).
     */
    public static function shades(?string $color): array
    {
        $main = in_array($color, self::PALETTE, true) ? $color : self::DEFAULT;

        return [
            'main' => $main,
            'label' => self::mixWithWhite($main, 0.70),
            'tint' => self::mixWithWhite($main, 0.90),
        ];
    }

    private static function mixWithWhite(string $hex, float $whiteShare): string
    {
        [$red, $green, $blue] = sscanf($hex, '#%02x%02x%02x');

        $mix = fn(int $channel) => (int) round($channel + (255 - $channel) * $whiteShare);

        return sprintf('#%02X%02X%02X', $mix($red), $mix($green), $mix($blue));
    }
}
