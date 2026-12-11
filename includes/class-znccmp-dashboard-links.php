<?php

defined('ABSPATH') || exit;

/**
 * Links Zeno transactions in the MemberPress admin to their checkout in the Zeno Bank dashboard.
 */
class ZNCCMP_Dashboard_Links
{
    public function register(): void
    {
        add_filter('mepr_admin_txn_row_action_links', array($this, 'add_row_action_link'), 10, 3);
        add_action('mepr_edit_transaction_table_after', array($this, 'render_edit_row'));
    }

    public function add_row_action_link($links, $rec, $txn)
    {
        $dashboard_url = $this->get_dashboard_url($txn);
        if ('' === $dashboard_url) {
            return $links;
        }

        $links['znccmp_view_in_zeno'] = array(
            'href'     => $dashboard_url,
            'title'    => __('View the checkout in the Zeno Bank dashboard', 'zeno-crypto-checkout-for-memberpress'),
            'text'     => __('View in Zeno Bank', 'zeno-crypto-checkout-for-memberpress'),
            'target'   => '_blank',
            'class'    => '',
            'data'     => array(),
            'id'       => 'znccmp-view-in-zeno-' . $txn->id,
            'priority' => 50,
        );

        return $links;
    }

    public function render_edit_row($txn): void
    {
        $dashboard_url = $this->get_dashboard_url($txn);
        if ('' === $dashboard_url) {
            return;
        }

        echo '<tr valign="top"><th scope="row">' . esc_html__('Zeno Bank checkout:', 'zeno-crypto-checkout-for-memberpress') . '</th>';
        echo '<td><a href="' . esc_url($dashboard_url) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('View in Zeno Bank', 'zeno-crypto-checkout-for-memberpress') . '</a></td></tr>';
    }

    // Empty when the transaction was not paid with Zeno or has no checkout yet.
    private function get_dashboard_url($txn): string
    {
        $gateway = $txn instanceof MeprTransaction ? $txn->payment_method() : null;
        if (! $gateway instanceof MeprZenoGateway) {
            return '';
        }

        $checkout_id = $gateway->get_dashboard_checkout_id($txn);

        return '' === $checkout_id ? '' : $gateway->get_dashboard_url($checkout_id);
    }
}
