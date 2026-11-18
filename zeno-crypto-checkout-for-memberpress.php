<?php

/**
 * Plugin Name: Zeno Crypto Checkout for MemberPress
 * Description: Accept Crypto Payments in USDT and USDC across Ethereum, BNB Chain, Arbitrum, Base, Polygon, Solana
 * Version: 1.0.4
 * Author: Zeno Bank
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * Text Domain: zeno-crypto-checkout-for-memberpress
 */

defined('ABSPATH') || exit;

define('ZNCCMP_VERSION', '1.0.4');
define('ZNCCMP_API_ENDPOINT', 'https://api.zenobank.io');
define('ZNCCMP_PLUGIN_FILE', __FILE__);
define('ZNCCMP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ZNCCMP_PLUGIN_URL', plugin_dir_url(__FILE__));

add_action(
    'plugins_loaded',
    function () {
        if (! defined('MEPR_VERSION')) {
            add_action(
                'admin_notices',
                function () {
                    echo '<div class="notice notice-error"><p>';
                    esc_html_e('Zeno Crypto Checkout requires MemberPress to be installed and active.', 'zeno-crypto-checkout-for-memberpress');
                    echo '</p></div>';
                }
            );
            return;
        }

        require_once ZNCCMP_PLUGIN_DIR . 'includes/class-znccmp-webhook.php';

        (new ZNCCMP_Webhook())->register();
    },
    11
);

/**
 * Register gateway class directory with MemberPress.
 * MemberPress scans these paths for files matching Mepr*Gateway.php.
 */
add_filter('mepr-gateway-paths', function ($paths) {
    $paths[] = ZNCCMP_PLUGIN_DIR . 'includes';
    return $paths;
});

/**
 * Generate secret on activation.
 */
register_activation_hook(
    __FILE__,
    function () {
        if (! get_option('znccmp_secret')) {
            update_option('znccmp_secret', wp_generate_password(32, false, false));
        }
    }
);

/**
 * Plugin action links (Settings).
 */
add_filter(
    'plugin_action_links_' . plugin_basename(__FILE__),
    function ($links) {
        $settings_url  = admin_url('admin.php?page=memberpress-options#mepr-integration');
        $settings_link = '<a href="' . esc_url($settings_url) . '">' . esc_html__('Settings', 'zeno-crypto-checkout-for-memberpress') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }
);

/**
 * Enqueue admin assets for the gateway settings form on the MemberPress options page.
 */
add_action(
    'admin_enqueue_scripts',
    function ($hook_suffix) {
        if ('memberpress_page_memberpress-options' !== $hook_suffix) {
            return;
        }

        wp_enqueue_style(
            'znccmp-admin-settings',
            ZNCCMP_PLUGIN_URL . 'assets/css/admin-settings.css',
            [],
            ZNCCMP_VERSION
        );

        wp_enqueue_script(
            'znccmp-admin-settings',
            ZNCCMP_PLUGIN_URL . 'assets/js/admin-settings.js',
            ['jquery'],
            ZNCCMP_VERSION,
            true
        );
    }
);
