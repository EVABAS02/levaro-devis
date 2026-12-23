<?php

namespace App\Support;

/**
 * Contrôle d'une signature dessinée dans le navigateur et envoyée sous forme de data URL.
 * Seul un vrai PNG de taille raisonnable est accepté : la valeur est ensuite affichée dans un <img>.
 */
class SignatureImage
{
    /** Longueur maximale de la data URL (un dessin 600 x 200 en pèse environ 30 000). */
    public const MAX_LENGTH = 150000;

    private const PREFIX = 'data:image/png;base64,';
    private const MAX_WIDTH = 1200;
    private const MAX_HEIGHT = 600;

    public static function isValid(mixed $value): bool
    {
        if (!is_string($value) || strlen($value) > self::MAX_LENGTH || !str_starts_with($value, self::PREFIX)) {
            return false;
        }

        $encoded = substr($value, strlen(self::PREFIX));
        if ($encoded === '' || preg_match('/^[A-Za-z0-9+\/]+={0,2}$/', $encoded) !== 1) {
            return false;
        }

        $binary = base64_decode($encoded, true);
        if ($binary === false) {
            return false;
        }

        $info = @getimagesizefromstring($binary);

        return $info !== false
            && $info[2] === IMAGETYPE_PNG
            && $info[0] > 0 && $info[0] <= self::MAX_WIDTH
            && $info[1] > 0 && $info[1] <= self::MAX_HEIGHT;
    }

    /** Règle de validation Laravel réutilisable. */
    public static function rule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (!self::isValid($value)) {
                $fail('La signature est invalide. Dessinez-la de nouveau.');
            }
        };
    }
}
