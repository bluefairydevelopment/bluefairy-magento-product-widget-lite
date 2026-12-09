# Changelog

## 1.0.1
Fix: a configurable product's own `price` attribute is always 0 in Magento — the real price lives on its enabled child products, same as Magento's own storefront. `Magento_Client::normalise_product()` now looks up the cheapest enabled child via `/V1/configurable-products/{sku}/children` and falls back to the parent's own price only if that lookup fails, instead of showing $0.00. Applies to both the single-SKU widget and, via Pro's shared `normalise_product()`, category/keyword grids.

## 1.0.0
Initial release: single-SKU Magento product display, multi-store support, classic widget and Gutenberg block, transient caching, settings screen with a per-store connection test.
