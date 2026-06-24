=== Hot Price for WooCommerce ===
Contributors: hotprice
Tags: woocommerce, pricing, competitor, sale, ebay, repricing
Requires at least: 6.3
Tested up to: 6.7
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fetches competitor prices and suggests or auto-applies new regular and sale prices for WooCommerce.

== Description ==

Hot Price scans configurable competitor data sources (currently free eBay Browse API) for the lowest price for your products, then suggests or automatically applies new regular or sale prices according to your strategy (default: undercut the lowest competitor by X%, capped by a price floor / minimum margin).

Highlights:

* Suggestion queue with bulk approve / reject, or fully automatic mode (configurable, hybrid threshold supported).
* GTIN / EAN / MPN / SKU / title matching with a fuzzy score and configurable minimum.
* Variation-aware: every variation scans separately, with parent fallbacks.
* Net-aware: WooCommerce stores prices net, competitor prices are typically gross. The engine converts using WC tax rates per product class.
* Built-in eBay Browse API provider (free; OAuth client-credentials). Plug-in interface for adding more providers via `hot_price/providers` filter.
* Sale window automatically set (default 7 days, configurable).
* Encrypted (AES-256-GCM) credential storage, redacted logs, capability-gated REST endpoints, rate limiting.
* HPOS compatible, PSR-4 autoloaded, no paid APIs.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate it from the WordPress Plugins page.
3. Go to **Hot Price → Settings → Provider: eBay** and enter your free eBay developer App ID and Cert ID. Click "Test connection".
4. In **Settings → Strategy**, choose your undercut percent and minimum margin.
5. Default mode is **Suggestion**: products are scanned hourly and suggestions appear under **Hot Price → Suggestions**.
6. Approve, reject, or switch to **Automatic** mode once you trust the results.

== Frequently Asked Questions ==

= Does the plugin support net pricing? =

Yes. WooCommerce stores prices net. Competitor prices are treated as gross by default and converted using the product's WooCommerce tax class.

= Does the plugin work with variable products? =

Yes. Each variation is scanned separately and inherits identifiers (GTIN/EAN/MPN, brand) from the parent if missing.

= What happens if I disable the plugin? =

Scheduled scans are unscheduled. Database data is retained unless you opt-in to deletion in **Settings → Security & Privacy** before uninstall.

== Changelog ==

= 1.0.0 =
* Initial release.
