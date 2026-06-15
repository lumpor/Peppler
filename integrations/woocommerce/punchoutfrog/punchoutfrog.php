<?php
/**
 * Plugin Name: PunchoutFrog for WooCommerce
 * Description: Connects WooCommerce to PunchoutFrog — punch-out cart transfer and inbound PEPPOL / cXML purchase orders.
 * Version:     0.1.0
 * Author:      PunchoutFrog
 * Requires PHP: 7.4
 * Requires at least: 6.0
 * WC requires at least: 7.0
 * License:     proprietary
 *
 * Reference integration. Written for PHP 7.4+ (WordPress compatibility), so it
 * deliberately avoids the 8.x features used by the PunchoutFrog API itself.
 */

defined('ABSPATH') || exit;

define('PUNCHOUTFROG_VERSION', '0.1.0');
define('PUNCHOUTFROG_PATH', plugin_dir_path(__FILE__));

require_once PUNCHOUTFROG_PATH . 'includes/class-pf-client.php';
require_once PUNCHOUTFROG_PATH . 'includes/class-pf-settings.php';
require_once PUNCHOUTFROG_PATH . 'includes/class-pf-punchout.php';
require_once PUNCHOUTFROG_PATH . 'includes/class-pf-inbound.php';

add_action('plugins_loaded', function () {
    if (! class_exists('WooCommerce')) {
        add_action('admin_notices', function () {
            echo '<div class="notice notice-error"><p>'
                . esc_html__('PunchoutFrog requires WooCommerce to be active.', 'punchoutfrog')
                . '</p></div>';
        });

        return;
    }

    $settings = new PF_Settings();
    $client   = new PF_Client($settings->base_url(), $settings->api_key());

    new PF_Punchout($settings, $client);
    new PF_Inbound($settings, $client);
});

// Hourly inbound order sync.
register_activation_hook(__FILE__, function () {
    if (! wp_next_scheduled('punchoutfrog_sync_inbound')) {
        wp_schedule_event(time(), 'hourly', 'punchoutfrog_sync_inbound');
    }
});

register_deactivation_hook(__FILE__, function () {
    wp_clear_scheduled_hook('punchoutfrog_sync_inbound');
});
