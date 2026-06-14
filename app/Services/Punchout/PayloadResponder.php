<?php

namespace App\Services\Punchout;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Turns a {@see PunchoutPayload} into an HTTP response — the one place that
 * knows how to render fields vs. an XML document, for both the auto-submit page
 * (brokered flow) and the JSON API's `render` options.
 */
class PayloadResponder
{
    public function __construct(private readonly FormRenderer $renderer)
    {
    }

    /** A self-submitting HTML page that POSTs the payload back to $returnUrl. */
    public function autoSubmitPage(PunchoutPayload $payload, string $returnUrl): Response
    {
        $html = $payload->isDocument()
            ? $this->renderer->cxmlAutoSubmitPage($returnUrl, $payload->document)
            : $this->renderer->autoSubmitPage($returnUrl, $payload->fields);

        return response($html)->header('Content-Type', 'text/html');
    }

    /**
     * Shape the stateless API response per the caller's `render` preference:
     *   fields (default) | inputs | page.
     */
    public function api(string $render, PunchoutPayload $payload, ?string $returnUrl): SymfonyResponse
    {
        return match ($render) {
            'page' => $returnUrl
                ? $this->autoSubmitPage($payload, $returnUrl)
                : response()->json(['message' => 'render=page requires a return_url.'], 422),

            'inputs' => response()->json([
                'protocol' => $payload->protocol,
                'inputs'   => $this->hiddenInputs($payload),
            ]),

            default => $this->valueResponse($payload),
        };
    }

    private function hiddenInputs(PunchoutPayload $payload): string
    {
        return $payload->isDocument()
            ? sprintf('<input type="hidden" name="%s" value="%s">', CxmlFormatter::POST_FIELD, e($payload->document))
            : $this->renderer->hiddenInputs($payload->fields)->toHtml();
    }

    private function valueResponse(PunchoutPayload $payload): JsonResponse
    {
        return $payload->isDocument()
            ? response()->json(['protocol' => $payload->protocol, 'cxml' => $payload->document])
            : response()->json(['protocol' => $payload->protocol, 'fields' => $payload->fields]);
    }
}
