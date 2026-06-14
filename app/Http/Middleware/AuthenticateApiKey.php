<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates an API request by its X-API-Key header and binds the matching
 * merchant onto the request so controllers can resolve it via
 * $request->user() / $request->attributes->get('merchant').
 */
class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('X-API-Key') ?? $request->bearerToken();

        if (! $key) {
            abort(401, 'Missing API key.');
        }

        $merchant = Merchant::where('api_key', $key)->first();

        if (! $merchant) {
            abort(401, 'Invalid API key.');
        }

        // Make the merchant available to downstream code.
        $request->attributes->set('merchant', $merchant);
        $request->setUserResolver(fn () => $merchant);

        return $next($request);
    }
}
