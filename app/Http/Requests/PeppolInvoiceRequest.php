<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the data a merchant posts to build a PEPPOL BIS Billing 3.0 invoice.
 * The seller defaults to the merchant's own identity; the buyer, lines and
 * invoice metadata come per request.
 */
class PeppolInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // handled by the api.key middleware
    }

    /**
     * @return array<string,mixed>
     */
    public function rules(): array
    {
        return [
            'number'          => ['required', 'string', 'max:64'],
            'issue_date'      => ['nullable', 'date_format:Y-m-d'],
            'due_date'        => ['nullable', 'date_format:Y-m-d'],
            'currency'        => ['nullable', 'string', 'size:3'],
            'type_code'       => ['nullable', 'string', 'max:4'],
            'buyer_reference' => ['nullable', 'string', 'max:255'],
            'note'            => ['nullable', 'string'],

            // Seller is optional — merchant config fills the rest.
            'seller'         => ['nullable', 'array'],
            'seller.vat_id'  => ['nullable', 'string', 'max:64'],
            'seller.country' => ['nullable', 'string', 'size:2'],

            'buyer'              => ['required', 'array'],
            'buyer.name'         => ['required', 'string', 'max:255'],
            'buyer.country'      => ['required', 'string', 'size:2'],
            'buyer.vat_id'       => ['nullable', 'string', 'max:64'],
            'buyer.endpoint_id'  => ['nullable', 'string', 'max:255'],

            'payment'            => ['nullable', 'array'],

            'lines'                => ['required', 'array', 'min:1'],
            'lines.*.name'         => ['required', 'string', 'max:255'],
            'lines.*.quantity'     => ['required', 'numeric'],
            'lines.*.unit_price'   => ['required', 'numeric'],
            'lines.*.unit_code'    => ['nullable', 'string', 'max:8'],
            'lines.*.vat_category' => ['nullable', 'string', 'max:4'],
            'lines.*.vat_percent'  => ['nullable', 'numeric'],
        ];
    }
}
