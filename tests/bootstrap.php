<?php
/**
 * PHPUnit bootstrap: WordPress stubs only, no database, no HTTP. Modelled on
 * bluefairy-printify-for-woocommerce's harness, trimmed to what this
 * plugin's classes actually call.
 *
 * @package BlueFairy\MagentoProductWidgetLite
 */

declare(strict_types=1);

// phpcs:disable

date_default_timezone_set( 'UTC' );

$bfmpwl_autoload = dirname( __DIR__ ) . '/vendor/autoload.php';
if ( file_exists( $bfmpwl_autoload ) ) {
	require_once $bfmpwl_autoload;
}

spl_autoload_register(
	static function ( string $class ): void {
		// Tests/ classes are plain PascalCase files; production classes under
		// includes/ use the entry file's own convention: `class-` + lower-kebab
		// leaf (e.g. Store_Registry -> includes/class-store-registry.php). A
		// mismatch here silently no-ops (is_readable() false) and every class
		// fails to autoload.
		if ( str_starts_with( $class, 'BlueFairy\\MagentoProductWidgetLite\\Tests\\' ) ) {
			$file = __DIR__ . '/' . str_replace( '\\', '/', substr( $class, strlen( 'BlueFairy\\MagentoProductWidgetLite\\Tests\\' ) ) ) . '.php';
			if ( is_readable( $file ) ) {
				require $file;
			}
			return;
		}

		$prefix = 'BlueFairy\\MagentoProductWidgetLite\\';
		if ( str_starts_with( $class, $prefix ) ) {
			$relative = substr( $class, strlen( $prefix ) );
			$parts    = explode( '\\', $relative );
			$leaf     = array_pop( $parts );
			$dir      = dirname( __DIR__ ) . '/includes/' . implode( '/', $parts );
			$dir      = ( '' !== $dir && '/' !== substr( $dir, -1 ) ) ? $dir . '/' : $dir;
			$file     = $dir . 'class-' . strtolower( str_replace( '_', '-', $leaf ) ) . '.php';
			if ( is_readable( $file ) ) {
				require $file;
			}
		}
	},
	true,
	true
);

define( 'ABSPATH', __DIR__ . '/fixtures/abspath/' );
define( 'BFMPWL_FILE', dirname( __DIR__ ) . '/bluefairy-magento-product-widget-lite.php' );
define( 'BFMPWL_DIR', dirname( __DIR__ ) . '/' );
define( 'BFMPWL_URL', 'https://shop.example/wp-content/plugins/bluefairy-magento-product-widget-lite/' );
define( 'BFMPWL_VERSION', '1.0.0' );

require __DIR__ . '/stubs/wordpress.php';

/**
 * Resets every stub global. Called from TestCase::setUp().
 */
function bfmpwl_test_reset(): void {
	$GLOBALS['bfmpwl_options']     = [];
	$GLOBALS['bfmpwl_transients']  = [];
	$GLOBALS['bfmpwl_filters']     = [];
	$GLOBALS['bfmpwl_caps']        = [ 'manage_options' => true ];
	$GLOBALS['bfmpwl_http_handler'] = null;
	$GLOBALS['bfmpwl_now']         = static fn (): int => 1700000000;
}
