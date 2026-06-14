<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the order / product info a merchant posts to the payload API.
 *
 * The seller is never accepted here — it always comes from the authenticated
 * merchant's tenant config. Everything else (buyer, currency, line items) is
 * supplied per request.
 */
class PunchoutPayloadRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorisation is handled by the api.key middleware.
        return true;
    }

    /**
     * @return array<string,mixed>
     */
    public function rules(): array
    {
        // The buyer name/org_number are required for OCI & PEPPOL, but not for
        // cXML (which carries the buyer as Credentials), nor on the brokered
        // checkout route — there the protocol lives on the session, not the
        // URL, so we can't tell it apart here and don't hard-require the buyer.
        $protocol      = $this->route('protocol');
        $buyerRequired = $protocol !== null && $protocol !== 'cxml';

        return [
            'currency' => ['nullable', 'string', 'size:3'],

            'buyer'             => [$buyerRequired ? 'required' : 'nullable', 'array'],
            'buyer.name'        => [$buyerRequired ? 'required' : 'nullable', 'string', 'max:255'],
            'buyer.org_number'  => [$buyerRequired ? 'required' : 'nullable', 'string', 'max:64'],
            'buyer.scheme'      => ['nullable', 'string', 'max:16'],
            'buyer.vat_code'    => ['nullable', 'string', 'max:16'],
            'buyer.vat_percent' => ['nullable', 'numeric'],

            'lines'                => ['required', 'array', 'min:1'],
            'lines.*.description'  => ['required', 'string', 'max:255'],
            'lines.*.item_number'  => ['required', 'string', 'max:255'],
            'lines.*.unit_price'   => ['required', 'numeric', 'min:0'],
            'lines.*.quantity'     => ['required', 'integer', 'min:1'],
            'lines.*.unit'         => ['nullable', 'string', 'max:8'],
            'lines.*.unit_code'    => ['nullable', 'string', 'max:8'],
            'lines.*.unspsc'       => ['nullable', 'string', 'max:32'],
            'lines.*.lead_time'    => ['nullable'],
            'lines.*.vat_code'     => ['nullable', 'string', 'max:16'],
            'lines.*.vat_percent'  => ['nullable', 'numeric'],
            'lines.*.properties'   => ['nullable', 'array'],

            // Only required when you want us to render a ready-to-submit form.
            'return_url' => ['nullable', 'url'],
            'render'     => ['nullable', Rule::in(['fields', 'inputs', 'page'])],
        ];
    }

    public function currencyOrDefault(string $fallback): string
    {
        return strtoupper($this->input('currency') ?: $fallback);
    }
}
