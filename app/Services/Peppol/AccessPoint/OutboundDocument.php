<?php

namespace App\Services\Peppol\AccessPoint;

/**
 * A UBL document ready to transmit, with the routing metadata a PEPPOL Access
 * Point needs: the sender/receiver participant identifiers (scheme:value, e.g.
 * "0007:5567703912") and the document-type / process identifiers.
 */
final class OutboundDocument
{
    public function __construct(
        public readonly string $senderId,
        public readonly string $receiverId,
        public readonly string $documentTypeId,   // the document's CustomizationID
        public readonly string $processId,        // the document's ProfileID
        public readonly string $payload,          // UBL XML
    ) {
    }

    /** Build the "scheme:value" participant identifier PEPPOL uses. */
    public static function participant(?string $scheme, ?string $value): string
    {
        return trim((string) $scheme).':'.trim((string) $value);
    }
}
