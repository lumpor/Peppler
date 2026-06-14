<?php

namespace App\Services\Punchout\Drivers;

use App\Models\Merchant;
use App\Models\PunchoutSession;
use App\Services\Punchout\OciFormatter;
use App\Services\Punchout\PunchoutPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class OciDriver extends AbstractDriver
{
    public function __construct(private readonly OciFormatter $formatter)
    {
    }

    public function protocol(): string
    {
        return 'oci';
    }

    public function capture(Request $request, Merchant $merchant, PunchoutSession $session): ?Response
    {
        $hookUrl = $request->input('HOOK_URL');

        if (! $hookUrl) {
            Log::warning('OCI login missing HOOK_URL', ['merchant_id' => $merchant->id]);
            abort(400, 'Missing HOOK_URL for OCI punch-out.');
        }

        $session->fill([
            'return_url'   => $hookUrl,
            'buyer_cookie' => $request->input('BUYERCOOKIE'),
            'target'       => $request->input('~TARGET'),
            'okcode'       => $request->input('~OkCode'),
            'caller'       => $request->input('~CALLER'),
        ]);

        return null;
    }

    public function buildPayload(Merchant $merchant, array $buyer, array $lines, string $currency, array $context = []): PunchoutPayload
    {
        return PunchoutPayload::fields('oci', $this->formatter->format($merchant, $buyer, $lines, $currency, $context));
    }

    /** OCI echoes BUYERCOOKIE / ~OkCode / ~TARGET / ~CALLER back in the order. */
    public function sessionContext(PunchoutSession $session): array
    {
        return [
            'buyer_cookie' => $session->buyer_cookie,
            'okcode'       => $session->okcode,
            'target'       => $session->target,
            'caller'       => $session->caller,
        ];
    }
}
