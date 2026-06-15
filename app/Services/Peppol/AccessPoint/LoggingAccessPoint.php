<?php

namespace App\Services\Peppol\AccessPoint;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Default stub Access Point: logs the document and returns a synthetic
 * accepted result WITHOUT transmitting anything. Lets the whole pipeline run
 * end-to-end in development; swap in {@see HttpAccessPoint} (driver=http) once
 * you have a real provider.
 */
class LoggingAccessPoint implements AccessPointClient
{
    public function send(OutboundDocument $document): TransmissionResult
    {
        $messageId = (string) Str::uuid();

        Log::info('PEPPOL Access Point (stub) — document NOT transmitted', [
            'message_id'  => $messageId,
            'sender'      => $document->senderId,
            'receiver'    => $document->receiverId,
            'document'    => $document->documentTypeId,
            'process'     => $document->processId,
            'bytes'       => strlen($document->payload),
        ]);

        return new TransmissionResult(
            accepted: true,
            messageId: $messageId,
            provider: 'log-stub',
            detail: 'Logged only — no real transmission. Set PEPPOL_AP_DRIVER=http and configure a provider to send for real.',
        );
    }
}
