<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'gadget_id',
        'threshold_price',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'gadget_id' => 'integer',
            'threshold_price' => 'integer',
        ];
    }

    public function gadget(): BelongsTo
    {
        return $this->belongsTo(Gadget::class);
    }
}
