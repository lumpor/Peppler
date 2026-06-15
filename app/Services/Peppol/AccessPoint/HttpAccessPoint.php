<?php

namespace App\Services\Peppol\AccessPoint;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Skeleton Access Point that POSTs to a real provider's HTTP API.
 *
 * Every provider (e.g. Storecove, Tickstar/Pagero, Unimaze, Ecosio, …) exposes
 * a different REST API, so this is intentionally a TEMPLATE: the request shape
 * and response mapping below must be adapted to your chosen provider's docs.
 * The routing inputs (sender/receiver/document-type) are provider-agnostic.
 *
 * Enable with PEPPOL_AP_DRIVER=http plus PEPPOL_AP_BASE_URL / PEPPOL_AP_API_KEY.
 */
class HttpAccessPoint implements AccessPointClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly ?string $apiKey,
        private readonly string $provider = 'http',
    ) {
    }

    public function send(OutboundDocument $document): TransmissionResult
    {
        if ($this->baseUrl === '') {
            throw new RuntimeException('PEPPOL Access Point base URL is not configured (PEPPOL_AP_BASE_URL).');
        }

        // ---- Adapt this block to your provider's API ------------------------
        $response = Http::withToken((string) $this->apiKey)
            ->acceptJson()
            ->post(rtrim($this->baseUrl, '/').'/documents', [
                'sender'       => $document->senderId,
                'receiver'     => $document->receiverId,
                'documentType' => $document->documentTypeId,
                'process'      => $document->processId,
                'document'     => base64_encode($document->payload),
            ]);

        return new TransmissionResult(
            accepted: $response->successful(),
            messageId: (string) $response->json('id', ''),   // map to the provider's message id
            provider: $this->provider,
            detail: $response->successful() ? null : 'Provider responded '.$response->status().': '.$response->body(),
        );
        // ---------------------------------------------------------------------
    }
}
