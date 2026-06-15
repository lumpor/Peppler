<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A purchase order received from a buyer (via the Access Point), parsed into a
 * normalized {@see \App\Services\Inbound\ParsedOrder}. The merchant's shop pulls
 * these to turn them into real orders.
 */
class ReceivedOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'format',
        'order_reference',
        'buyer_name',
        'currency',
        'payload',
        'parsed',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'parsed' => 'array',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
