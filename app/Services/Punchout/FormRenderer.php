<?php

namespace App\Services\Punchout;

use App\Services\Punchout\CxmlFormatter;
use Illuminate\Support\HtmlString;

/**
 * Renders a punch-out field map into the HTML the procurement system expects:
 * a set of hidden inputs, optionally wrapped in a self-submitting form that
 * POSTs back to the return URL.
 */
class FormRenderer
{
    /**
     * Hidden <input> tags only — suitable for injecting into a form the caller
     * already controls (mirrors the original shop's AJAX response).
     *
     * @param  array<string,string|int>  $fields
     */
    public function hiddenInputs(array $fields): HtmlString
    {
        $html = '';
        foreach ($fields as $key => $value) {
            $html .= sprintf('<input type="hidden" name="%s" value="%s">', e($key), e($value));
        }

        return new HtmlString($html);
    }

    /**
     * A complete, auto-submitting HTML document that POSTs the fields back to
     * $returnUrl. Useful for the brokered flow where we return the basket to
     * the procurement system on the buyer's behalf.
     *
     * @param  array<string,string|int>  $fields
     */
    public function autoSubmitPage(string $returnUrl, array $fields): string
    {
        $inputs = $this->hiddenInputs($fields)->toHtml();
        $action = e($returnUrl);

        return $this->wrapAutoSubmit($action, $inputs);
    }

    /**
     * Auto-submitting page that posts a cXML PunchOutOrderMessage back to the
     * BrowserFormPost URL in the hidden "cXML-urlencoded" field. e() escapes the
     * document for the attribute (" -> &quot;, & -> &amp;) as the spec requires.
     */
    public function cxmlAutoSubmitPage(string $returnUrl, string $cxmlDocument): string
    {
        $input = sprintf('<input type="hidden" name="%s" value="%s">', CxmlFormatter::POST_FIELD, e($cxmlDocument));

        return $this->wrapAutoSubmit(e($returnUrl), $input);
    }

    private function wrapAutoSubmit(string $action, string $inputs): string
    {
        return <<<HTML
        <!DOCTYPE html>
        <html lang="en">
        <head><meta charset="utf-8"><title>Returning your basket…</title></head>
        <body onload="document.forms[0].submit()">
            <form method="POST" action="{$action}">
                {$inputs}
                <noscript><button type="submit">Continue</button></noscript>
            </form>
        </body>
        </html>
        HTML;
    }
}
