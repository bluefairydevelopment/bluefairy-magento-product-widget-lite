=== BlueFairy Magento Product Widget Lite ===
Contributors: bluefairydevelopment
Tags: magento, widget, block, product, ecommerce
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows a single Magento product, by SKU, in a classic widget or block. Supports more than one Magento store.

== Description ==

Your products live in Magento; your site (or blog) runs on WordPress. This plugin bridges the two for the simplest case: showing one product, fetched live from Magento's REST API, anywhere a widget or block can go.

**Configure one or more Magento stores.** Settings → Magento Product Widget. Each store needs a base URL and a Magento integration access token (Admin → System → Integrations). "Test connection" checks it before you rely on it.

**Add the widget.** Either the classic widget (Appearance → Widgets) or the "Magento Product" block. Pick a store and type a SKU.

**Cached, not hammered.** Each lookup is cached for 15 minutes by default, so the widget does not call Magento on every page view.

**Errors are visible, not silent.** A missing SKU, an expired token, or an unreachable store shows a message to a logged-in administrator instead of rendering a blank widget.

Need a product grid by category or keyword instead of a single SKU? See **BlueFairy Magento Product Widget Pro**.

== Installation ==

1. Install and activate the plugin (Plugins → Add New → Upload Plugin, or upload the folder to `/wp-content/plugins/`). PHP 8.1 or newer is required.
2. In Magento, create an integration (System → Integrations) with read access to Catalog, and activate it to get its access token.
3. In WordPress, go to Settings → Magento Product Widget and add the store: a label, the store's base URL, and the token.
4. Add the "Magento Product" block, or the classic widget, and enter a SKU.

== Changelog ==

= 1.0.1 =
* Fix: a configurable product now shows its cheapest enabled child's price instead of $0.00.

= 1.0.0 =
* Initial release: single-SKU product display, multi-store support, classic widget and block.

== Upgrade Notice ==

= 1.0.1 =
Fixes a $0.00 price display for configurable Magento products. No action needed.
