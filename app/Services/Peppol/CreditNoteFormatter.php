<?php

namespace App\Services\Peppol;

/**
 * Builds a PEPPOL BIS Billing 3.0 Credit Note (UBL CreditNote, EN 16931).
 *
 * Same EN 16931 body as the invoice, but the CreditNote-2 root,
 * CreditNoteTypeCode 381, and CreditNoteLine/CreditedQuantity elements — see
 * {@see BillingDocType::creditNote()}. A credit note should reference the
 * invoice it corrects via the `billing_reference` field.
 *
 * Grounded in the OpenPEPPOL structure file (peppol-bis-invoice-3,
 * structure/syntax/ubl-creditnote.xml).
 */
class CreditNoteFormatter extends BillingWriter
{
    /** @param array<string,mixed> $creditNote */
    public function build(array $creditNote): string
    {
        return $this->buildBilling($creditNote, BillingDocType::creditNote());
    }
}
