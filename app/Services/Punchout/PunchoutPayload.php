<?php

namespace App\Services\Punchout;

/**
 * The result of building a punch-out return: either a name => value field map
 * (OCI / PEPPOL) or a single XML document (cXML). {@see PayloadResponder} turns
 * it into the right HTTP response without the callers caring which it is.
 */
class PunchoutPayload
{
    /**
     * @param  array<string,string|int>|null  $fields
     */
    private function __construct(
        public readonly string $protocol,
        public readonly ?array $fields = null,
        public readonly ?string $document = null,
    ) {
    }

    /** @param array<string,string|int> $fields */
    public static function fields(string $protocol, array $fields): self
    {
        return new self($protocol, fields: $fields);
    }

    public static function document(string $protocol, string $document): self
    {
        return new self($protocol, document: $document);
    }

    public function isDocument(): bool
    {
        return $this->document !== null;
    }
}
