<?php

namespace App\Services\Punchout\Drivers;

use App\Models\PunchoutSession;
use App\Services\Punchout\Contracts\PunchoutDriver;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shared driver behaviour.
 *
 * The default "onward" is a plain redirect — which is all OCI and PEPPOL ever
 * do (a single login call, then send the buyer to the storefront). Only cXML,
 * which has a genuine PunchOutSetupRequest/Response handshake, overrides it.
 * Likewise most protocols carry no extra session/request context.
 */
abstract class AbstractDriver implements PunchoutDriver
{
    public function onward(string $startPageUrl, PunchoutSession $session): Response
    {
        return redirect()->away($startPageUrl);
    }

    public function sessionContext(PunchoutSession $session): array
    {
        return [];
    }

    public function requestContext(Request $request): array
    {
        return [];
    }
}
