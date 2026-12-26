<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    // Délai de paiement appliqué à toute nouvelle facture.
    public const DUE_DAYS = 30;

    protected $fillable = ['quote_id', 'reference', 'amount', 'deposit_received', 'currency', 'status', 'direct', 'pdf_path', 'sent_at', 'due_date'];

    protected $casts = [
        'sent_at' => 'datetime',
        'due_date' => 'date',
        'direct' => 'boolean',
        'deposit_received' => 'decimal:2',
    ];

    /**
     * Date limite de paiement. Les factures émises avant l'ajout du champ n'ont pas d'échéance
     * enregistrée : on la déduit de leur date d'envoi, avec le même délai.
     */
    public function dueOn(): Carbon
    {
        return $this->due_date
            ?? ($this->sent_at ?? $this->created_at ?? now())->copy()->addDays(self::DUE_DAYS)->startOfDay();
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }
}
