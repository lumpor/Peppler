<?php
/**
 * Thin HTTP client for the Peppler API (uses the WordPress HTTP API).
 */

defined('ABSPATH') || exit;

class Peppler_Client
{
    /** @var string */
    private $base_url;

    /** @var string */
    private $api_key;

    public function __construct($base_url, $api_key)
    {
        $this->base_url = rtrim((string) $base_url, '/');
        $this->api_key  = (string) $api_key;
    }

    /**
     * The browser-facing checkout URL. The "Transfer cart" form posts straight
     * to it so Peppler can return the auto-submit form that hands the cart
     * back to the procurement system from the buyer's own browser.
     */
    public function checkout_url($token)
    {
        return $this->base_url . '/punchout/checkout/' . rawurlencode($token);
    }

    /**
     * List inbound purchase orders awaiting import.
     *
     * @return array|WP_Error
     */
    public function inbound_orders()
    {
        $response = $this->get('/api/v1/inbound/orders');
        if (is_wp_error($response)) {
            return $response;
        }

        return isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
    }

    /**
     * Fetch a single inbound order (with the normalized payload).
     *
     * @return array|WP_Error
     */
    public function inbound_order($id)
    {
        return $this->get('/api/v1/inbound/orders/' . absint($id));
    }

    /**
     * @return array|WP_Error  Decoded JSON body, or WP_Error on failure.
     */
    private function get($path)
    {
        if ($this->base_url === '' || $this->api_key === '') {
            return new WP_Error('peppler_unconfigured', __('Peppler API URL or key is not configured.', 'peppler'));
        }

        $response = wp_remote_get($this->base_url . $path, array(
            'timeout' => 20,
            'headers' => array(
                'X-API-Key' => $this->api_key,
                'Accept'    => 'application/json',
            ),
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($code < 200 || $code >= 300) {
            return new WP_Error('peppler_http_error', sprintf(__('Peppler returned HTTP %d.', 'peppler'), $code));
        }

        return is_array($body) ? $body : array();
    }
}
