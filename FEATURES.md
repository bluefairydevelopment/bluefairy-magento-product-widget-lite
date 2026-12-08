# BlueFairy Magento Product Widget Lite: features

## Magento stores
- Settings → Magento Product Widget. One or more stores, each a label, base URL and Magento integration access token (Admin → System → Integrations, read access to Catalog).
- "Test connection" checks the store before you rely on it; the token is masked once saved.
- Store configuration lives in its own option, never a hand-shaped array: saved and deleted through `Store_Registry`.

## Product display
- The "Magento Product" block, or the classic widget, each pointed at a store and a SKU.
- Stock status, price and image come straight from Magento's REST API; a disabled or out-of-range image is skipped, and the remaining images are shown in their configured position order.
- Out-of-stock items say so; a missing SKU, an expired token or an unreachable store shows an error to a logged-in administrator instead of a blank widget. A site visitor sees a quiet "currently unavailable" message instead of the error detail.

## Caching
- Each lookup is cached for 15 minutes by default (filter `bfmpwl_cache_ttl`), so the widget does not call Magento on every page view.
- A dead store does not blank the widget for the rest of the cache window: the last good result keeps rendering.

## Extending
- Need a product grid by category or keyword instead of a single SKU? See **BlueFairy Magento Product Widget Pro**.
