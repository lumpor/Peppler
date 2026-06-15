<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

/**
 * A tenant web shop using the punch-out / PEPPOL service.
 *
 * A merchant is both an authenticatable account (so they can log in to the
 * dashboard and manage their details) and the carrier of the seller identity
 * used when building OCI / PEPPOL payloads. They authenticate API calls with
 * their {@see $api_key}.
 */
class Merchant extends Authenticatable
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'password',
        'public_id',
        'api_key',
        'seller_name',
        'seller_org_number',
        'seller_endpoint_scheme',
        'default_currency',
        'storefront_url',
        'cxml_domain',
        'cxml_identity',
        'cxml_shared_secret',
    ];

    protected $hidden = [
        'password',
        'api_key',
        'remember_token',
        'cxml_shared_secret',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function punchoutSessions(): HasMany
    {
        return $this->hasMany(PunchoutSession::class);
    }

    public function receivedOrders(): HasMany
    {
        return $this->hasMany(ReceivedOrder::class);
    }

    /**
     * Assign credentials for a brand-new merchant: a stable public id (used in
     * the procurement system's setup URL) and an API key. Call before saving.
     */
    public function assignCredentials(): void
    {
        $this->public_id = (string) Str::ulid();
        $this->regenerateApiKey();
    }

    /**
     * Rotate only the API key. The public id is left untouched so existing
     * procurement-system setup URLs keep working.
     */
    public function regenerateApiKey(): void
    {
        $this->api_key = 'pk_'.Str::random(48);
    }
}
