<?php
/**
 * Punch-out front end: capture the session token when the buyer lands from the
 * procurement system, and replace checkout with a "Transfer cart" button that
 * posts the cart to PunchoutFrog (which returns it to the procurement system).
 */

defined('ABSPATH') || exit;

class PF_Punchout
{
    const SESSION_KEY = 'punchoutfrog_session';

    /** @var PF_Settings */
    private $settings;

    /** @var PF_Client */
    private $client;

    public function __construct($settings, $client)
    {
        $this->settings = $settings;
        $this->client   = $client;

        add_action('wp', array($this, 'capture_session'));
        // Show the transfer button at the top of the cart totals, in punch-out mode.
        add_action('woocommerce_proceed_to_checkout', array($this, 'render_transfer_button'), 5);
    }

    /** Store ?punchout_session=token from the landing redirect into the WC session. */
    public function capture_session()
    {
        if (! isset($_GET['punchout_session']) || ! $this->wc_session()) {
            return;
        }

        $token = sanitize_text_field(wp_unslash($_GET['punchout_session']));
        if ($token !== '') {
            $this->wc_session()->set(self::SESSION_KEY, $token);
        }
    }

    public function render_transfer_button()
    {
        $token = $this->active_token();
        if ($token === '' || $this->settings->base_url() === '') {
            return;
        }

        $lines = $this->cart_lines();
        if (empty($lines)) {
            return;
        }

        echo '<form method="post" action="' . esc_url($this->client->checkout_url($token)) . '" class="punchoutfrog-transfer">';

        if ($this->settings->buyer_name() !== '') {
            echo '<input type="hidden" name="buyer[name]" value="' . esc_attr($this->settings->buyer_name()) . '">';
        }
        if ($this->settings->buyer_org() !== '') {
            echo '<input type="hidden" name="buyer[org_number]" value="' . esc_attr($this->settings->buyer_org()) . '">';
        }

        foreach ($lines as $i => $line) {
            foreach ($line as $key => $value) {
                printf(
                    '<input type="hidden" name="lines[%s][%s]" value="%s">',
                    esc_attr($i),
                    esc_attr($key),
                    esc_attr($value)
                );
            }
        }

        echo '<button type="submit" class="button alt">'
            . esc_html__('Transfer cart to procurement system', 'punchoutfrog')
            . '</button>';
        echo '</form>';
    }

    private function active_token()
    {
        $session = $this->wc_session();

        return $session ? (string) $session->get(self::SESSION_KEY, '') : '';
    }

    /**
     * Map the WooCommerce cart to PunchoutFrog's `lines` shape.
     *
     * @return array<int,array<string,mixed>>
     */
    private function cart_lines()
    {
        if (! function_exists('WC') || ! WC()->cart) {
            return array();
        }

        $lines = array();
        foreach (WC()->cart->get_cart() as $item) {
            /** @var WC_Product $product */
            $product = $item['data'];

            $lines[] = array(
                'description' => $product->get_name(),
                'item_number' => $product->get_sku(),
                'unit_price'  => wc_format_decimal(wc_get_price_excluding_tax($product), 2),
                'quantity'    => (int) $item['quantity'],
                'unspsc'      => (string) $product->get_meta('_unspsc'),
            );
        }

        return $lines;
    }

    private function wc_session()
    {
        return function_exists('WC') && WC()->session ? WC()->session : null;
    }
}
