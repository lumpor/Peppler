<?php
/**
 * Inbound: pull purchase orders PunchoutFrog received (PEPPOL Order / cXML
 * OrderRequest, already normalized) and create WooCommerce orders from them.
 * Runs hourly via cron, or on demand from the settings page.
 */

defined('ABSPATH') || exit;

class PF_Inbound
{
    const RECEIVED_META = '_punchoutfrog_received_id';

    /** @var PF_Settings */
    private $settings;

    /** @var PF_Client */
    private $client;

    public function __construct($settings, $client)
    {
        $this->settings = $settings;
        $this->client   = $client;

        add_action('punchoutfrog_sync_inbound', array($this, 'sync'));
        add_action('admin_post_punchoutfrog_sync', array($this, 'manual_sync'));
    }

    public function sync()
    {
        if ($this->settings->api_key() === '' || $this->settings->base_url() === '') {
            return;
        }

        $orders = $this->client->inbound_orders();
        if (is_wp_error($orders)) {
            return;
        }

        foreach ($orders as $summary) {
            if (empty($summary['id'])) {
                continue;
            }

            $detail = $this->client->inbound_order($summary['id']);
            if (is_wp_error($detail) || empty($detail['order'])) {
                continue;
            }

            $this->import((int) $summary['id'], $detail['order']);
        }
    }

    public function manual_sync()
    {
        if (! current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You are not allowed to do this.', 'punchoutfrog'));
        }
        check_admin_referer('punchoutfrog_sync');

        $this->sync();

        wp_safe_redirect(admin_url('admin.php?page=punchoutfrog&synced=1'));
        exit;
    }

    /**
     * @param array<string,mixed> $parsed normalized ParsedOrder
     */
    private function import($received_id, $parsed)
    {
        if ($this->already_imported($received_id)) {
            return;
        }

        $order   = wc_create_order();
        $missing = array();

        $lines = isset($parsed['lines']) && is_array($parsed['lines']) ? $parsed['lines'] : array();
        foreach ($lines as $line) {
            $sku      = isset($line['item_id']) ? (string) $line['item_id'] : '';
            $quantity = max(1, (int) (isset($line['quantity']) ? $line['quantity'] : 1));
            $product  = $sku !== '' ? wc_get_product(wc_get_product_id_by_sku($sku)) : false;

            if ($product) {
                $order->add_product($product, $quantity);
            } else {
                // Unknown SKU — record it on the order rather than guessing a product.
                $missing[] = sprintf('%s x%d (%s)', isset($line['name']) ? $line['name'] : $sku, $quantity, $sku);
            }
        }

        $reference = isset($parsed['order_id']) ? (string) $parsed['order_id'] : '';
        $order->set_customer_note(trim(sprintf(
            __('Imported from PunchoutFrog. Buyer PO: %s', 'punchoutfrog'),
            $reference
        )));

        if (! empty($missing)) {
            $order->add_order_note(__('Unmatched lines (no product with that SKU): ', 'punchoutfrog') . implode('; ', $missing));
        }

        $order->update_meta_data(self::RECEIVED_META, (int) $received_id);
        $order->update_meta_data('_punchoutfrog_format', isset($parsed['format']) ? (string) $parsed['format'] : '');
        $order->update_meta_data('_punchoutfrog_buyer_po', $reference);

        $order->calculate_totals();
        $order->update_status('processing', __('PunchoutFrog inbound import', 'punchoutfrog'));
        $order->save();
    }

    private function already_imported($received_id)
    {
        $existing = wc_get_orders(array(
            'limit'      => 1,
            'return'     => 'ids',
            'meta_key'   => self::RECEIVED_META,
            'meta_value' => (int) $received_id,
        ));

        return ! empty($existing);
    }
}
