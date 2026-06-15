<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PeppolOrderRequest;
use App\Models\Merchant;
use App\Services\Peppol\OrderFormatter;
use Illuminate\Http\Response;

/**
 * Builds a PEPPOL BIS Ordering 3.0 Order from posted data.
 *
 *   POST /api/v1/orders/peppol           → UBL Order XML
 *   POST /api/v1/orders/peppol?format=base64
 *
 * The merchant is the supplier (SellerSupplierParty); the buyer who placed the
 * order is supplied per request.
 */
class OrderController extends Controller
{
    public function __construct(private readonly OrderFormatter $formatter)
    {
    }

    public function store(PeppolOrderRequest $request): Response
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
            'number'             => $request->input('number'),
            'issue_date'         => $request->input('issue_date') ?: date('Y-m-d'),
            'order_type_code'    => $request->input('order_type_code', '220'),
            'currency'           => strtoupper($request->input('currency') ?: ($merchant->default_currency ?? 'EUR')),
            'note'               => $request->input('note'),
            'customer_reference' => $request->input('customer_reference'),
            'accounting_cost'    => $request->input('accounting_cost'),
            'seller'             => $seller,
            'buyer'              => (array) $request->input('buyer', []),
            'lines'              => $request->input('lines'),
        ]);

        if ($request->query('format') === 'base64') {
            return response()->json(['format' => 'peppol-bis-ordering-3.0', 'order_base64' => base64_encode($xml)]);
        }

        return response($xml)->header('Content-Type', 'application/xml');
    }
}
