<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PunchoutPayloadRequest;
use App\Models\Merchant;
use App\Services\Punchout\FormRenderer;
use App\Services\Punchout\OciFormatter;
use App\Services\Punchout\PeppolFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Stateless payload API.
 *
 * A merchant POSTs the buyer + cart line items as params and gets back the
 * formatted OCI fields or PEPPOL Catalogue. We never look anything up in our
 * own database and never contact the procurement system — the merchant's own
 * storefront submits the returned form to the buyer's return URL.
 *
 *   POST /api/v1/punchout/{protocol}/payload      (protocol = oci | peppol)
 */
class PunchoutPayloadController extends Controller
{
    public function __construct(
        private readonly OciFormatter $oci,
        private readonly PeppolFormatter $peppol,
        private readonly FormRenderer $renderer,
    ) {
    }

    public function store(PunchoutPayloadRequest $request, string $protocol): JsonResponse|Response
    {
        /** @var Merchant $merchant */
        $merchant = $request->user();

        $buyer    = $request->input('buyer');
        $lines    = $request->input('lines');
        $currency = $request->currencyOrDefault($merchant->default_currency ?? 'EUR');

        $fields = match ($protocol) {
            'oci'    => $this->oci->format($merchant, $buyer, $lines, $currency),
            'peppol' => $this->peppol->responseFields($merchant, $buyer, $lines, $currency),
        };

        return $this->respond($request, $fields, $request->input('return_url'));
    }

    /**
     * Shape the response according to the caller's `render` preference:
     *   - fields (default): JSON map of name => value
     *   - inputs:           JSON containing a hidden-input HTML fragment
     *   - page:             a complete auto-submitting HTML document
     *
     * @param  array<string,string|int>  $fields
     */
    private function respond(PunchoutPayloadRequest $request, array $fields, ?string $returnUrl): JsonResponse|Response
    {
        return match ($request->input('render', 'fields')) {
            'page' => $returnUrl
                ? response($this->renderer->autoSubmitPage($returnUrl, $fields))->header('Content-Type', 'text/html')
                : response()->json(['message' => 'render=page requires a return_url.'], 422),

            'inputs' => response()->json([
                'protocol' => $request->route('protocol'),
                'inputs'   => $this->renderer->hiddenInputs($fields)->toHtml(),
            ]),

            default => response()->json([
                'protocol' => $request->route('protocol'),
                'fields'   => $fields,
            ]),
        };
    }
}
