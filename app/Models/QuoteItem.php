<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteItem extends Model
{
    protected $fillable = ['quote_id', 'position', 'description', 'quantity', 'unit', 'unit_price'];

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }
}
