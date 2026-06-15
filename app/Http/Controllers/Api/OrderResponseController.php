<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PeppolOrderResponseRequest;
use App\Models\Merchant;
use App\Services\Peppol\OrderResponseFormatter;
use Illuminate\Http\Response;

/**
 * Builds a PEPPOL BIS Ordering 3.0 Order Response from posted data.
 *
 *   POST /api/v1/order-responses/peppol           → UBL OrderResponse XML
 *   POST /api/v1/order-responses/peppol?format=base64
 *
 * The merchant is the supplier issuing the response; the buyer and the original
 * order reference come per request.
 */
class OrderResponseController extends Controller
{
    public function __construct(private readonly OrderResponseFormatter $formatter)
    {
    }

    public function store(PeppolOrderResponseRequest $request): Response
    {
        /** @var Merchant $merchant */
        $merchant = $request->user();

        $seller = array_merge([
            'name'              => $merchant->seller_name,
            'registration_name' => $merchant->seller_name,
            'company_id'        => $merchant->seller_org_number,
            'endpoint_id'       => $merchant->seller_org_number,
            'endpoint_scheme'   => $merchant->seller_endpoint_scheme,
        ], (array) $request->input('seller', []));

        $xml = $this->formatter->build([
            'number'          => $request->input('number'),
            'issue_date'      => $request->input('issue_date') ?: date('Y-m-d'),
            'response_code'   => $request->input('response_code', 'AP'),
            'currency'        => strtoupper($request->input('currency') ?: ($merchant->default_currency ?? 'EUR')),
            'note'            => $request->input('note'),
            'order_reference' => $request->input('order_reference'),
            'seller'          => $seller,
            'buyer'           => (array) $request->input('buyer', []),
            'lines'           => $request->input('lines'),
        ]);

        if ($request->query('format') === 'base64') {
            return response()->json(['format' => 'peppol-bis-ordering-3.0-orderresponse', 'order_response_base64' => base64_encode($xml)]);
        }

        return response($xml)->header('Content-Type', 'application/xml');
    }
}
