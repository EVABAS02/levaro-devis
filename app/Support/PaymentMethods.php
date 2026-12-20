<?php

namespace App\Support;

class PaymentMethods
{
    // Liste fermée : le freelance coche ce qu'il accepte, le client en choisit un à l'acceptation du devis.
    public const ALL = [
        'Mobile Money',
        'Wave',
        'Virement bancaire',
        'Espèces',
        'Chèque',
        'Carte bancaire',
        'PayPal',
        'Western Union ou MoneyGram',
        'Cryptomonnaie',
        'Paiement à la livraison',
    ];
}
