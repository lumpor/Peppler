<?php

namespace App\Services\Punchout\Drivers;

use App\Models\Merchant;
use App\Models\PunchoutSession;
use App\Services\Punchout\CxmlFormatter;
use App\Services\Punchout\PunchoutPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * cXML is the one protocol with a real two-step setup handshake: an XML
 * PunchOutSetupRequest in, an XML PunchOutSetupResponse (StartPage) back, and
 * a PunchOutOrderMessage posted to the BrowserFormPost URL at checkout.
 */
class CxmlDriver extends AbstractDriver
{
    public function __construct(private readonly CxmlFormatter $formatter)
    {
    }

    public function protocol(): string
    {
        return 'cxml';
    }

    public function capture(Request $request, Merchant $merchant, PunchoutSession $session): ?Response
    {
        try {
            $parsed = $this->formatter->parseSetupRequest($request->getContent());
        } catch (\Throwable $e) {
            Log::warning('cXML setup parse failed', ['merchant_id' => $merchant->id, 'error' => $e->getMessage()]);

            return $this->xml($this->formatter->statusResponse(400, 'Malformed PunchOutSetupRequest'), 400);
        }

        if (! $this->formatter->authenticate($merchant, $parsed)) {
            Log::warning('cXML setup auth failed', ['merchant_id' => $merchant->id]);

            return $this->xml($this->formatter->statusResponse(401, 'Unauthorized'), 401);
        }

        if (empty($parsed['return_url'])) {
            return $this->xml($this->formatter->statusResponse(400, 'Missing BrowserFormPost URL'), 400);
        }

        $session->fill([
            'return_url'   => $parsed['return_url'],
            'buyer_cookie' => $parsed['buyer_cookie'],
            'operation'    => $parsed['operation'],
            'credentials'  => $parsed['credentials'],
        ]);

        return null;
    }

    /** Answer the setup request with a PunchOutSetupResponse carrying the StartPage. */
    public function onward(string $startPageUrl, PunchoutSession $session): Response
    {
        return $this->xml($this->formatter->setupResponse($startPageUrl), 200);
    }

    public function buildPayload(Merchant $merchant, array $buyer, array $lines, string $currency, array $context = []): PunchoutPayload
    {
        $document = $this->formatter->orderMessage(
            $context['credentials'] ?? $this->deriveCredentials($merchant, $buyer),
            $context['buyer_cookie'] ?? null,
            $lines,
            $currency,
            $context['operation'] ?? 'create',
        );

        return PunchoutPayload::document('cxml', $document);
    }

    public function sessionContext(PunchoutSession $session): array
    {
        return [
            'credentials'  => $session->credentials,
            'buyer_cookie' => $session->buyer_cookie,
            'operation'    => $session->operation,
        ];
    }

    public function requestContext(Request $request): array
    {
        return array_filter([
            'credentials'  => $request->input('credentials'),
            'buyer_cookie' => $request->input('buyer_cookie'),
        ], fn ($v) => $v !== null);
    }

    /**
     * Derive From/To/Sender when the caller didn't supply explicit credentials:
     * the buyer becomes From, the merchant's cXML identity becomes To/Sender.
     *
     * @return array<string,array<string,string>>
     */
    private function deriveCredentials(Merchant $merchant, array $buyer): array
    {
        $supplier = ['domain' => $merchant->cxml_domain, 'identity' => (string) $merchant->cxml_identity];

        return [
            'from'   => [
                'domain'   => $buyer['cxml_domain'] ?? $merchant->cxml_domain,
                'identity' => (string) ($buyer['cxml_identity'] ?? ($buyer['org_number'] ?? '')),
            ],
            'to'     => $supplier,
            'sender' => $supplier,
        ];
    }

    private function xml(string $body, int $status): Response
    {
        return response($body, $status)->header('Content-Type', 'application/xml');
    }
}
