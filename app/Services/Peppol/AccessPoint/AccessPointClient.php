<?php

namespace App\Services\Peppol\AccessPoint;

/**
 * Transmits a PEPPOL document over the network.
 *
 * PunchoutFrog never joins the PEPPOL network directly — it hands finished UBL
 * documents to a certified Access Point. This contract keeps the AP a swappable
 * backend: today a {@see LoggingAccessPoint} stub, tomorrow an
 * {@see HttpAccessPoint} talking to a real provider, with no change to callers.
 */
interface AccessPointClient
{
    public function send(OutboundDocument $document): TransmissionResult;
}
