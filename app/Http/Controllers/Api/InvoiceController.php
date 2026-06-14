<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PeppolInvoiceRequest;
use App\Models\Merchant;
use App\Services\Peppol\InvoiceFormatter;
use Illuminate\Http\Response;

/**
 * Builds a PEPPOL BIS Billing 3.0 invoice from posted data.
 *
 *   POST /api/v1/invoices/peppol
 *
 * Returns the UBL Invoice XML (or, with ?format=base64, the base64 string ready
 * to hand to a PEPPOL Access Point for transmission).
 */
class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceFormatter $formatter)
    {
    }

    public function store(PeppolInvoiceRequest $request): Response
    {
        /** @var Merchant $merchant */
        $merchant = $request->user();

        // The seller is the merchant; request `seller` fields (address, VAT id…)
        // override / complete the identity stored on the account.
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
            'due_date'        => $request->input('due_date'),
            'currency'        => strtoupper($request->input('currency') ?: ($merchant->default_currency ?? 'EUR')),
            'type_code'       => $request->input('type_code', '380'),
            'buyer_reference' => $request->input('buyer_reference'),
            'note'            => $request->input('note'),
            'seller'          => $seller,
            'buyer'           => (array) $request->input('buyer', []),
            'payment'         => $request->input('payment'),
            'lines'           => $request->input('lines'),
        ]);

        if ($request->query('format') === 'base64') {
            return response()->json(['format' => 'peppol-bis-billing-3.0', 'invoice_base64' => base64_encode($xml)]);
        }

        return response($xml)->header('Content-Type', 'application/xml');
    }
}
