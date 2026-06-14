<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PunchoutPayloadRequest;
use App\Models\Merchant;
use App\Services\Punchout\PayloadResponder;
use App\Services\Punchout\ProtocolManager;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stateless payload API.
 *
 * A merchant posts the buyer + cart line items as params and gets back the
 * formatted payload (OCI fields, PEPPOL Catalogue, or cXML order message). We
 * never look anything up in our own database and never contact the procurement
 * system — the merchant's storefront submits the result to the buyer's return URL.
 *
 *   POST /api/v1/punchout/{protocol}/payload      (protocol = oci | peppol | cxml)
 */
class PunchoutPayloadController extends Controller
{
    public function __construct(
        private readonly ProtocolManager $protocols,
        private readonly PayloadResponder $responder,
    ) {
    }

    public function store(PunchoutPayloadRequest $request, string $protocol): Response
    {
        $driver = $this->protocols->driver($protocol);

        /** @var Merchant $merchant */
        $merchant = $request->user();

        $payload = $driver->buildPayload(
            $merchant,
            (array) $request->input('buyer', []),
            $request->input('lines'),
            $request->currencyOrDefault($merchant->default_currency ?? 'EUR'),
            $driver->requestContext($request),
        );

        return $this->responder->api($request->input('render', 'fields'), $payload, $request->input('return_url'));
    }
}
