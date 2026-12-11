<?php

defined('ABSPATH') || exit;

class MeprZenoGateway extends MeprBaseRealGateway
{
    const CHECKOUT_IDS_META_KEY = '_znccmp_checkout_ids';
    const CHECKOUT_URL_META_KEY = '_znccmp_payment_url';

    public $name;
    public $key;
    public $icon;
    public $desc;
    public $has_spc_form;
    public $capabilities;
    public $settings;
    public $id;
    public $label;
    public $use_label;
    public $use_icon;
    public $use_desc;

    public function __construct()
    {
        $this->name = __('Zeno Crypto Checkout', 'zeno-crypto-checkout-for-memberpress');
        $this->key  = 'zeno';
        $this->desc = __('Pay with USDT, USDC, or Binance Pay.', 'zeno-crypto-checkout-for-memberpress');
        $this->has_spc_form = true;
        $this->capabilities = array('process-payments');
        $this->set_defaults();
    }

    public function spc_payment_fields(): string
    {
        return $this->settings->desc;
    }

    public function load($settings): void
    {
        $this->settings = (object) $settings;
        $this->set_defaults();
    }

    protected function set_defaults(): void
    {
        if (! isset($this->settings)) {
            $this->settings = array();
        }

        $this->settings = (object) array_merge(
            array(
                'id'        => $this->generate_id(),
                'gateway'   => __CLASS__,
                'label'     => __('Crypto', 'zeno-crypto-checkout-for-memberpress'),
                'desc'      => __('Pay with USDT, USDC, or Binance Pay.', 'zeno-crypto-checkout-for-memberpress'),
                'use_label' => true,
                'use_icon'       => true,
                'use_desc'       => true,
                'icon'           => ZNCCMP_PLUGIN_URL . 'assets/checkout-logo.png',
                'api_key'        => '',
                'logo_mode'      => 'default',
                'custom_logo_url' => '',
            ),
            (array) $this->settings
        );

        $this->id        = $this->settings->id;
        $this->label     = $this->settings->label;
        $this->use_label = $this->settings->use_label;
        $this->use_icon  = $this->settings->use_icon;
        $this->use_desc  = $this->settings->use_desc;
        $this->icon      = $this->get_checkout_icon_url();
    }

    private function get_checkout_icon_url(): string
    {
        $logo_mode    = $this->settings->logo_mode ?? 'default';
        $custom_logo  = $this->settings->custom_logo_url ?? '';
        $base         = ZNCCMP_PLUGIN_URL . 'assets/';

        switch ($logo_mode) {
            case 'none':
                return '';
            case 'custom':
                $url = esc_url_raw((string) $custom_logo);
                return $url ?: $base . 'checkout-logo.png';
            case 'default2':
                return $base . 'checkout-logo-2.png';
            case 'default3':
                return $base . 'checkout-logo-3.png';
            case 'default4':
                return $base . 'checkout-logo-4.png';
            case 'default':
            default:
                return $base . 'checkout-logo.png';
        }
    }

    // ─── Admin Settings ───

    public function display_options_form(): void
    {
        $mepr_options    = MeprOptions::fetch();
        $api_key         = $this->settings->api_key ?? '';
        $logo_mode       = $this->settings->logo_mode ?? 'default';
        $custom_logo_url = $this->settings->custom_logo_url ?? '';
        $int_str         = $mepr_options->integrations_str;
        $id              = esc_attr($this->id);

        $logo_options = array(
            'default'  => array('label' => __('Default', 'zeno-crypto-checkout-for-memberpress'),     'url' => ZNCCMP_PLUGIN_URL . 'assets/checkout-logo.png'),
            'default2' => array('label' => __('Crypto', 'zeno-crypto-checkout-for-memberpress'),      'url' => ZNCCMP_PLUGIN_URL . 'assets/checkout-logo-2.png'),
            'default3' => array('label' => __('Stablecoins', 'zeno-crypto-checkout-for-memberpress'), 'url' => ZNCCMP_PLUGIN_URL . 'assets/checkout-logo-3.png'),
            'default4' => array('label' => __('Binance Pay', 'zeno-crypto-checkout-for-memberpress'), 'url' => ZNCCMP_PLUGIN_URL . 'assets/checkout-logo-4.png'),
            'none'     => array('label' => __('No logo', 'zeno-crypto-checkout-for-memberpress'),     'url' => ''),
            'custom'   => array('label' => __('Custom', 'zeno-crypto-checkout-for-memberpress'),      'url' => ''),
        );
        ?>
        <table>
            <tr>
                <td><?php esc_html_e('API Key:', 'zeno-crypto-checkout-for-memberpress'); ?></td>
                <td>
                    <input type="password"
                        name="<?php echo esc_attr($int_str); ?>[<?php echo esc_attr($id); ?>][api_key]"
                        value="<?php echo esc_attr($api_key); ?>"
                        class="mepr-auto-trim"
                        style="width: 100%; max-width: 400px;" />
                    <p class="description">
                        <?php
                        printf(
                            wp_kses_post(
                                /* translators: %s: dashboard URL */
                                __('Get your API key at %s', 'zeno-crypto-checkout-for-memberpress')
                            ),
                            '<a href="' . esc_url('https://dashboard.zenobank.io/') . '" target="_blank" rel="noopener noreferrer">dashboard.zenobank.io</a>'
                        );
                        ?>
                    </p>
                </td>
            </tr>
            <tr>
                <td><?php esc_html_e('Description:', 'zeno-crypto-checkout-for-memberpress'); ?></td>
                <td>
                    <input type="text"
                        name="<?php echo esc_attr($int_str); ?>[<?php echo esc_attr($id); ?>][desc]"
                        value="<?php echo esc_attr($this->settings->desc); ?>"
                        style="width: 100%; max-width: 400px;" />
                    <p class="description">
                        <?php esc_html_e('Text shown to customers at checkout under the payment method name.', 'zeno-crypto-checkout-for-memberpress'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="padding-top: 12px;">
                    <div class="znccmp-advanced-toggle" id="znccmp-advanced-toggle-<?php echo esc_attr($id); ?>">
                        <span class="znccmp-advanced-arrow">&#9654;</span>
                        <?php esc_html_e('Advanced Settings', 'zeno-crypto-checkout-for-memberpress'); ?>
                    </div>
                    <div class="znccmp-advanced-body" id="znccmp-advanced-body-<?php echo esc_attr($id); ?>" style="display: none;">
                        <table style="margin-top: 8px;">
                            <tr>
                                <td><?php esc_html_e('Checkout Logo:', 'zeno-crypto-checkout-for-memberpress'); ?></td>
                                <td>
                                    <input type="hidden"
                                        id="znccmp-logo-mode-<?php echo esc_attr($id); ?>"
                                        name="<?php echo esc_attr($int_str); ?>[<?php echo esc_attr($id); ?>][logo_mode]"
                                        value="<?php echo esc_attr($logo_mode); ?>" />

                                    <div class="znccmp-logo-picker" data-target="znccmp-logo-mode-<?php echo esc_attr($id); ?>">
                                        <?php foreach ($logo_options as $key => $opt) : ?>
                                            <div class="znccmp-logo-card<?php echo $logo_mode === $key ? ' selected' : ''; ?>" data-value="<?php echo esc_attr($key); ?>">
                                                <?php if ('none' === $key) : ?>
                                                    <span class="znccmp-no-logo-icon">&#8709;</span>
                                                <?php elseif ('custom' === $key) : ?>
                                                    <span class="znccmp-custom-icon">&#9998;</span>
                                                <?php else : ?>
                                                    <img src="<?php echo esc_url($opt['url']); ?>" alt="<?php echo esc_attr($opt['label']); ?>" />
                                                <?php endif; ?>
                                                <span class="znccmp-card-label"><?php echo esc_html($opt['label']); ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <div id="znccmp-custom-logo-wrap-<?php echo esc_attr($id); ?>" style="<?php echo 'custom' !== $logo_mode ? 'display:none;' : ''; ?>margin-top:8px;">
                                        <input type="text"
                                            id="znccmp-custom-logo-<?php echo esc_attr($id); ?>"
                                            name="<?php echo esc_attr($int_str); ?>[<?php echo esc_attr($id); ?>][custom_logo_url]"
                                            value="<?php echo esc_attr($custom_logo_url); ?>"
                                            placeholder="https://example.com/logo.png"
                                            style="width: 100%; max-width: 400px;" />
                                        <p class="description">
                                            <?php esc_html_e('Enter the URL of the image to use as the checkout logo.', 'zeno-crypto-checkout-for-memberpress'); ?>
                                        </p>
                                        <div id="znccmp-custom-preview-<?php echo esc_attr($id); ?>" style="margin-top:6px;">
                                            <?php if ($custom_logo_url) : ?>
                                                <img src="<?php echo esc_url($custom_logo_url); ?>" style="max-height:40px;" />
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>
        <?php
    }

    public function validate_options_form($errors): array
    {
        return $errors;
    }

    // ─── Payment Flow ───

    public function process_signup_form($txn): void
    {
        return;
    }

    public function validate_payment_form($errors): void
    {
        return;
    }

    public function process_payment_form($txn): void
    {
        if ($txn->amount <= 0.00) {
            MeprTransaction::create_free_transaction($txn);
            return;
        }

        $checkout_url = $this->create_checkout($txn);

        if (is_wp_error($checkout_url)) {
            MeprUtils::wp_redirect($txn->checkout_url());
            return;
        }

        $this->allow_redirect_to_checkout();
        MeprUtils::wp_redirect($checkout_url);
    }

    /**
     * Creates the Zeno checkout for the transaction and remembers it, so the webhook only trusts checkouts made here.
     *
     * @return string|WP_Error The checkout URL, or the error to show the customer.
     */
    public function create_checkout($txn)
    {
        if ($this->is_paused()) {
            return new WP_Error('znccmp_paused', __('This payment method is not available yet.', 'zeno-crypto-checkout-for-memberpress'));
        }

        $api_key = trim($this->settings->api_key ?? '');
        if (empty($api_key)) {
            return new WP_Error('znccmp_not_configured', __('Payment gateway is not configured.', 'zeno-crypto-checkout-for-memberpress'));
        }

        $response = wp_remote_post(
            trailingslashit(ZNCCMP_API_ENDPOINT) . 'v1/checkouts',
            array(
                'headers' => array(
                    'x-api-key'    => $api_key,
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ),
                'user-agent' => $this->get_user_agent(),
                'body'       => wp_json_encode($this->build_checkout_payload($txn)),
                'timeout'    => 25,
            )
        );

        if (is_wp_error($response)) {
            return new WP_Error('znccmp_api_unreachable', __('Error connecting with the payment gateway.', 'zeno-crypto-checkout-for-memberpress'));
        }

        $status_code = (int) wp_remote_retrieve_response_code($response);
        $body        = json_decode(wp_remote_retrieve_body($response), true);

        if ($status_code < 200 || $status_code >= 300) {
            $api_message = $body['message'] ?? $body['error'] ?? '';
            return new WP_Error('znccmp_api_error', $api_message
                ? sprintf(
                    /* translators: 1: HTTP status code, 2: error message from API */
                    __('Payment gateway error (%1$d): %2$s', 'zeno-crypto-checkout-for-memberpress'),
                    $status_code,
                    $api_message
                )
                : sprintf(
                    /* translators: %d: HTTP status code */
                    __('Payment gateway error (%d). Please try again or contact support.', 'zeno-crypto-checkout-for-memberpress'),
                    $status_code
                ));
        }

        $checkout_id  = sanitize_text_field((string) ($body['id'] ?? ''));
        $checkout_url = esc_url_raw((string) ($body['checkoutUrl'] ?? ''));

        if (empty($checkout_url)) {
            return new WP_Error('znccmp_no_checkout_url', __('The payment URL could not be generated.', 'zeno-crypto-checkout-for-memberpress'));
        }

        $txn->update_meta(self::CHECKOUT_IDS_META_KEY, array_merge($this->get_txn_checkout_ids($txn), array($checkout_id)));
        $txn->update_meta(self::CHECKOUT_URL_META_KEY, $checkout_url);

        return $checkout_url;
    }

    private function build_checkout_payload($txn): array
    {
        $mepr_options = MeprOptions::fetch();
        $product      = $txn->product();

        $query_params = array(
            'membership'    => sanitize_title($product->post_title),
            'trans_num'     => $txn->trans_num,
            'membership_id' => $product->ID,
        );

        if ($txn->subscription_id) {
            $query_params['subscr_id'] = $txn->subscription_id;
        }

        return array(
            'priceAmount'        => (string) (float) $txn->total,
            'priceCurrency'      => $mepr_options->currency_code,
            'orderId'            => (string) $txn->id,
            'successRedirectUrl' => $mepr_options->thankyou_page_url(build_query($query_params)),
            'verificationToken'  => $this->generate_verification_token($txn->id),
            'webhookUrl'         => rest_url('znccmp/v1/webhook'),
        );
    }

    /**
     * Checkouts created for the transaction, oldest first. Empty for transactions created before 1.0.5.
     */
    public function get_txn_checkout_ids($txn): array
    {
        return array_values(array_filter((array) $txn->get_meta(self::CHECKOUT_IDS_META_KEY, true)));
    }

    // The paid checkout, or the latest one while the transaction waits for payment.
    public function get_dashboard_checkout_id($txn): string
    {
        $checkout_ids = $this->get_txn_checkout_ids($txn);

        return in_array($txn->trans_num, $checkout_ids, true) ? $txn->trans_num : (string) end($checkout_ids);
    }

    public function get_dashboard_url(string $checkout_id): string
    {
        return ZNCCMP_DASHBOARD_URL . '?checkoutId=' . rawurlencode($checkout_id);
    }

    /**
     * Reads the checkout from Zeno, so the webhook never trusts the status or amount sent in its body.
     *
     * @return array|null|WP_Error The checkout, null when Zeno doesn't know it, or WP_Error when the API is unavailable.
     */
    public function fetch_checkout(string $checkout_id)
    {
        if (! preg_match('/^[A-Za-z0-9_-]{1,64}$/', $checkout_id)) {
            return null;
        }

        $response = wp_remote_get(
            trailingslashit(ZNCCMP_API_ENDPOINT) . 'v1/public/checkouts/' . $checkout_id,
            array(
                'headers'    => array('Accept' => 'application/json'),
                'user-agent' => $this->get_user_agent(),
                'timeout'    => 15,
            )
        );

        if (is_wp_error($response)) {
            return $response;
        }

        $status_code = (int) wp_remote_retrieve_response_code($response);
        if (404 === $status_code) {
            return null;
        }

        $checkout = json_decode(wp_remote_retrieve_body($response), true);
        if (200 !== $status_code || ! is_array($checkout)) {
            return new WP_Error('znccmp_checkout_unavailable', 'Zeno API answered HTTP ' . $status_code);
        }

        return $checkout;
    }

    public function allow_redirect_to_checkout(): void
    {
        add_filter('allowed_redirect_hosts', function ($hosts) {
            $hosts[] = 'pay.zenobank.io';
            return $hosts;
        });
    }

    public function display_payment_form($amount, $user, $productId, $transactionId): void
    {
        ?>
        <div class="mp_wrapper mp_payment_form_wrapper">
            <p><?php esc_html_e('You will be redirected to complete your payment securely.', 'zeno-crypto-checkout-for-memberpress'); ?></p>
        </div>
        <?php
    }

    // ─── Subscription Renewal ───

    public function display_update_account_form($subscription_id, $errors = array(), $message = ""): void
    {
        $sub = new MeprSubscription($subscription_id);
        $usr = $sub->user();
        $prd = $sub->product();

        // Check for existing pending transaction.
        $mepr_db   = new MeprDb();
        $existsTxn = $mepr_db->get_one_record($mepr_db->transactions, array(
            'user_id'    => $usr->ID,
            'product_id' => $prd->ID,
            'status'          => MeprTransaction::$pending_str,
            'subscription_id' => $sub->id,
        ));

        if ($existsTxn) {
            $pending_txn = new MeprTransaction($existsTxn->id);

            // Renewals created before 1.0.5 may carry a wrong lifetime expiry.
            $pending_txn->expires_at = $this->get_renewal_expires_at($sub, $pending_txn->created_at);
            $pending_txn->store();

            $this->render_renew_button($pending_txn);
            return;
        }

        // Create new pending transaction for renewal.
        $txn = new MeprTransaction();
        $txn->user_id         = $usr->ID;
        $txn->product_id      = absint($prd->ID);
        $txn->amount           = MeprUtils::format_currency_us_float($sub->price);
        $txn->tax_amount       = MeprUtils::format_currency_us_float($sub->tax_amount);
        $txn->total            = $txn->amount + $txn->tax_amount;
        $txn->tax_rate         = MeprUtils::format_currency_us_float($sub->tax_rate);
        $txn->status           = MeprTransaction::$pending_str;
        $txn->gateway          = $sub->gateway;
        $txn->subscription_id  = $sub->id;

        if ($sub->expires_at > gmdate('Y-m-d H:i:s', time())) {
            $txn->created_at = $sub->expires_at;
        } else {
            $txn->created_at = MeprUtils::ts_to_mysql_date(time());
        }

        $txn->expires_at = $this->get_renewal_expires_at($sub, $txn->created_at);

        $txn->store();

        $this->render_renew_button($txn);
    }

    // Mirrors MemberPress core: the "access after last payment" action only applies once the payment limit is reached.
    private function get_renewal_expires_at($sub, string $created_at): string
    {
        $created_at_ts = strtotime($created_at);

        if (! $this->is_last_limited_payment($sub)) {
            return MeprUtils::ts_to_mysql_date($sub->get_expires_at($created_at_ts));
        }

        if ('lifetime' === $sub->limit_cycles_action) {
            return MeprUtils::db_lifetime();
        }

        $expires_at = $sub->get_expires_at($created_at_ts);

        if ('expires_after' === $sub->limit_cycles_action) {
            $expires_at += $this->get_access_after_last_payment($sub, $created_at_ts);
        }

        return MeprUtils::ts_to_mysql_date($expires_at);
    }

    // The renewal being created is payment number txn_count + 1.
    private function is_last_limited_payment($sub): bool
    {
        return (bool) $sub->limit_cycles && ((int) $sub->txn_count + 1) >= (int) $sub->limit_cycles_num;
    }

    private function get_access_after_last_payment($sub, int $created_at_ts): int
    {
        $amount = (int) $sub->limit_cycles_expires_after;

        switch ($sub->limit_cycles_expires_type) {
            case 'days':
                return MeprUtils::days($amount);
            case 'weeks':
                return MeprUtils::weeks($amount);
            case 'months':
                return MeprUtils::months($amount, $created_at_ts);
            case 'years':
                return MeprUtils::years($amount, $created_at_ts);
            default:
                return 0;
        }
    }

    private function render_renew_button($txn): void
    {
        $mepr_options       = MeprOptions::fetch();
        $product            = $txn->product();
        $amount             = MeprUtils::format_currency_us_float($txn->total);

        $query_params = array(
            'membership'    => sanitize_title($product->post_title),
            'trans_num'     => $txn->trans_num,
            'membership_id' => $product->ID,
        );

        if ($txn->subscription_id) {
            $query_params['subscr_id'] = $txn->subscription_id;
        }

        $renew_url = add_query_arg(array(
            'action'  => 'znccmp_renew',
            'txn_id'  => $txn->id,
            '_wpnonce' => wp_create_nonce('znccmp_renew_' . $txn->id),
        ), admin_url('admin-ajax.php'));

        ?>
        <div class="mp_wrapper mp_payment_form_wrapper">
            <p>
                <?php
                printf(
                    /* translators: %s: formatted amount */
                    esc_html__('Renew your membership for %s', 'zeno-crypto-checkout-for-memberpress'),
                    esc_html(MeprAppHelper::format_currency($amount, true, $mepr_options->currency_code))
                );
                ?>
            </p>
            <a href="<?php echo esc_url($renew_url); ?>" class="mepr-submit" style="display: inline-block; text-decoration: none; text-align: center;">
                <?php esc_html_e('Pay Now', 'zeno-crypto-checkout-for-memberpress'); ?>
            </a>
        </div>
        <?php
    }

    // ─── Helpers ───

    // Up to 1.0.4 "Test mode" kept the gateway for administrators. Test mode no longer exists, so a gateway that
    // had it on stays paused, instead of suddenly taking payments from everyone, until its settings are saved again
    // (the settings form no longer sends the field).
    public function is_paused(): bool
    {
        return (bool) ($this->settings->test_mode ?? false);
    }

    public function force_ssl(): bool
    {
        return false;
    }

    /**
     * e.g. zeno-memberpress/1.0.0 (WordPress/7.1; MemberPress/1.0.0; PHP/8.3.0; +https://shop.example)
     */
    public function get_user_agent(): string
    {
        return sprintf(
            'zeno-memberpress/%s (WordPress/%s; MemberPress/%s; PHP/%s; +%s)',
            ZNCCMP_VERSION,
            get_bloginfo('version'),
            defined('MEPR_VERSION') ? MEPR_VERSION : 'unknown',
            PHP_VERSION,
            home_url()
        );
    }

    public function generate_verification_token($txn_id): string
    {
        $secret = get_option('znccmp_secret', '');
        // Network activation only runs the activation hook on the main site
        if (empty($secret)) {
            $secret = wp_generate_password(32, false, false);
            update_option('znccmp_secret', $secret);
        }
        return hash_hmac('sha256', (string) $txn_id, $secret);
    }

    public function enqueue_payment_form_scripts(): void
    {
        return;
    }

    // ─── Required Stubs ───

    public function process_payment($txn): void
    {
        return;
    }

    public function record_payment(): void
    {
        return;
    }

    public function process_refund($txn): void
    {
        return;
    }

    public function record_refund(): void
    {
        return;
    }

    public function record_subscription_payment(): void
    {
        return;
    }

    public function record_payment_failure(): void
    {
        return;
    }

    public function process_trial_payment($txn): void
    {
        return;
    }

    public function record_trial_payment($txn): void
    {
        return;
    }

    public function process_create_subscription($txn): void
    {
        return;
    }

    public function record_create_subscription(): void
    {
        return;
    }

    public function process_update_subscription($subscription_id): void
    {
        return;
    }

    public function record_update_subscription(): void
    {
        return;
    }

    public function process_suspend_subscription($subscription_id): void
    {
        return;
    }

    public function record_suspend_subscription(): void
    {
        return;
    }

    public function process_resume_subscription($subscription_id): void
    {
        return;
    }

    public function record_resume_subscription(): void
    {
        return;
    }

    public function process_cancel_subscription($subscription_id): void
    {
        return;
    }

    public function record_cancel_subscription(): void
    {
        return;
    }

    public function display_payment_page($txn): void
    {
        return;
    }

    public function validate_update_account_form($errors = array()): void
    {
        return;
    }

    public function process_update_account_form($subscription_id): void
    {
        return;
    }
}
