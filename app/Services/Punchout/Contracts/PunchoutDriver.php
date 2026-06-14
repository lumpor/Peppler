<?php

namespace App\Services\Punchout\Contracts;

use App\Models\Merchant;
use App\Models\PunchoutSession;
use App\Services\Punchout\PunchoutPayload;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * One implementation per punch-out protocol (OCI, PEPPOL, cXML).
 *
 * The controllers depend only on this contract and resolve the concrete driver
 * through {@see \App\Services\Punchout\ProtocolManager}, so adding a protocol
 * means adding a driver — no controller, route, or branch changes.
 */
interface PunchoutDriver
{
    /** The protocol key used in URLs and the merchant's session record. */
    public function protocol(): string;

    /**
     * Parse the inbound punch-out login request and fill the session.
     *
     * Returns a Response to short-circuit the flow (e.g. a cXML auth failure,
     * which must answer with a cXML document), or null to continue.
     */
    public function capture(Request $request, Merchant $merchant, PunchoutSession $session): ?Response;

    /**
     * Hand the buyer on to the merchant's storefront. The default is an HTTP
     * redirect (OCI / PEPPOL); cXML overrides it to return a PunchOutSetupResponse.
     */
    public function onward(string $startPageUrl, PunchoutSession $session): Response;

    /**
     * Build the cart-return payload from the buyer + line items.
     *
     * @param  array<int,array<string,mixed>>  $lines
     * @param  array<string,mixed>             $buyer
     * @param  array<string,mixed>             $context  protocol-specific extras
     *                                                   (see session/request Context()).
     */
    public function buildPayload(Merchant $merchant, array $buyer, array $lines, string $currency, array $context = []): PunchoutPayload;

    /** Protocol-specific extras carried on a brokered session (echo fields, credentials…). */
    public function sessionContext(PunchoutSession $session): array;

    /** Protocol-specific extras supplied directly on a stateless API request. */
    public function requestContext(Request $request): array;
}
