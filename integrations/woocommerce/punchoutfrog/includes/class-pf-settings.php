<?php
/**
 * Admin settings: PunchoutFrog API URL + key, and an optional default buyer for
 * the OCI/PEPPOL "FROM" identity. Adds a page under WooCommerce.
 */

defined('ABSPATH') || exit;

class PF_Settings
{
    const OPTION = 'punchoutfrog_settings';
    const GROUP  = 'punchoutfrog_group';

    public function __construct()
    {
        add_action('admin_menu', array($this, 'menu'));
        add_action('admin_init', array($this, 'register'));
    }

    private function get($key, $default = '')
    {
        $options = get_option(self::OPTION, array());

        return isset($options[$key]) ? $options[$key] : $default;
    }

    public function base_url()
    {
        return rtrim((string) $this->get('base_url'), '/');
    }

    public function api_key()
    {
        return (string) $this->get('api_key');
    }

    public function buyer_name()
    {
        return (string) $this->get('buyer_name');
    }

    public function buyer_org()
    {
        return (string) $this->get('buyer_org');
    }

    public function menu()
    {
        add_submenu_page(
            'woocommerce',
            __('PunchoutFrog', 'punchoutfrog'),
            __('PunchoutFrog', 'punchoutfrog'),
            'manage_woocommerce',
            'punchoutfrog',
            array($this, 'render')
        );
    }

    public function register()
    {
        register_setting(self::GROUP, self::OPTION, array('sanitize_callback' => array($this, 'sanitize')));
    }

    public function sanitize($input)
    {
        $input = is_array($input) ? $input : array();

        return array(
            'base_url'   => esc_url_raw(isset($input['base_url']) ? $input['base_url'] : ''),
            'api_key'    => sanitize_text_field(isset($input['api_key']) ? $input['api_key'] : ''),
            'buyer_name' => sanitize_text_field(isset($input['buyer_name']) ? $input['buyer_name'] : ''),
            'buyer_org'  => sanitize_text_field(isset($input['buyer_org']) ? $input['buyer_org'] : ''),
        );
    }

    public function render()
    {
        if (! current_user_can('manage_woocommerce')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('PunchoutFrog', 'punchoutfrog'); ?></h1>

            <?php if (isset($_GET['synced'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Inbound orders synced.', 'punchoutfrog'); ?></p></div>
            <?php endif; ?>

            <form action="options.php" method="post">
                <?php settings_fields(self::GROUP); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="pf_base_url"><?php esc_html_e('API base URL', 'punchoutfrog'); ?></label></th>
                        <td><input name="<?php echo esc_attr(self::OPTION); ?>[base_url]" id="pf_base_url" type="url" class="regular-text" value="<?php echo esc_attr($this->base_url()); ?>" placeholder="https://app.punchoutfrog.com"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="pf_api_key"><?php esc_html_e('API key', 'punchoutfrog'); ?></label></th>
                        <td><input name="<?php echo esc_attr(self::OPTION); ?>[api_key]" id="pf_api_key" type="text" class="regular-text" value="<?php echo esc_attr($this->api_key()); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="pf_buyer_name"><?php esc_html_e('Default buyer name', 'punchoutfrog'); ?></label></th>
                        <td><input name="<?php echo esc_attr(self::OPTION); ?>[buyer_name]" id="pf_buyer_name" type="text" class="regular-text" value="<?php echo esc_attr($this->buyer_name()); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="pf_buyer_org"><?php esc_html_e('Default buyer org number', 'punchoutfrog'); ?></label></th>
                        <td><input name="<?php echo esc_attr(self::OPTION); ?>[buyer_org]" id="pf_buyer_org" type="text" class="regular-text" value="<?php echo esc_attr($this->buyer_org()); ?>"></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>

            <hr>
            <h2><?php esc_html_e('Inbound orders', 'punchoutfrog'); ?></h2>
            <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                <input type="hidden" name="action" value="punchoutfrog_sync">
                <?php wp_nonce_field('punchoutfrog_sync'); ?>
                <?php submit_button(__('Sync inbound orders now', 'punchoutfrog'), 'secondary'); ?>
            </form>
        </div>
        <?php
    }
}
