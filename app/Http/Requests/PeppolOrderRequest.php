<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the data a merchant posts to build a PEPPOL BIS Ordering 3.0 Order.
 * The seller (supplier) defaults to the merchant; the buyer, lines and order
 * metadata come per request.
 */
class PeppolOrderRequest extends FormRequest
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
            'number'             => ['required', 'string', 'max:64'],
            'issue_date'         => ['nullable', 'date_format:Y-m-d'],
            'currency'           => ['nullable', 'string', 'size:3'],
            'order_type_code'    => ['nullable', 'string', 'max:4'],
            'note'               => ['nullable', 'string'],
            'customer_reference' => ['nullable', 'string', 'max:255'],
            'accounting_cost'    => ['nullable', 'string', 'max:255'],

            'seller'         => ['nullable', 'array'],
            'seller.country' => ['nullable', 'string', 'size:2'],

            'buyer'             => ['required', 'array'],
            'buyer.name'        => ['required', 'string', 'max:255'],
            'buyer.country'     => ['required', 'string', 'size:2'],
            'buyer.endpoint_id' => ['nullable', 'string', 'max:255'],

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
