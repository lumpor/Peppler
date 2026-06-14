<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A brokered punch-out session.
 *
 * Created when a procurement system POSTs its OCI / PEPPOL setup request to us.
 * We store the return URL (HOOK_URL / post_url) plus the protocol-specific
 * echo-back fields, then hand the buyer a short-lived {@see $token} and redirect
 * them to the merchant's storefront. When the buyer checks out, the merchant
 * references this token so we know where (and how) to return the basket.
 *
 * This is only used for the optional brokered flow; the stateless payload API
 * does not create sessions.
 */
class PunchoutSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'token',
        'protocol',
        'return_url',
        'buyer_cookie',
        'target',
        'okcode',
        'caller',
        'buyer_id',
        'buyer_org_number',
        'buyer_name',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public static function newToken(): string
    {
        return (string) Str::ulid();
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Session params consumed by the OCI formatter. */
    public function ociSessionParams(): array
    {
        return [
            'buyer_cookie' => $this->buyer_cookie,
            'okcode'       => $this->okcode,
            'target'       => $this->target,
            'caller'       => $this->caller,
        ];
    }
}
