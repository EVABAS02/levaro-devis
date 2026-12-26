<?php

namespace App\Support;

class InvoiceColors
{
    public const DEFAULT = '#0F5257';

    // Liste fermée : la couleur est écrite telle quelle dans le HTML de la facture et de l'email,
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
        '#0B1F3A', // bleu nuit
        '#0E7490', // turquoise
        '#1D4ED8', // bleu roi
        '#15803D', // vert forêt
        '#4D7C0F', // olive
        '#A16207', // moutarde
        '#C2410C', // orange brûlé
        '#B91C1C', // rouge
        '#9D174D', // framboise
        '#86198F', // prune
        '#78350F', // brun
        '#111827', // noir
    ];

    private const WHITE = '#FFFFFF';
    private const DARK = '#0D1B2A';

    // Seuil de contraste WCAG AA pour du texte courant.
    private const MIN_CONTRAST = 4.5;

    /**
     * Les teintes utilisées sur la facture et dans l'email :
     * - main : couleur choisie (bandeau, en-tête du tableau, total)
     * - onMain : texte posé sur la couleur choisie, blanc ou foncé selon le contraste
     * - ink : la couleur choisie, assombrie si besoin pour rester lisible comme texte sur blanc et sur tint
     * - tint, zebra, line : variantes très claires (bloc du total, lignes alternées, filets)
     */
    public static function shades(?string $color): array
    {
        $main = in_array($color, self::PALETTE, true) ? $color : self::DEFAULT;
        $tint = self::mixWith($main, self::WHITE, 0.90);

        return [
            'main' => $main,
            'onMain' => self::contrast(self::WHITE, $main) >= self::contrast(self::DARK, $main) ? self::WHITE : self::DARK,
            'ink' => self::readableInk($main, $tint),
            'tint' => $tint,
            'zebra' => self::mixWith($main, self::WHITE, 0.95),
            'line' => self::mixWith($main, self::WHITE, 0.80),
        ];
    }

    /** Rapport de contraste WCAG entre deux couleurs hexadécimales (de 1 à 21). */
    public static function contrast(string $first, string $second): float
    {
        $lighter = max(self::luminance($first), self::luminance($second));
        $darker = min(self::luminance($first), self::luminance($second));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private static function readableInk(string $main, string $tint): string
    {
        $ink = $main;

        for ($step = 0; $step < 10; $step++) {
            if (self::contrast($ink, $tint) >= self::MIN_CONTRAST && self::contrast($ink, self::WHITE) >= self::MIN_CONTRAST) {
                break;
            }
            $ink = self::mixWith($ink, '#000000', 0.10);
        }

        return $ink;
    }

    private static function luminance(string $hex): float
    {
        [$red, $green, $blue] = sscanf($hex, '#%02x%02x%02x');

        $linear = function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $linear($red) + 0.7152 * $linear($green) + 0.0722 * $linear($blue);
    }

    /** Mélange $hex avec $other : $share = part de $other (0 = $hex seul, 1 = $other seul). */
    private static function mixWith(string $hex, string $other, float $share): string
    {
        [$red, $green, $blue] = sscanf($hex, '#%02x%02x%02x');
        [$otherRed, $otherGreen, $otherBlue] = sscanf($other, '#%02x%02x%02x');

        $mix = fn(int $channel, int $target) => (int) round($channel + ($target - $channel) * $share);

        return sprintf('#%02X%02X%02X', $mix($red, $otherRed), $mix($green, $otherGreen), $mix($blue, $otherBlue));
    }
}
