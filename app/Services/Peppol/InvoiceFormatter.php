<?php

namespace App\Services\Peppol;

/**
 * Builds a PEPPOL BIS Billing 3.0 invoice (UBL Invoice, EN 16931).
 *
 * The structure lives in {@see BillingWriter}; this class just supplies the
 * invoice-specific element names via {@see BillingDocType::invoice()}.
 *
 * Grounded in https://docs.peppol.eu/poacc/billing/3.0/ and the OpenPEPPOL
 * example (peppol-bis-invoice-3).
 */
class InvoiceFormatter extends BillingWriter
{
    /** @param array<string,mixed> $invoice */
    public function build(array $invoice): string
    {
        return $this->buildBilling($invoice, BillingDocType::invoice());
    }
}
