<?php

namespace App\Models;

use App\Enums\StockOperationType;
use App\Models\Seller;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOperation extends Model
{
    use HasUuids;
    
    public const UPDATED_AT = null;

    protected $fillable = [
        'type',
        'seller_id',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockOperationType::class,
            'created_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'operation_id');
    }
}
