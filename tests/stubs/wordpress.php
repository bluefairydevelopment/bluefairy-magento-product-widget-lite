<?php
/**
 * Minimal WordPress function/class stubs: just enough of core for
 * Store_Registry, Magento_Client and Product_Cache to run under PHPUnit with
 * no database and no HTTP.
 *
 * @package BlueFairy\MagentoProductWidgetLite
 */

declare(strict_types=1);

// phpcs:disable

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		/** @var array<string, list<string>> */
		private array $errors = [];

		public function __construct( string $code = '', string $message = '' ) {
			if ( '' !== $code ) {
				$this->errors[ $code ][] = $message;
			}
		}

		public function get_error_message(): string {
			foreach ( $this->errors as $messages ) {
				return $messages[0] ?? '';
			}
			return '';
		}

		public function get_error_code(): string {
			foreach ( $this->errors as $code => $messages ) {
				return (string) $code;
			}
			return '';
		}
	}
}

function is_wp_error( $thing ): bool {
	return $thing instanceof WP_Error;
}

function get_option( string $name, $default = false ) {
	return $GLOBALS['bfmpwl_options'][ $name ] ?? $default;
}

function update_option( string $name, $value, $autoload = true ): bool {
	$GLOBALS['bfmpwl_options'][ $name ] = $value;
	return true;
}

function delete_option( string $name ): bool {
	unset( $GLOBALS['bfmpwl_options'][ $name ] );
	return true;
}

function get_transient( string $key ) {
	$entry = $GLOBALS['bfmpwl_transients'][ $key ] ?? null;
	if ( null === $entry ) {
		return false;
	}
	if ( null !== $entry['expires'] && $entry['expires'] < $GLOBALS['bfmpwl_now']() ) {
		unset( $GLOBALS['bfmpwl_transients'][ $key ] );
		return false;
	}
	return $entry['value'];
}

function set_transient( string $key, $value, int $ttl ): bool {
	$GLOBALS['bfmpwl_transients'][ $key ] = [
		'value'   => $value,
		'expires' => $ttl > 0 ? $GLOBALS['bfmpwl_now']() + $ttl : null,
	];
	return true;
}

function delete_transient( string $key ): bool {
	unset( $GLOBALS['bfmpwl_transients'][ $key ] );
	return true;
}

function apply_filters( string $tag, $value, ...$args ) {
	foreach ( $GLOBALS['bfmpwl_filters'][ $tag ] ?? [] as $callback ) {
		$value = $callback( $value, ...$args );
	}
	return $value;
}

function add_filter( string $tag, callable $callback ): bool {
	$GLOBALS['bfmpwl_filters'][ $tag ][] = $callback;
	return true;
}

function add_action( string $tag, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	return true;
}

function do_action( string $tag, ...$args ): void {}

function sanitize_text_field( string $value ): string {
	return trim( strip_tags( $value ) );
}

function sanitize_url( string $url ): string {
	return trim( $url );
}

function untrailingslashit( string $value ): string {
	return rtrim( $value, '/' );
}

function wp_generate_password( int $length = 12, bool $special_chars = true, bool $extra_special_chars = false ): string {
	return substr( str_repeat( 'abcdefghijklmnopqrstuvwxyz0123456789', 2 ), 0, $length );
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function esc_html( string $value ): string {
	return htmlspecialchars( $value, ENT_QUOTES );
}

function esc_attr( string $value ): string {
	return htmlspecialchars( $value, ENT_QUOTES );
}

function esc_url( string $value ): string {
	return $value;
}

function esc_js( string $value ): string {
	return $value;
}

function wp_kses_post( string $value ): string {
	return $value;
}

function number_format_i18n( float $number, int $decimals = 0 ): string {
	return number_format( $number, $decimals );
}

function current_user_can( string $capability ): bool {
	return $GLOBALS['bfmpwl_caps'][ $capability ] ?? false;
}

function add_query_arg( array $args, string $url ): string {
	$separator = str_contains( $url, '?' ) ? '&' : '?';
	return $url . $separator . http_build_query( $args );
}

function wp_remote_get( string $url, array $args = [] ) {
	$handler = $GLOBALS['bfmpwl_http_handler'] ?? null;
	if ( null === $handler ) {
		throw new RuntimeException( 'tests/stubs/wordpress.php: no HTTP handler set for wp_remote_get()' );
	}
	return $handler( $url, $args );
}

function wp_remote_retrieve_response_code( $response ): int {
	return (int) ( $response['response']['code'] ?? 0 );
}

function wp_remote_retrieve_body( $response ): string {
	return (string) ( $response['body'] ?? '' );
}

if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}
