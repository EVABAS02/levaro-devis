<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Quote extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'reference',
        'type',
        'custom_type',
        'amount',
        'discount_type',
        'discount_value',
        'tax_rate',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'currency',
        'valid_days',
        'delivery_delay',
        'deposit_percent',
        'payment_terms',
        'payment_methods',
        'chosen_payment_method',
        'terms',
        'accepted_by_name',
        'accepted_signature',
        'status',
        'decline_reason',
        'pdf_path',
        'responded_at',
    ];

    // Le dessin est lourd : il ne part pas dans les réponses JSON de l'API.
    protected $hidden = ['accepted_signature'];

    protected $casts = [
        'responded_at' => 'datetime',
        'payment_methods' => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class)->orderBy('position');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }
}
