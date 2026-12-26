<?php

namespace App\Support;

use App\Models\Invoice;
use Illuminate\Support\Str;

class InvoiceNumbers
{
    /**
     * Prochaine référence de facture (FAC-AAAA-NNNN) pour un utilisateur.
     * La colonne reference est unique sur toute la table : si le numéro suivant existe déjà
     * chez un autre utilisateur, on passe au suivant.
     */
    public static function next(int $userId): string
    {
        $year = now()->format('Y');

        $lastNumber = (int) Str::after(
            Invoice::whereHas('quote.project', fn($query) => $query->where('user_id', $userId))
                ->where('reference', 'like', "FAC-{$year}-%")
                ->max('reference') ?? 'FAC-0000-0000',
            "-{$year}-"
        );

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $reference = 'FAC-' . $year . '-' . str_pad($lastNumber + 1 + $attempt, 4, '0', STR_PAD_LEFT);

            if (!Invoice::where('reference', $reference)->exists()) {
                break;
            }
        }

        return $reference;
    }
}
