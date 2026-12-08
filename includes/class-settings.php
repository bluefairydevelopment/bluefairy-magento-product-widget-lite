<?php
/**
 * Admin settings screen: manage the configured Magento stores.
 *
 * @package BlueFairy\MagentoProductWidgetLite
 */

declare(strict_types=1);

namespace BlueFairy\MagentoProductWidgetLite;

defined( 'ABSPATH' ) || exit;

/**
 * One page, reached under Settings. Pro adds its licence-key field here via
 * the `bfmpwl_settings_after_stores` action rather than forking this class.
 */
final class Settings {

	private const NONCE_ACTION = 'bfmpwl_save_store';

	/**
	 * Constructs the settings screen.
	 *
	 * @param Store_Registry $store_registry The configured stores.
	 */
	public function __construct( private readonly Store_Registry $store_registry ) {}

	/**
	 * Wires the admin menu, form handlers and AJAX test-connection action.
	 */
	public function register(): void {
		add_action( 'admin_menu', [ $this, 'add_menu' ] );
		add_action( 'admin_post_bfmpwl_save_store', [ $this, 'handle_save' ] );
		add_action( 'admin_post_bfmpwl_delete_store', [ $this, 'handle_delete' ] );
		add_action( 'wp_ajax_bfmpwl_test_store', [ $this, 'handle_test_connection' ] );
	}

	/**
	 * Adds the settings page under Settings.
	 */
	public function add_menu(): void {
		add_options_page(
			__( 'Magento Product Widget', 'bluefairy-magento-product-widget-lite' ),
			__( 'Magento Product Widget', 'bluefairy-magento-product-widget-lite' ),
			'manage_options',
			'bfmpwl-settings',
			[ $this, 'render_page' ]
		);
	}

	/**
	 * Renders the settings page: the stores table, the add/edit form and the
	 * page's own inline script/style.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$stores = $this->store_registry->all();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Magento Product Widget', 'bluefairy-magento-product-widget-lite' ); ?></h1>

			<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, the redirect that sets this already passed the nonce check in handle_save()/handle_delete(). ?>
			<?php if ( isset( $_GET['updated'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Store saved.', 'bluefairy-magento-product-widget-lite' ); ?></p></div>
			<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- same as above. ?>
			<?php elseif ( isset( $_GET['deleted'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Store removed.', 'bluefairy-magento-product-widget-lite' ); ?></p></div>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Magento stores', 'bluefairy-magento-product-widget-lite' ); ?></h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Label', 'bluefairy-magento-product-widget-lite' ); ?></th>
						<th><?php esc_html_e( 'Base URL', 'bluefairy-magento-product-widget-lite' ); ?></th>
						<th><?php esc_html_e( 'Token', 'bluefairy-magento-product-widget-lite' ); ?></th>
						<th><?php esc_html_e( 'SSL verify', 'bluefairy-magento-product-widget-lite' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $stores as $store ) : ?>
					<tr>
						<td><?php echo esc_html( $store['label'] ); ?></td>
						<td><?php echo esc_html( $store['base_url'] ); ?></td>
						<td><code><?php echo esc_html( Store_Registry::mask( $store['token'] ) ); ?></code></td>
						<td>
							<?php if ( $store['ssl_verify'] ) : ?>
								<?php esc_html_e( 'Yes', 'bluefairy-magento-product-widget-lite' ); ?>
							<?php else : ?>
								<span class="bfmpwl-ssl-warning">⚠ <?php esc_html_e( 'No — connection is not certificate-verified', 'bluefairy-magento-product-widget-lite' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<button type="button" class="button bfmpwl-test-connection" data-store="<?php echo esc_attr( $store['id'] ); ?>"><?php esc_html_e( 'Test connection', 'bluefairy-magento-product-widget-lite' ); ?></button>
							<span class="bfmpwl-test-result" role="status" aria-live="polite" data-store="<?php echo esc_attr( $store['id'] ); ?>"></span>
							<button type="button" class="button-link bfmpwl-edit-store" data-store="<?php echo esc_attr( wp_json_encode( $store ) ); ?>"><?php esc_html_e( 'Edit', 'bluefairy-magento-product-widget-lite' ); ?></button>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js( __( 'Remove this store?', 'bluefairy-magento-product-widget-lite' ) ); ?>');">
								<?php wp_nonce_field( self::NONCE_ACTION ); ?>
								<input type="hidden" name="action" value="bfmpwl_delete_store" />
								<input type="hidden" name="store_id" value="<?php echo esc_attr( $store['id'] ); ?>" />
								<button type="submit" class="button-link-delete"><?php esc_html_e( 'Remove', 'bluefairy-magento-product-widget-lite' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php if ( [] === $stores ) : ?>
					<tr><td colspan="5"><?php esc_html_e( 'No stores configured yet.', 'bluefairy-magento-product-widget-lite' ); ?></td></tr>
				<?php endif; ?>
				</tbody>
			</table>

			<h3 id="bfmpwl-store-form-title"><?php esc_html_e( 'Add a store', 'bluefairy-magento-product-widget-lite' ); ?></h3>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="bfmpwl-store-form">
				<?php wp_nonce_field( self::NONCE_ACTION ); ?>
				<input type="hidden" name="action" value="bfmpwl_save_store" />
				<input type="hidden" name="store_id" id="bfmpwl-field-store-id" value="" />
				<table class="form-table">
					<tr>
						<th><label for="bfmpwl-field-label"><?php esc_html_e( 'Label', 'bluefairy-magento-product-widget-lite' ); ?></label></th>
						<td><input type="text" id="bfmpwl-field-label" name="label" class="regular-text" required /></td>
					</tr>
					<tr>
						<th><label for="bfmpwl-field-base-url"><?php esc_html_e( 'Base URL', 'bluefairy-magento-product-widget-lite' ); ?></label></th>
						<td><input type="url" id="bfmpwl-field-base-url" name="base_url" class="regular-text" placeholder="https://store.example.com" required /></td>
					</tr>
					<tr>
						<th><label for="bfmpwl-field-token"><?php esc_html_e( 'Integration access token', 'bluefairy-magento-product-widget-lite' ); ?></label></th>
						<td>
							<input type="password" id="bfmpwl-field-token" name="token" class="regular-text" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'Leave blank when editing to keep the stored token.', 'bluefairy-magento-product-widget-lite' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="bfmpwl-field-ssl-verify"><?php esc_html_e( 'Verify SSL certificate', 'bluefairy-magento-product-widget-lite' ); ?></label></th>
						<td><input type="checkbox" id="bfmpwl-field-ssl-verify" name="ssl_verify" value="1" checked /></td>
					</tr>
				</table>
				<?php submit_button( __( 'Save store', 'bluefairy-magento-product-widget-lite' ) ); ?>
			</form>

			<?php do_action( 'bfmpwl_settings_after_stores' ); ?>
		</div>
		<style>
		.bfmpwl-test-result--ok { color: #007017; }
		.bfmpwl-test-result--error { color: #d63638; }
		.bfmpwl-ssl-warning { color: #996800; }
		</style>
		<script>
		document.querySelectorAll( '.bfmpwl-edit-store' ).forEach( function ( button ) {
			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				var store = JSON.parse( button.dataset.store );
				document.getElementById( 'bfmpwl-field-store-id' ).value = store.id;
				document.getElementById( 'bfmpwl-field-label' ).value = store.label;
				document.getElementById( 'bfmpwl-field-base-url' ).value = store.base_url;
				document.getElementById( 'bfmpwl-field-ssl-verify' ).checked = !! store.ssl_verify;
				document.getElementById( 'bfmpwl-field-token' ).value = '';
				document.getElementById( 'bfmpwl-store-form' ).scrollIntoView();
				document.getElementById( 'bfmpwl-field-label' ).focus();
			} );
		} );
		document.querySelectorAll( '.bfmpwl-test-connection' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var storeId = button.dataset.store;
				var result  = document.querySelector( '.bfmpwl-test-result[data-store="' + storeId + '"]' );
				button.disabled = true;
				result.classList.remove( 'bfmpwl-test-result--ok', 'bfmpwl-test-result--error' );
				result.textContent = '<?php echo esc_js( __( 'Testing…', 'bluefairy-magento-product-widget-lite' ) ); ?>';
				fetch( ajaxurl, {
					method: 'POST',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: 'action=bfmpwl_test_store&store_id=' + encodeURIComponent( storeId ) + '&_ajax_nonce=<?php echo esc_js( wp_create_nonce( 'bfmpwl_test_store' ) ); ?>'
				} ).then( function ( response ) { return response.json(); } ).then( function ( data ) {
					if ( data.success ) {
						result.classList.add( 'bfmpwl-test-result--ok' );
						result.textContent = '<?php echo esc_js( __( '✓ Connected', 'bluefairy-magento-product-widget-lite' ) ); ?>';
					} else {
						result.classList.add( 'bfmpwl-test-result--error' );
						result.textContent = '✗ ' + data.data;
					}
				} ).catch( function () {
					result.classList.add( 'bfmpwl-test-result--error' );
					result.textContent = '<?php echo esc_js( __( '✗ The request failed. Check your connection and try again.', 'bluefairy-magento-product-widget-lite' ) ); ?>';
				} ).finally( function () {
					button.disabled = false;
				} );
			} );
		} );
		</script>
		<?php
	}

	/**
	 * Handles the add/edit store form submission.
	 */
	public function handle_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'bluefairy-magento-product-widget-lite' ) );
		}
		check_admin_referer( self::NONCE_ACTION );

		$this->store_registry->save(
			sanitize_text_field( wp_unslash( (string) ( $_POST['store_id'] ?? '' ) ) ),
			sanitize_text_field( wp_unslash( (string) ( $_POST['label'] ?? '' ) ) ),
			sanitize_text_field( wp_unslash( (string) ( $_POST['base_url'] ?? '' ) ) ),
			sanitize_text_field( wp_unslash( (string) ( $_POST['token'] ?? '' ) ) ),
			isset( $_POST['ssl_verify'] )
		);

		wp_safe_redirect( admin_url( 'options-general.php?page=bfmpwl-settings&updated=1' ) );
		exit;
	}

	/**
	 * Handles the remove-store form submission.
	 */
	public function handle_delete(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'bluefairy-magento-product-widget-lite' ) );
		}
		check_admin_referer( self::NONCE_ACTION );

		$this->store_registry->delete( sanitize_text_field( wp_unslash( (string) ( $_POST['store_id'] ?? '' ) ) ) );

		wp_safe_redirect( admin_url( 'options-general.php?page=bfmpwl-settings&deleted=1' ) );
		exit;
	}

	/**
	 * AJAX handler for the "Test connection" button.
	 */
	public function handle_test_connection(): void {
		check_ajax_referer( 'bfmpwl_test_store' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'You are not allowed to do that.', 'bluefairy-magento-product-widget-lite' ) );
		}

		$store_id = sanitize_text_field( wp_unslash( (string) ( $_POST['store_id'] ?? '' ) ) );
		$store    = $this->store_registry->get( $store_id );

		if ( null === $store ) {
			wp_send_json_error( __( 'Unknown store.', 'bluefairy-magento-product-widget-lite' ) );
		}

		$response = wp_remote_get(
			$store['base_url'] . '/rest/V1/store/storeConfigs',
			[
				'timeout'   => 10,
				'sslverify' => $store['ssl_verify'],
				'headers'   => [ 'Authorization' => 'Bearer ' . $store['token'] ],
			]
		);

		if ( is_wp_error( $response ) ) {
			// WP_Error's message already distinguishes DNS failure, connection
			// refused, timeout and SSL certificate errors (cURL's own text).
			wp_send_json_error( $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 401 === $code || 403 === $code ) {
			wp_send_json_error( __( 'Magento rejected the integration access token (401/403). Check the token and its API permissions.', 'bluefairy-magento-product-widget-lite' ) );
		}

		if ( 404 === $code ) {
			wp_send_json_error( __( 'Magento answered with 404 at that base URL. Check the base URL has no trailing path beyond the store root.', 'bluefairy-magento-product-widget-lite' ) );
		}

		if ( $code >= 500 ) {
			wp_send_json_error(
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'Magento answered with a server error (HTTP %d). Try again shortly.', 'bluefairy-magento-product-widget-lite' ),
					$code
				)
			);
		}

		if ( $code >= 400 ) {
			wp_send_json_error(
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'Magento answered with HTTP %d.', 'bluefairy-magento-product-widget-lite' ),
					$code
				)
			);
		}

		$body    = wp_remote_retrieve_body( $response );
		$decoded = json_decode( $body, true );
		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( __( 'Magento answered, but not with JSON. Check the base URL points to the store root (without /rest/V1).', 'bluefairy-magento-product-widget-lite' ) );
		}

		wp_send_json_success();
	}
}
