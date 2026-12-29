<?php

namespace App\Support;

class Money
{
    /**
     * Les décimales ne s'affichent que si le montant en a : 1 000 reste « 1 000 », 12,5 devient « 12,50 ».
     * Un affichage sans décimale arrondirait les montants en dollars ou en euros.
     */
    public static function format(float|int|string|null $value): string
    {
        $amount = round((float) $value, 2);

        return number_format($amount, floor($amount) == $amount ? 0 : 2, ',', ' ');
    }
}
