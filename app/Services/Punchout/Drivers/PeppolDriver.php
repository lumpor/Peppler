<?php

namespace App\Services\Punchout\Drivers;

use App\Models\Merchant;
use App\Models\PunchoutSession;
use App\Services\Punchout\PeppolFormatter;
use App\Services\Punchout\PunchoutPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class PeppolDriver extends AbstractDriver
{
    public function __construct(private readonly PeppolFormatter $formatter)
    {
    }

    public function protocol(): string
    {
        return 'peppol';
    }

    public function capture(Request $request, Merchant $merchant, PunchoutSession $session): ?Response
    {
        $postUrl = $request->input('post_url');
        $specId  = $request->input('return_object_spec_id');

        if (! $postUrl || $specId !== PeppolFormatter::SPEC_ID) {
            Log::warning('PEPPOL login missing/invalid params', [
                'merchant_id' => $merchant->id,
                'post_url'    => $postUrl,
                'spec_id'     => $specId,
            ]);
            abort(400, 'Missing post_url or invalid return_object_spec_id for PEPPOL punch-out.');
        }

        $session->fill([
            'return_url' => $postUrl,
            'buyer_id'   => $request->input('buyer_id'),
        ]);

        return null;
    }

    public function buildPayload(Merchant $merchant, array $buyer, array $lines, string $currency, array $context = []): PunchoutPayload
    {
        return PunchoutPayload::fields('peppol', $this->formatter->responseFields($merchant, $buyer, $lines, $currency));
    }
}
