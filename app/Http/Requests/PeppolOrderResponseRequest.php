<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the data a merchant posts to build a PEPPOL BIS Ordering 3.0
 * Order Response (the supplier's reply to a received order).
 */
class PeppolOrderResponseRequest extends FormRequest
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
            // AP = accepted, RE = rejected, CA = conditionally accepted, AB = acknowledged.
            'response_code'   => ['nullable', Rule::in(['AP', 'RE', 'CA', 'AB'])],
            'currency'        => ['nullable', 'string', 'size:3'],
            'note'            => ['nullable', 'string'],
            'order_reference' => ['required', 'string', 'max:64'],

            'seller'      => ['nullable', 'array'],
            'buyer'       => ['required', 'array'],
            'buyer.name'  => ['required', 'string', 'max:255'],

            'lines'                    => ['required', 'array', 'min:1'],
            'lines.*.name'             => ['required', 'string', 'max:255'],
            'lines.*.quantity'         => ['required', 'numeric'],
            'lines.*.unit_code'        => ['nullable', 'string', 'max:8'],
            'lines.*.line_status_code' => ['nullable', 'string', 'max:4'],
            'lines.*.unit_price'       => ['nullable', 'numeric'],
        ];
    }
}
