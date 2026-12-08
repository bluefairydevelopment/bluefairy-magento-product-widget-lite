<?php
/**
 * Plugin Name:          BlueFairy Magento Product Widget Lite
 * Plugin URI:           https://wordpress.bluefairydevelopment.com/product/bluefairy-magento-product-widget-lite/
 * Description:          Shows a single Magento product, by SKU, in a classic widget or block. Supports more than one Magento store.
 * Version:              1.0.0
 * Requires at least:    6.6
 * Requires PHP:         8.1
 * Author:               Blue Fairy Development
 * Author URI:           https://bluefairydevelopment.com
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          bluefairy-magento-product-widget-lite
 *
 * @package BlueFairy\MagentoProductWidgetLite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BFMPWL_FILE', __FILE__ );
define( 'BFMPWL_DIR', plugin_dir_path( __FILE__ ) );
define( 'BFMPWL_URL', plugin_dir_url( __FILE__ ) );
define( 'BFMPWL_VERSION', '1.0.0' );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'BlueFairy\\MagentoProductWidgetLite\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		$parts    = explode( '\\', $relative );
		$leaf     = array_pop( $parts );
		$dir      = BFMPWL_DIR . 'includes/' . implode( '/', $parts );
		$dir      = '/' !== substr( $dir, -1 ) ? $dir . '/' : $dir;
		$file     = $dir . 'class-' . strtolower( str_replace( '_', '-', $leaf ) ) . '.php';

		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

add_action(
	'plugins_loaded',
	static function (): void {
		\BlueFairy\MagentoProductWidgetLite\Plugin::instance();
	}
);
