<?php

namespace App\Http\Controllers;

use App\Http\Requests\PunchoutPayloadRequest;
use App\Models\Merchant;
use App\Models\PunchoutSession;
use App\Services\Punchout\PayloadResponder;
use App\Services\Punchout\ProtocolManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optional brokered punch-out flow.
 *
 * 1. login()    — the procurement system initiates a session at a per-merchant
 *                 URL. We persist a {@see PunchoutSession} (capturing the return
 *                 URL) and hand the buyer to the merchant's storefront. OCI and
 *                 PEPPOL do this with a single redirect; cXML answers with a
 *                 PunchOutSetupResponse. The per-protocol detail lives entirely
 *                 in the driver.
 * 2. checkout() — the storefront posts the finished basket against the token;
 *                 we build the payload and return a self-submitting page that
 *                 posts it back to the procurement system.
 *
 * Merchants who manage the session themselves can ignore this and use the
 * stateless API in {@see \App\Http\Controllers\Api\PunchoutPayloadController}.
 */
class PunchoutSessionController extends Controller
{
    public function __construct(
        private readonly ProtocolManager $protocols,
        private readonly PayloadResponder $responder,
    ) {
    }

    /**
     * POST /punchout/{merchant:public_id}/login/{protocol}
     */
    public function login(Request $request, Merchant $merchant, string $protocol): Response
    {
        $driver = $this->protocols->driver($protocol);

        $session = new PunchoutSession([
            'token'      => PunchoutSession::newToken(),
            'protocol'   => $protocol,
            'expires_at' => now()->addMinutes(config('punchout.session_lifetime', 120)),
        ]);
        $session->merchant()->associate($merchant);

        if ($shortCircuit = $driver->capture($request, $merchant, $session)) {
            return $shortCircuit;
        }

        $session->save();

        if (! $merchant->storefront_url) {
            abort(500, 'Merchant has no storefront_url configured.');
        }

        $separator    = str_contains($merchant->storefront_url, '?') ? '&' : '?';
        $startPageUrl = $merchant->storefront_url.$separator.'punchout_session='.$session->token;

        return $driver->onward($startPageUrl, $session);
    }

    /**
     * POST /punchout/checkout/{token}
     */
    public function checkout(PunchoutPayloadRequest $request, string $token): Response
    {
        $session = PunchoutSession::where('token', $token)->firstOrFail();

        if ($session->isExpired()) {
            abort(410, 'Punch-out session has expired.');
        }

        $driver   = $this->protocols->driver($session->protocol);
        $merchant = $session->merchant;
        $currency = $request->currencyOrDefault($merchant->default_currency ?? 'EUR');

        $payload = $driver->buildPayload(
            $merchant,
            (array) $request->input('buyer', []),
            $request->input('lines'),
            $currency,
            $driver->sessionContext($session),
        );

        $response = $this->responder->autoSubmitPage($payload, $session->return_url);

        $session->delete(); // one-shot

        return $response;
    }
}
