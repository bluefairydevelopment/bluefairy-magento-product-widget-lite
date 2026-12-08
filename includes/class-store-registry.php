<?php
/**
 * The configured Magento stores: label, base URL, integration token and
 * SSL-verify flag, keyed by a generated store id.
 *
 * @package BlueFairy\MagentoProductWidgetLite
 */

declare(strict_types=1);

namespace BlueFairy\MagentoProductWidgetLite;

defined( 'ABSPATH' ) || exit;

/**
 * Multi-store support: more than one Magento base URL/token pair can be
 * registered, each addressed by its id elsewhere (widgets, blocks, cache
 * keys). The token is write-only from the admin's point of view: once saved
 * it is never rendered back in plain text, only as mask().
 *
 * Security review notes, accepted as-is:
 * - base_url is free text set only by a `manage_options` capability holder
 *   (Settings::handle_save()); a malicious base_url here is an SSRF vector
 *   only to the extent an already-trusted site admin chooses to point it
 *   somewhere internal. Not revalidated against a denylist, by design.
 * - Any user who can edit posts/widgets (not only `manage_options`) can
 *   pick any configured store in a widget or block — there is no
 *   per-store, per-role restriction. This plugin treats "configured
 *   stores" as site-wide inventory, not a permissions-segregated
 *   multi-tenant boundary.
 */
final class Store_Registry {

	public const OPTION = 'bfmpwl_stores';

	/**
	 * Returns every configured store.
	 *
	 * @return array<string, array{id: string, label: string, base_url: string, token: string, ssl_verify: bool}>
	 */
	public function all(): array {
		$stores = get_option( self::OPTION, [] );
		return is_array( $stores ) ? $stores : [];
	}

	/**
	 * Returns one configured store, or null if the id is unknown.
	 *
	 * @param string $store_id The store id.
	 * @return array{id: string, label: string, base_url: string, token: string, ssl_verify: bool}|null
	 */
	public function get( string $store_id ): ?array {
		$stores = $this->all();
		return $stores[ $store_id ] ?? null;
	}

	/**
	 * Adds a store (empty id) or replaces an existing one (id given). Returns
	 * the store id.
	 *
	 * @param string $store_id   The store id, or '' to add a new one.
	 * @param string $label      The store's admin-facing label.
	 * @param string $base_url   The Magento site's base URL.
	 * @param string $token      The integration access token, or '' to keep the stored one.
	 * @param bool   $ssl_verify Whether to verify the store's SSL certificate.
	 */
	public function save( string $store_id, string $label, string $base_url, string $token, bool $ssl_verify ): string {
		$stores = $this->all();

		if ( '' === $store_id || ! isset( $stores[ $store_id ] ) ) {
			$store_id = $this->generate_id();
		}

		$existing_token = $stores[ $store_id ]['token'] ?? '';

		$stores[ $store_id ] = [
			'id'         => $store_id,
			'label'      => sanitize_text_field( $label ),
			'base_url'   => untrailingslashit( sanitize_url( $base_url ) ),
			// A blank token submitted on edit means "keep the stored one" — the
			// settings screen never re-displays it, so it cannot resubmit it.
			'token'      => '' !== $token ? $token : $existing_token,
			'ssl_verify' => $ssl_verify,
		];

		update_option( self::OPTION, $stores, false );

		return $store_id;
	}

	/**
	 * Removes a configured store.
	 *
	 * @param string $store_id The store id.
	 */
	public function delete( string $store_id ): void {
		$stores = $this->all();
		unset( $stores[ $store_id ] );
		update_option( self::OPTION, $stores, false );
	}

	/**
	 * Masks a token down to its last four characters.
	 *
	 * @param string $token The token to mask.
	 */
	public static function mask( string $token ): string {
		if ( '' === $token ) {
			return '';
		}

		$length = strlen( $token );
		return str_repeat( '•', max( 0, $length - 4 ) ) . substr( $token, -4 );
	}

	/**
	 * Generates a new store id.
	 */
	private function generate_id(): string {
		return 'store_' . substr( wp_generate_password( 12, false, false ), 0, 10 );
	}
}
