<?php
/**
 * Transient read-through cache for Magento product lookups.
 *
 * @package BlueFairy\MagentoProductWidgetLite
 */

declare(strict_types=1);

namespace BlueFairy\MagentoProductWidgetLite;

defined( 'ABSPATH' ) || exit;

/**
 * Keyed by store id + query type + its parameters, so Lite's SKU lookups and
 * Pro's category/keyword lookups never collide. TTL is filterable per query
 * type via `bfmpwl_cache_ttl` so a page that wants fresher data can shorten it.
 */
class Product_Cache {

	private const DEFAULT_TTL = 15 * MINUTE_IN_SECONDS;

	/**
	 * Returns the cached result for this store/query/params, or calls
	 * $fetch and caches what it returns.
	 *
	 * @param string                        $store_id   The store id.
	 * @param string                        $query_type The query type ('sku', 'category', 'keyword').
	 * @param string[]                      $params     The query's own parameters.
	 * @param callable(): (mixed|\WP_Error) $fetch       Called only on a cache miss.
	 */
	public function remember( string $store_id, string $query_type, array $params, callable $fetch ): mixed {
		$key = $this->key( $store_id, $query_type, $params );

		$cached = get_transient( $key );
		if ( false !== $cached ) {
			return $cached;
		}

		$result = $fetch();

		// Errors are not cached: a transient Magento outage should not keep a
		// widget broken for the full TTL once the store recovers.
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$ttl = (int) apply_filters( 'bfmpwl_cache_ttl', self::DEFAULT_TTL, $query_type, $store_id );
		set_transient( $key, $result, $ttl );

		return $result;
	}

	/**
	 * Clears the cached result for this store/query/params, if any.
	 *
	 * @param string   $store_id   The store id.
	 * @param string   $query_type The query type.
	 * @param string[] $params     The query's own parameters.
	 */
	public function forget( string $store_id, string $query_type, array $params ): void {
		delete_transient( $this->key( $store_id, $query_type, $params ) );
	}

	/**
	 * Builds the transient key for this store/query/params.
	 *
	 * @param string   $store_id   The store id.
	 * @param string   $query_type The query type.
	 * @param string[] $params     The query's own parameters.
	 */
	private function key( string $store_id, string $query_type, array $params ): string {
		return 'bfmpwl_' . substr( md5( $store_id . '|' . $query_type . '|' . implode( '|', $params ) ), 0, 40 );
	}
}
