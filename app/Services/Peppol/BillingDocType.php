<?php

namespace App\Services\Peppol;

/**
 * The handful of element names/values that distinguish a BIS Billing Invoice
 * from a Credit Note. Everything else is shared by {@see BillingWriter}.
 */
final class BillingDocType
{
    public function __construct(
        public readonly string $root,
        public readonly string $namespace,
        public readonly string $typeCodeElement,
        public readonly string $typeCode,
        public readonly string $lineElement,
        public readonly string $quantityElement,
        public readonly bool $hasDueDate,
    ) {
    }

    public static function invoice(): self
    {
        return new self(
            root: 'Invoice',
            namespace: 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2',
            typeCodeElement: 'cbc:InvoiceTypeCode',
            typeCode: '380',
            lineElement: 'cac:InvoiceLine',
            quantityElement: 'cbc:InvoicedQuantity',
            hasDueDate: true,
        );
    }

    public static function creditNote(): self
    {
        return new self(
            root: 'CreditNote',
            namespace: 'urn:oasis:names:specification:ubl:schema:xsd:CreditNote-2',
            typeCodeElement: 'cbc:CreditNoteTypeCode',
            typeCode: '381',
            lineElement: 'cac:CreditNoteLine',
            quantityElement: 'cbc:CreditedQuantity',
            hasDueDate: false,
        );
    }
}
