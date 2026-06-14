<?php

namespace App\Http\Controllers;

use App\Http\Requests\PunchoutPayloadRequest;
use App\Models\Merchant;
use App\Models\PunchoutSession;
use App\Services\Punchout\FormRenderer;
use App\Services\Punchout\OciFormatter;
use App\Services\Punchout\PeppolFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Optional brokered punch-out flow.
 *
 * 1. setup()    — the procurement system POSTs its OCI / PEPPOL setup request
 *                 to a per-merchant URL. We persist a {@see PunchoutSession}
 *                 (capturing the return URL) and redirect the buyer to the
 *                 merchant's storefront with a session token.
 * 2. checkout() — the storefront posts the finished basket against that token;
 *                 we build the payload and return a self-submitting page that
 *                 POSTs back to the procurement system's return URL.
 *
 * Merchants who prefer to manage the session themselves can ignore this and use
 * the stateless API in {@see \App\Http\Controllers\Api\PunchoutPayloadController}.
 */
class PunchoutSessionController extends Controller
{
    public function __construct(
        private readonly OciFormatter $oci,
        private readonly PeppolFormatter $peppol,
        private readonly FormRenderer $renderer,
    ) {
    }

    /**
     * Receive the procurement system's setup request and start a session.
     *
     *   POST /punchout/{merchant:public_id}/setup/{protocol}
     */
    public function setup(Request $request, Merchant $merchant, string $protocol)
    {
        $session = new PunchoutSession([
            'token'      => PunchoutSession::newToken(),
            'protocol'   => $protocol,
            'expires_at' => now()->addHours(2),
        ]);
        $session->merchant()->associate($merchant);

        $protocol === 'oci'
            ? $this->captureOci($request, $session)
            : $this->capturePeppol($request, $session);

        $session->save();

        if (! $merchant->storefront_url) {
            abort(500, 'Merchant has no storefront_url configured.');
        }

        // Hand the buyer to the merchant's storefront with the session token.
        $separator = str_contains($merchant->storefront_url, '?') ? '&' : '?';

        return redirect()->away($merchant->storefront_url.$separator.'punchout_session='.$session->token);
    }

    /**
     * Finish the session: build the basket and return it to the procurement
     * system. Called by the merchant storefront at checkout.
     *
     *   POST /punchout/checkout/{token}
     */
    public function checkout(PunchoutPayloadRequest $request, string $token): Response
    {
        $session = PunchoutSession::where('token', $token)->firstOrFail();

        if ($session->isExpired()) {
            abort(410, 'Punch-out session has expired.');
        }

        $merchant = $session->merchant;
        $buyer    = $request->input('buyer');
        $lines    = $request->input('lines');
        $currency = $request->currencyOrDefault($merchant->default_currency ?? 'EUR');

        $fields = $session->protocol === 'oci'
            ? $this->oci->format($merchant, $buyer, $lines, $currency, $session->ociSessionParams())
            : $this->peppol->responseFields($merchant, $buyer, $lines, $currency);

        $page = $this->renderer->autoSubmitPage($session->return_url, $fields);

        $session->delete(); // one-shot

        return response($page)->header('Content-Type', 'text/html');
    }

    private function captureOci(Request $request, PunchoutSession $session): void
    {
        $hookUrl = $request->input('HOOK_URL');

        if (! $hookUrl) {
            Log::warning('OCI setup missing HOOK_URL', ['merchant_id' => $session->merchant_id]);
            abort(400, 'Missing HOOK_URL for OCI punch-out.');
        }

        $session->fill([
            'return_url'   => $hookUrl,
            'buyer_cookie' => $request->input('BUYERCOOKIE'),
            'target'       => $request->input('~TARGET'),
            'okcode'       => $request->input('~OkCode'),
            'caller'       => $request->input('~CALLER'),
        ]);
    }

    private function capturePeppol(Request $request, PunchoutSession $session): void
    {
        $postUrl = $request->input('post_url');
        $specId  = $request->input('return_object_spec_id');

        if (! $postUrl || $specId !== PeppolFormatter::SPEC_ID) {
            Log::warning('PEPPOL setup missing/invalid params', [
                'merchant_id' => $session->merchant_id,
                'post_url'    => $postUrl,
                'spec_id'     => $specId,
            ]);
            abort(400, 'Missing post_url or invalid return_object_spec_id for PEPPOL punch-out.');
        }

        $session->fill([
            'return_url' => $postUrl,
            'buyer_id'   => $request->input('buyer_id'),
        ]);
    }
}
