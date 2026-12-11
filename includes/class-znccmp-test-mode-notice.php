<?php

defined('ABSPATH') || exit;

/**
 * Tells the admin that a gateway saved with the retired "Test mode" is paused (see MeprZenoGateway::is_paused()).
 */
class ZNCCMP_Test_Mode_Notice
{
    public function register(): void
    {
        add_action('admin_notices', array($this, 'render'));
    }

    public function render(): void
    {
        if (! current_user_can('manage_options') || ! $this->has_paused_gateway()) {
            return;
        }

        echo '<div class="notice notice-warning"><p>';
        esc_html_e('Zeno Crypto Checkout no longer has a test mode. Your gateway was in test mode, so it has been paused instead of being shown to all your members. Review the gateway and save the MemberPress settings when you are ready to accept payments.', 'zeno-crypto-checkout-for-memberpress');
        echo ' <a href="' . esc_url(admin_url('admin.php?page=memberpress-options#mepr-integration')) . '">' . esc_html__('Open settings', 'zeno-crypto-checkout-for-memberpress') . '</a>';
        echo '</p></div>';
    }

    private function has_paused_gateway(): bool
    {
        foreach ((array) MeprOptions::fetch()->integrations as $integration) {
            if ('MeprZenoGateway' === ($integration['gateway'] ?? '') && ! empty($integration['test_mode'])) {
                return true;
            }
        }

        return false;
    }
}
