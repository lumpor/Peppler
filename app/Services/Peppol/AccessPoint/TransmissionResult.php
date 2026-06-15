<?php

namespace App\Services\Peppol\AccessPoint;

/**
 * The outcome of handing a document to an Access Point.
 */
final class TransmissionResult
{
    public function __construct(
        public readonly bool $accepted,
        public readonly string $messageId,
        public readonly string $provider,
        public readonly ?string $detail = null,
    ) {
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'accepted'   => $this->accepted,
            'message_id' => $this->messageId,
            'provider'   => $this->provider,
            'detail'     => $this->detail,
        ];
    }
}
