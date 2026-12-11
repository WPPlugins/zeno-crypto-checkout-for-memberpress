=== Crypto Payment Gateway for MemberPress – Zeno Bank ===
Contributors: zenobank, hugopino, kprajapati22
Tags: crypto, memberpress, cryptocurrency, usdt, binance pay
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.6
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept USDT, USDC, Bitcoin, Binance Pay and Bybit Pay on MemberPress. Crypto payment gateway with a 0.1% fee, no KYC and a 2-minute setup.

== Description ==

Start accepting crypto payments for your MemberPress memberships in **2 minutes**.

**0.1% flat fee** and **no KYC**.

Zeno Bank is a crypto payment gateway for MemberPress. Your members pay with USDT, USDC, Bitcoin and other cryptocurrencies, or with Binance Pay and Bybit Pay, and the membership is activated automatically.

[Checkout demo](https://pay.zenobank.io/demo) | [Documentation](https://docs.zenobank.io) | [24/7 Support](https://zenobank.io/support)

= How it works =

1. The member chooses "Crypto" at the MemberPress checkout.
2. They pick a token and a network, or Binance Pay or Bybit Pay, and send the payment from any wallet or by scanning a QR code.
3. Zeno Bank detects the payment, the transaction is marked as complete and the membership is activated.

Prices stay in your site currency. Zeno Bank converts the total from more than 150 fiat currencies (USD, EUR, GBP, ARS, MXN and more) to the token the member pays with.

= Supported cryptocurrencies and networks =

* **Stablecoins**: USDT, USDC and PYUSD
* **Coins**: Bitcoin (BTC), Litecoin (LTC), Ethereum (ETH), BNB, Solana (SOL) and Polygon (POL)
* **Networks**: Ethereum (ERC-20), BNB Chain (BEP-20), Tron (TRC-20), Solana, Arbitrum One, Base, Polygon, Bitcoin and Litecoin
* **Exchanges**: Binance Pay and Bybit Pay

You choose which tokens and networks appear at checkout. See the [full list of supported tokens](https://docs.zenobank.io/supported-tokens).

= Binance Pay and Bybit Pay without a merchant account =

Binance Pay and Bybit Pay payments go **directly to your Binance or Bybit account**. You do not need a Merchant account: your personal account works. Both have a **0% fee**.

= Custodial or non custodial =

For on-chain payments, choose how you receive the funds:

* **Custodial**: we hold the funds for you and you withdraw them when you want.
* **Non custodial**: funds go directly to your own wallet.

= Fewer failed payments =

* **Wrong token detection**: if a member chooses USDC on Ethereum but sends USDT on Arbitrum, the payment is still detected.
* **Multi-token payments**: a member can split one payment across several tokens and networks.
* **Any wallet**: MetaMask, Phantom, Trust Wallet, exchange withdrawals or any wallet that can scan a QR code.
* **Safe memberships**: a membership is only activated when the full total has been paid.

= Built for MemberPress =

* Works with one-time and recurring memberships
* Members renew from their account page with a "Pay Now" button
* Supports memberships with a limited number of payments
* Choose the logo shown at checkout, or use your own

= Fees =

* On-chain payments: **0.1%** plus the network fee
* Binance Pay and Bybit Pay: **0%**
* Withdrawals in custodial mode: **$1** plus the network fee. Non custodial payments have no withdrawal fee

See the [fees page](https://docs.zenobank.io/fees) for details.

== External services ==

This plugin sends order data (amount, currency) to api.zenobank.io to process crypto payments.

[Terms of Service](https://zenobank.io/terms) | [Privacy Policy](https://zenobank.io/privacy)

== Installation ==

1. Install via the WordPress Plugin Installer or upload manually.
2. Activate the plugin under Plugins → Installed Plugins.
3. Go to [dashboard.zenobank.io](https://dashboard.zenobank.io/) and create your account.
4. Add a wallet address or connect Binance Pay or Bybit Pay (this is where you will receive funds).
5. In your dashboard, go to Integrations → MemberPress, and click Connect.
6. Copy the generated API key.
7. In your WordPress admin, open MemberPress → Settings → Payments, add the Zeno gateway, and paste the API key.
8. Save changes and start accepting crypto payments for memberships.

== Frequently Asked Questions ==

= Which cryptocurrencies can my members pay with? =

USDT, USDC, PYUSD, Bitcoin (BTC), Litecoin (LTC), Ethereum (ETH), BNB, Solana (SOL) and Polygon (POL), on Ethereum, BNB Chain, Tron, Solana, Arbitrum One, Base, Polygon, Bitcoin and Litecoin. They can also pay with Binance Pay and Bybit Pay.

= Do I need KYC to accept crypto payments? =

No. You create an account, add a wallet address or connect Binance Pay or Bybit Pay, and start accepting payments.

= What are the fees? =

0.1% on on-chain payments, plus the network fee. Binance Pay and Bybit Pay payments have a 0% fee. Withdrawals in custodial mode cost $1 plus the network fee.

= Do I need a Merchant account to accept Binance Pay or Bybit Pay? =

No. You can use your personal Binance or Bybit account. Zeno Bank checks each payment through a read-only API key and the funds go directly to your account.

= Where do my funds go? =

You choose. In custodial mode we hold the funds and you withdraw them from the dashboard. In non custodial mode each payment is sent to your own wallet.

= How do recurring memberships work? =

Crypto wallets cannot be charged automatically, so members pay each renewal themselves. When a renewal is due, a "Pay Now" button appears on their account page and the membership is extended once the payment arrives.

= Which wallets can my members use? =

Any wallet that can send the token: MetaMask, Phantom, Trust Wallet, an exchange withdrawal, or any wallet that scans a QR code.

= Can I keep my prices in USD, EUR or my local currency? =

Yes. Your prices stay in your MemberPress currency and the amount is converted to crypto when the member pays. More than 150 fiat currencies are supported.

= What happens if a member pays less than the total? =

The membership is not activated. It is only activated once the full total has been received.

= What happens if a member sends the wrong token or uses the wrong network? =

On-chain payments are detected even if the member sends a different supported token or uses a different supported network than the one they selected.

= Where can I get help? =

Support is available 24/7 at [zenobank.io/support](https://zenobank.io/support).

== Screenshots ==

1. Checkout: the member chooses a token and a network, or Binance Pay.
2. On-chain payment: address and QR code, or pay with a browser wallet.
3. Binance Pay payment with a QR code.
4. Zeno Bank dashboard with balance, volume and completed checkouts.
5. Checkout list with the status of each payment.
6. Wallet settings: custodial or non custodial for each network.

== Changelog ==

= 1.0.6 =
* Smaller download: the plugin no longer includes the images of its WordPress.org page

= 1.0.5 =
* New: extra checks before a transaction is marked as paid. Payments are confirmed with Zeno Bank and matched against the transaction total
* Improved handling of webhooks that arrive at the same time or late
* Improved renewals for plans with a limited number of payments
* Improved the custom logo preview in the settings
* Paid transactions now use the Zeno checkout ID as the transaction number, with a link to the checkout in the Zeno Bank dashboard
* Test Mode has been retired. Sites that had it on see a notice and the gateway is paused until its settings are saved again
* Tested up to WordPress 7.2

= 1.0.4 =
* Fixed payments not being confirmed on multisite subsites after network activation
* Tested up to WordPress 7.1
* The plugin now identifies itself with a standard User-Agent header

[Full changelog](https://plugins.trac.wordpress.org/browser/zeno-crypto-checkout-for-memberpress/trunk/changelog.txt)
