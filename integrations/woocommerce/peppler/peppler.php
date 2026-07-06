<?php
/**
 * Plugin Name: Peppler for WooCommerce
 * Description: Connects WooCommerce to Peppler — punch-out cart transfer and inbound PEPPOL / cXML purchase orders.
 * Version:     0.1.0
 * Author:      Peppler
 * Requires PHP: 7.4
 * Requires at least: 6.0
 * WC requires at least: 7.0
 * License:     proprietary
 *
 * Reference integration. Written for PHP 7.4+ (WordPress compatibility), so it
 * deliberately avoids the 8.x features used by the Peppler API itself.
 */

defined('ABSPATH') || exit;

define('PEPPLER_VERSION', '0.1.0');
define('PEPPLER_PATH', plugin_dir_path(__FILE__));

require_once PEPPLER_PATH . 'includes/class-peppler-client.php';
require_once PEPPLER_PATH . 'includes/class-peppler-settings.php';
require_once PEPPLER_PATH . 'includes/class-peppler-punchout.php';
require_once PEPPLER_PATH . 'includes/class-peppler-inbound.php';

add_action('plugins_loaded', function () {
    if (! class_exists('WooCommerce')) {
        add_action('admin_notices', function () {
            echo '<div class="notice notice-error"><p>'
                . esc_html__('Peppler requires WooCommerce to be active.', 'peppler')
                . '</p></div>';
        });

        return;
    }

    $settings = new Peppler_Settings();
    $client   = new Peppler_Client($settings->base_url(), $settings->api_key());

    new Peppler_Punchout($settings, $client);
    new Peppler_Inbound($settings, $client);
});

// Hourly inbound order sync.
register_activation_hook(__FILE__, function () {
    if (! wp_next_scheduled('peppler_sync_inbound')) {
        wp_schedule_event(time(), 'hourly', 'peppler_sync_inbound');
    }
});

register_deactivation_hook(__FILE__, function () {
    wp_clear_scheduled_hook('peppler_sync_inbound');
});
