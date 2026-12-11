<?php

defined('ABSPATH') || exit;

class ZNCCMP_Webhook
{
    public function register()
    {
        add_action('rest_api_init', function () {
            register_rest_route('znccmp/v1', '/webhook', array(
                'methods'             => 'POST',
                'callback'            => array($this, 'handle'),
                'permission_callback' => '__return_true',
            ));
        });

        // AJAX handler for renewal "Pay Now" button.
        add_action('wp_ajax_znccmp_renew', array($this, 'handle_renew'));
    }

    public function handle(WP_REST_Request $request)
    {
        $order_id       = intval($this->get_webhook_field($request, 'orderId'));
        $checkout_id    = $this->get_webhook_field($request, 'id');
        $received_token = $this->get_webhook_field($request, 'verificationToken');

        if (! $order_id || ! $checkout_id || ! $received_token) {
            return new WP_REST_Response(array('ok' => false), 400);
        }

        $secret = get_option('znccmp_secret', '');
        if (empty($secret)) {
            return new WP_REST_Response(array('ok' => false), 500);
        }

        $expected_token = hash_hmac('sha256', (string) $order_id, $secret);
        if (! hash_equals($expected_token, $received_token)) {
            return new WP_REST_Response(array('ok' => false), 403);
        }

        $txn = new MeprTransaction($order_id);
        if (! $txn->id) {
            return new WP_REST_Response(array('ok' => false), 404);
        }

        // Answer 200 to events Zeno must not retry.
        $gateway = $txn->payment_method();
        if (! $gateway instanceof MeprZenoGateway) {
            return $this->ignored('transaction not paid with Zeno');
        }

        if (! $this->lock_txn($txn)) {
            return new WP_REST_Response(array('ok' => false, 'reason' => 'transaction busy'), 409);
        }

        try {
            return $this->process_event(new MeprTransaction($txn->id), $checkout_id, $gateway);
        } finally {
            $this->unlock_txn($txn);
        }
    }

    // Read inside the lock, so a concurrent delivery of the same event sees the transaction already completed.
    private function process_event(MeprTransaction $txn, string $checkout_id, MeprZenoGateway $gateway): WP_REST_Response
    {
        $checkout_ids = $gateway->get_txn_checkout_ids($txn);
        if ($checkout_ids && ! in_array($checkout_id, $checkout_ids, true)) {
            return $this->ignored('checkout not created for this transaction');
        }

        $checkout = $gateway->fetch_checkout($checkout_id);

        if (is_wp_error($checkout)) {
            return new WP_REST_Response(array('ok' => false, 'reason' => 'Zeno API unavailable'), 503);
        }

        if (! $checkout || (string) ($checkout['orderId'] ?? '') !== (string) $txn->id) {
            return $this->ignored('checkout not found for this transaction');
        }

        // Expired means the customer didn't pay in time — not a failure. The transaction stays pending
        // so MemberPress doesn't send misleading "failed payment" notices.
        if (($checkout['status'] ?? '') !== 'COMPLETED' || $txn->status === MeprTransaction::$complete_str) {
            return new WP_REST_Response(array('ok' => true));
        }

        // A late retry of an old event must never undo a refund.
        if (! in_array($txn->status, array(MeprTransaction::$pending_str, MeprTransaction::$failed_str), true)) {
            return $this->ignored('transaction is not awaiting payment');
        }

        if (! $this->checkout_covers_txn($checkout, $txn)) {
            return $this->ignored('checkout does not cover the transaction total');
        }

        $this->complete_txn($txn, $checkout_id);

        return new WP_REST_Response(array('ok' => true));
    }

    // Atomic MySQL lock (as Paid Memberships Pro does). Hosts without GET_LOCK return null and run unlocked.
    private function lock_txn(MeprTransaction $txn): bool
    {
        global $wpdb;

        return '0' !== $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $this->lock_name($txn)));
    }

    private function unlock_txn(MeprTransaction $txn): void
    {
        global $wpdb;

        $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $this->lock_name($txn)));
    }

    // Lock names are shared by the whole MySQL server, so they include the site's database and prefix.
    private function lock_name(MeprTransaction $txn): string
    {
        global $wpdb;

        return 'znccmp_txn_' . substr(md5($wpdb->dbname . $wpdb->prefix), 0, 12) . '_' . (int) $txn->id;
    }

    // A field of the checkout sent in the webhook body. Anything that is not a plain value counts as missing.
    private function get_webhook_field(WP_REST_Request $request, string $field): string
    {
        $data  = $request->get_json_params()['data'] ?? array();
        $value = is_array($data) ? ($data[$field] ?? '') : '';

        return is_scalar($value) ? sanitize_text_field((string) $value) : '';
    }

    private function ignored(string $reason): WP_REST_Response
    {
        return new WP_REST_Response(array('ok' => false, 'reason' => $reason), 200);
    }

    // The checkout must cover the transaction total, in the site's currency.
    private function checkout_covers_txn(array $checkout, MeprTransaction $txn): bool
    {
        $same_currency  = strtoupper((string) ($checkout['priceCurrency'] ?? '')) === strtoupper(MeprOptions::fetch()->currency_code);
        $checkout_price = round((float) ($checkout['priceAmount'] ?? 0), 2);

        return $same_currency && $checkout_price >= round((float) $txn->total, 2);
    }

    // The paid checkout becomes the transaction number, as other MemberPress gateways do with their payment ID.
    private function complete_txn(MeprTransaction $txn, string $checkout_id): void
    {
        $txn->status    = MeprTransaction::$complete_str;
        $txn->trans_num = $checkout_id;
        $txn->store();

        $sub = $txn->subscription();
        if ($sub) {
            $sub->status     = MeprSubscription::$active_str;
            $sub->expires_at = $txn->expires_at;
            $sub->store();
        }

        MeprUtils::send_signup_notices($txn);
        MeprUtils::send_transaction_receipt_notices($txn);

        MeprEvent::record('transaction-completed', $txn);
        if ($sub && $sub->txn_count > 1) {
            MeprEvent::record('recurring-transaction-completed', $txn);
        } elseif (! $sub) {
            MeprEvent::record('non-recurring-transaction-completed', $txn);
        }
    }

    /**
     * Handle renewal "Pay Now" AJAX request.
     * Creates a checkout via ZenoBank API and redirects the user.
     */
    public function handle_renew()
    {
        $txn_id = intval($_GET['txn_id'] ?? 0);

        if (! $txn_id || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'] ?? '')), 'znccmp_renew_' . $txn_id)) {
            wp_die(esc_html__('Security check failed.', 'zeno-crypto-checkout-for-memberpress'), 403);
        }

        $txn = new MeprTransaction($txn_id);
        if (! $txn->id) {
            wp_die(esc_html__('Transaction not found.', 'zeno-crypto-checkout-for-memberpress'), 404);
        }

        if ($txn->status === MeprTransaction::$complete_str) {
            wp_die(esc_html__('This transaction has already been paid.', 'zeno-crypto-checkout-for-memberpress'), 400);
        }

        // Verify the transaction belongs to the current user.
        $current_user_id = get_current_user_id();
        if ((int) $txn->user_id !== $current_user_id) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'zeno-crypto-checkout-for-memberpress'), 403);
        }

        $gateway = $txn->payment_method();
        if (! $gateway instanceof MeprZenoGateway) {
            wp_die(esc_html__('Payment gateway is not configured.', 'zeno-crypto-checkout-for-memberpress'), 500);
        }

        $checkout_url = $gateway->create_checkout($txn);

        if (is_wp_error($checkout_url)) {
            wp_die(esc_html($checkout_url->get_error_message()));
        }

        $gateway->allow_redirect_to_checkout();
        wp_safe_redirect(esc_url_raw($checkout_url));
        exit;
    }
}
