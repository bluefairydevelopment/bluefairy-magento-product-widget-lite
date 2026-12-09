<?php
/**
 * REST client for a configured Magento store's admin API.
 *
 * @package BlueFairy\MagentoProductWidgetLite
 */

declare(strict_types=1);

namespace BlueFairy\MagentoProductWidgetLite;

defined( 'ABSPATH' ) || exit;

/**
 * Wraps `wp_remote_request` with the store's Bearer integration token.
 * Every public fetch method returns either a normalised product array or a
 * WP_Error — never a silently empty result — so a widget can tell "no such
 * SKU" apart from "the store did not answer".
 */
class Magento_Client {

	/**
	 * Fetches one product by SKU from a configured store.
	 *
	 * @param Store_Registry $registry The configured stores.
	 * @param string         $store_id The store id.
	 * @param string         $sku      The product SKU.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function get_product_by_sku( Store_Registry $registry, string $store_id, string $sku ): array|\WP_Error {
		$store = $registry->get( $store_id );
		if ( null === $store ) {
			return new \WP_Error( 'bfmpwl_unknown_store', __( 'That Magento store is not configured.', 'bluefairy-magento-product-widget-lite' ) );
		}

		$response = $this->request( $store, '/rest/V1/products/' . rawurlencode( $sku ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return $this->normalise_product( $response, $store );
	}

	/**
	 * GET against the store's REST API. Protected, not private: Pro's
	 * Magento_Query extends this class to add category/keyword search
	 * against the same authenticated transport.
	 *
	 * @param array{id: string, label: string, base_url: string, token: string, ssl_verify: bool} $store The store to query.
	 * @param string                                                                              $path  The REST path, relative to the store's base URL.
	 * @param array<string, string>                                                               $query Query-string parameters, if any.
	 * @return array<string, mixed>|\WP_Error
	 */
	protected function request( array $store, string $path, array $query = [] ): array|\WP_Error {
		if ( '' === $store['base_url'] || '' === $store['token'] ) {
			return new \WP_Error( 'bfmpwl_not_configured', __( 'This store has no base URL or token configured.', 'bluefairy-magento-product-widget-lite' ) );
		}

		$url = $store['base_url'] . $path;
		if ( [] !== $query ) {
			$url = add_query_arg( $query, $url );
		}

		$response = wp_remote_get(
			$url,
			[
				'timeout'   => 10,
				'sslverify' => $store['ssl_verify'],
				'headers'   => [
					'Authorization' => 'Bearer ' . $store['token'],
					'Accept'        => 'application/json',
				],
			]
		);

		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'bfmpwl_unreachable', $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		if ( $code >= 400 ) {
			$decoded = json_decode( $body, true );
			$message = is_array( $decoded ) && isset( $decoded['message'] ) ? (string) $decoded['message'] : sprintf(
				/* translators: %d: HTTP status code */
				__( 'Magento answered with HTTP %d.', 'bluefairy-magento-product-widget-lite' ),
				$code
			);
			return new \WP_Error( 'bfmpwl_http_' . $code, $message );
		}

		$decoded = json_decode( $body, true );
		if ( ! is_array( $decoded ) ) {
			return new \WP_Error( 'bfmpwl_bad_response', __( 'Magento sent a response that was not valid JSON.', 'bluefairy-magento-product-widget-lite' ) );
		}

		return $decoded;
	}

	/**
	 * Normalises a raw Magento product payload into the flat shape
	 * Widget_Renderer expects.
	 *
	 * @param array<string, mixed>                                                                $raw   The raw Magento product payload.
	 * @param array{id: string, label: string, base_url: string, token: string, ssl_verify: bool} $store The store the product came from.
	 * @return array<string, mixed>
	 */
	public function normalise_product( array $raw, array $store ): array {
		// Entries can be disabled, and the lowest `position` is the product's
		// main image — picking array index 0 instead would show whichever
		// image Magento happened to return first, disabled or not.
		$entries = (array) ( $raw['media_gallery_entries'] ?? [] );
		usort(
			$entries,
			static fn ( $a, $b ): int => ( (int) ( is_array( $a ) ? $a['position'] ?? 0 : 0 ) ) <=> ( (int) ( is_array( $b ) ? $b['position'] ?? 0 : 0 ) )
		);

		$image_path = '';
		foreach ( $entries as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['file'] ) || ! empty( $entry['disabled'] ) ) {
				continue;
			}
			$types = (array) ( $entry['types'] ?? [] );
			if ( [] === $types || in_array( 'image', $types, true ) ) {
				$image_path = (string) $entry['file'];
				break;
			}
		}

		$media_base = preg_replace( '#/rest/.*#', '', $store['base_url'] ) ?? $store['base_url'];

		$price = (float) ( $raw['price'] ?? 0 );
		// A configurable product's own `price` attribute is 0 unless an admin
		// set it by hand — Magento's storefront shows the cheapest enabled
		// child's price instead, so that is what a buyer actually sees.
		if ( 'configurable' === ( $raw['type_id'] ?? '' ) ) {
			$child_price = $this->get_configurable_child_price( (string) ( $raw['sku'] ?? '' ), $store );
			if ( null !== $child_price ) {
				$price = $child_price;
			}
		}

		return [
			'sku'         => (string) ( $raw['sku'] ?? '' ),
			'name'        => (string) ( $raw['name'] ?? '' ),
			'price'       => $price,
			// `status` is Magento's enabled/disabled flag, not stock — it is
			// almost always 1, so using it as a stock fallback would report
			// "in stock" for out-of-stock products whenever stock_item data
			// is unavailable. Assume in stock only when stock data is absent.
			'in_stock'    => (bool) ( $raw['extension_attributes']['stock_item']['is_in_stock'] ?? true ),
			'image_url'   => '' !== $image_path ? $media_base . '/media/catalog/product' . $image_path : '',
			'product_url' => '' !== (string) ( $raw['sku'] ?? '' ) ? $media_base . '/catalog/product/view/sku/' . rawurlencode( (string) $raw['sku'] ) : '',
		];
	}

	/**
	 * The lowest price among a configurable product's enabled children —
	 * the same figure Magento's own storefront uses as that product's
	 * displayed price. Returns null (never 0) on any lookup failure or
	 * empty child list, so callers fall back to the parent's own price
	 * rather than silently showing $0.00.
	 *
	 * @param string                                                                               $sku   The configurable product's SKU.
	 * @param array{id: string, label: string, base_url: string, token: string, ssl_verify: bool} $store The store to query.
	 */
	private function get_configurable_child_price( string $sku, array $store ): ?float {
		if ( '' === $sku ) {
			return null;
		}

		$response = $this->request( $store, '/rest/V1/configurable-products/' . rawurlencode( $sku ) . '/children' );
		if ( is_wp_error( $response ) || ! is_array( $response ) ) {
			return null;
		}

		$prices = [];
		foreach ( $response as $child ) {
			if ( ! is_array( $child ) || 1 !== (int) ( $child['status'] ?? 0 ) ) {
				continue;
			}
			if ( false === ( $child['extension_attributes']['stock_item']['is_in_stock'] ?? true ) ) {
				continue;
			}
			$child_price = (float) ( $child['price'] ?? 0 );
			if ( $child_price > 0.0 ) {
				$prices[] = $child_price;
			}
		}

		return [] !== $prices ? min( $prices ) : null;
	}
}
