<?php
/**
 * Uninstall: delete the plugin's stores option and cached product transients.
 *
 * @package BlueFairy\MagentoProductWidgetLite
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'bfmpwl_stores' );

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup at uninstall.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_bfmpwl_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_bfmpwl_' ) . '%'
	)
);
