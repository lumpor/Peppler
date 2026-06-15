<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PeppolInvoiceRequest;
use App\Models\Merchant;
use App\Services\Peppol\CreditNoteFormatter;
use Illuminate\Http\Response;

/**
 * Builds a PEPPOL BIS Billing 3.0 Credit Note from posted data.
 *
 *   POST /api/v1/credit-notes/peppol           → UBL CreditNote XML
 *   POST /api/v1/credit-notes/peppol?format=base64
 *
 * Same payload as an invoice, plus an optional `billing_reference` (the number
 * of the invoice being credited). Reuses {@see PeppolInvoiceRequest} — the
 * fields are identical.
 */
class CreditNoteController extends Controller
{
    public function __construct(private readonly CreditNoteFormatter $formatter)
    {
    }

    public function store(PeppolInvoiceRequest $request): Response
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
            'number'            => $request->input('number'),
            'issue_date'        => $request->input('issue_date') ?: date('Y-m-d'),
            'currency'          => strtoupper($request->input('currency') ?: ($merchant->default_currency ?? 'EUR')),
            'type_code'         => $request->input('type_code', '381'),
            'note'              => $request->input('note'),
            'buyer_reference'   => $request->input('buyer_reference'),
            'billing_reference' => $request->input('billing_reference'),
            'seller'            => $seller,
            'buyer'             => (array) $request->input('buyer', []),
            'payment'           => $request->input('payment'),
            'lines'             => $request->input('lines'),
        ]);

        if ($request->query('format') === 'base64') {
            return response()->json(['format' => 'peppol-bis-billing-3.0-creditnote', 'credit_note_base64' => base64_encode($xml)]);
        }

        return response($xml)->header('Content-Type', 'application/xml');
    }
}
