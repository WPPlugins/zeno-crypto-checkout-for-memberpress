<?php

defined('ABSPATH') || exit;

class ZNCCMP_Webhook
{
    public function register()
    {
        add_action('rest_api_init', function () {
            register_rest_route('znccmp/v1', '/webhook', [
                'methods'             => 'POST',
                'callback'            => [$this, 'handle'],
                'permission_callback' => '__return_true',
            ]);
        });

        // AJAX handler for renewal "Pay Now" button.
        add_action('wp_ajax_znccmp_renew', [$this, 'handle_renew']);
    }

    public function handle(WP_REST_Request $request)
    {
        $body           = $request->get_json_params() ?: [];
        $order_id       = intval($body['data']['orderId'] ?? 0);
        $checkout_id    = sanitize_text_field($body['data']['checkoutId'] ?? '');
        $received_token = sanitize_text_field($body['data']['verificationToken'] ?? '');
        $status         = sanitize_text_field($body['data']['status'] ?? '');

        if (! $order_id || ! $received_token) {
            return new WP_REST_Response(['ok' => false], 400);
        }

        $secret = get_option('znccmp_secret', '');
        if (empty($secret)) {
            return new WP_REST_Response(['ok' => false], 500);
        }

        $expected_token = hash_hmac('sha256', (string) $order_id, $secret);
        if (! hash_equals($expected_token, $received_token)) {
            return new WP_REST_Response(['ok' => false], 403);
        }

        $txn = new MeprTransaction($order_id);
        if (! $txn->id) {
            return new WP_REST_Response(['ok' => false], 404);
        }

        if ($status === 'COMPLETED') {
            // Idempotency: skip if already complete.
            if ($txn->status === MeprTransaction::$complete_str) {
                return new WP_REST_Response(['ok' => true]);
            }

            $txn->status = MeprTransaction::$complete_str;
            $txn->store();

            // Activate subscription if exists.
            if ($sub = $txn->subscription()) {
                $sub->status     = MeprSubscription::$active_str;
                $sub->expires_at = $txn->expires_at;
                $sub->store();
            }

            // Send MemberPress notifications.
            MeprUtils::send_signup_notices($txn);
            MeprUtils::send_transaction_receipt_notices($txn);

            // Fire MemberPress events.
            MeprEvent::record('transaction-completed', $txn);
            if (($sub = $txn->subscription()) && $sub->txn_count > 1) {
                MeprEvent::record('recurring-transaction-completed', $txn);
            } elseif (! $sub) {
                MeprEvent::record('non-recurring-transaction-completed', $txn);
            }
        } elseif ($status === 'EXPIRED') {
            if ($txn->status === MeprTransaction::$complete_str) {
                // Do not downgrade already completed transactions.
                return new WP_REST_Response(['ok' => true]);
            }

            // Expired means the customer didn't pay in time — not a failure.
            // Leave the transaction as pending so MemberPress doesn't send
            // misleading "failed payment" notices.
        }

        return new WP_REST_Response(['ok' => true]);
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

        // Load the gateway to get settings.
        $mepr_options = MeprOptions::fetch();
        $gateway      = new MeprZenoGateway();

        // Find the correct gateway settings from MemberPress options.
        foreach ($mepr_options->integrations as $integration) {
            if (isset($integration['gateway']) && $integration['gateway'] === 'MeprZenoGateway') {
                $gateway->load($integration);
                break;
            }
        }

        $api_key = trim($gateway->settings->api_key ?? '');
        if (empty($api_key)) {
            wp_die(esc_html__('Payment gateway is not configured.', 'zeno-crypto-checkout-for-memberpress'), 500);
        }

        $product            = $txn->product();
        $verification_token = $gateway->generate_verification_token($txn->id);

        $query_params = [
            'membership'    => sanitize_title($product->post_title),
            'trans_num'     => $txn->trans_num,
            'membership_id' => $product->ID,
        ];

        if ($txn->subscription_id) {
            $query_params['subscr_id'] = $txn->subscription_id;
        }

        $success_url = $mepr_options->thankyou_page_url(build_query($query_params));
        $webhook_url = rest_url('znccmp/v1/webhook');

        $payload = [
            'priceAmount'        => (string) (float) $txn->total,
            'priceCurrency'      => $mepr_options->currency_code,
            'orderId'            => (string) $txn->id,
            'successRedirectUrl' => $success_url,
            'verificationToken'  => $verification_token,
            'webhookUrl'         => $webhook_url,
        ];

        $response = wp_remote_post(
            trailingslashit(ZNCCMP_API_ENDPOINT) . 'api/v1/checkouts',
            [
                'headers' => [
                    'x-api-key'                  => $api_key,
                    'Content-Type'               => 'application/json',
                    'Accept'                     => 'application/json',
                    'X-Client-Type'              => 'plugin',
                    'X-Client-Name'              => 'zeno-memberpress',
                    'X-Client-Version'           => ZNCCMP_VERSION,
                    'X-Client-Platform'          => 'memberpress',
                    'X-Client-Platform-Version'  => defined('MEPR_VERSION') ? MEPR_VERSION : 'unknown',
                ],
                'body'    => wp_json_encode($payload),
                'timeout' => 25,
            ]
        );

        if (is_wp_error($response)) {
            wp_die(esc_html__('Error connecting with the payment gateway.', 'zeno-crypto-checkout-for-memberpress'));
        }

        $status_code = (int) wp_remote_retrieve_response_code($response);
        $body        = json_decode(wp_remote_retrieve_body($response), true);

        if ($status_code < 200 || $status_code >= 300) {
            $api_message = $body['message'] ?? $body['error'] ?? '';
            $display     = $api_message
                ? sprintf(
                    /* translators: 1: HTTP status code, 2: error message from API */
                    esc_html__('Payment gateway error (%1$d): %2$s', 'zeno-crypto-checkout-for-memberpress'),
                    $status_code,
                    esc_html($api_message)
                )
                : sprintf(
                    /* translators: %d: HTTP status code */
                    esc_html__('Payment gateway error (%d). Please try again or contact support.', 'zeno-crypto-checkout-for-memberpress'),
                    $status_code
                );
            wp_die($display);
        }

        $checkout_url = isset($body['checkoutUrl']) ? (string) $body['checkoutUrl'] : '';

        if (empty($checkout_url)) {
            wp_die(esc_html__('The payment URL could not be generated.', 'zeno-crypto-checkout-for-memberpress'));
        }

        update_post_meta($txn->id, '_znccmp_payment_url', esc_url_raw($checkout_url));

        add_filter('allowed_redirect_hosts', function ($hosts) {
            $hosts[] = 'pay.zenobank.io';
            return $hosts;
        });

        wp_safe_redirect(esc_url_raw($checkout_url));
        exit;
    }
}
