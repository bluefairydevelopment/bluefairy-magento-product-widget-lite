<?php
/**
 * Boots the plugin: wires the shared services and, unless Pro is active, the
 * classic widget and block.
 *
 * @package BlueFairy\MagentoProductWidgetLite
 */

declare(strict_types=1);

namespace BlueFairy\MagentoProductWidgetLite;

defined( 'ABSPATH' ) || exit;

/**
 * Singleton bootstrapper.
 *
 * Pro (bluefairy-magento-product-widget-pro) requires this plugin and reuses
 * its Store_Registry, Magento_Client, Product_Cache and Widget_Renderer. When
 * Pro is active it registers its own widget and block (with the extra
 * category/keyword/limit fields), so Lite steps aside here rather than
 * offering a second, more limited UI alongside it.
 */
final class Plugin {

	/**
	 * The singleton instance.
	 *
	 * @var self|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * The configured stores.
	 *
	 * @var Store_Registry
	 */
	private Store_Registry $store_registry;

	/**
	 * The Magento REST client.
	 *
	 * @var Magento_Client
	 */
	private Magento_Client $client;

	/**
	 * The product lookup cache.
	 *
	 * @var Product_Cache
	 */
	private Product_Cache $cache;

	/**
	 * The shared product card renderer.
	 *
	 * @var Widget_Renderer
	 */
	private Widget_Renderer $renderer;

	/**
	 * Returns the singleton instance, booting it on first call.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}

		return self::$instance;
	}

	/**
	 * Constructs the shared services.
	 */
	private function __construct() {
		$this->store_registry = new Store_Registry();
		$this->client         = new Magento_Client();
		$this->cache          = new Product_Cache();
		$this->renderer       = new Widget_Renderer();
	}

	/**
	 * Wires the settings screen, and — unless Pro is active — this plugin's
	 * own widget, block and editor assets.
	 */
	private function boot(): void {
		load_plugin_textdomain( 'bluefairy-magento-product-widget-lite', false, dirname( plugin_basename( BFMPWL_FILE ) ) . '/languages' );

		( new Settings( $this->store_registry ) )->register();

		if ( self::pro_active() ) {
			return;
		}

		add_action( 'widgets_init', [ $this, 'register_classic_widget' ] );
		add_action( 'init', [ $this, 'register_block' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor_assets' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'maybe_enqueue_assets' ] );
	}

	/**
	 * Enqueues the widget stylesheet on `wp_enqueue_scripts` (before
	 * `wp_head`) rather than only from inside the render path, which runs too
	 * late in the request to reliably reach `<head>`. Guarded so pages
	 * without the widget or block never load the stylesheet.
	 */
	public function maybe_enqueue_assets(): void {
		if ( is_active_widget( false, false, 'bfmpwl_widget' ) || has_block( 'bfmpwl/product-widget' ) ) {
			$this->renderer->enqueue_assets();
		}
	}

	/**
	 * Gives the block editor the store list, since the editor script has no
	 * server access of its own. `bfmpwl-product-widget-editor-script` is the
	 * handle WordPress derives from block.json's `editorScript`.
	 */
	public function enqueue_editor_assets(): void {
		// Loaded before the block's own script (added to this same hook
		// later, during register_block_type() on `init`) so window.wp.serverSideRender
		// exists when the block script runs its ServerSideRender preview.
		wp_enqueue_script( 'wp-server-side-render' );

		// array_values(): Store_Registry::all() is keyed by store id, and
		// array_map() preserves those (string) keys, so with one or more
		// stores wp_json_encode() emits a JS object, not an array - the
		// block script's availableStores.map()/.length then throws. Only an
		// EMPTY result is ambiguous between the two in JSON; this plugin's
		// own JS always treats "not an array" as empty (`window.bfmpwlStores
		// || []`), so that case is harmless either way.
		$stores = array_values(
			array_map(
				static fn ( array $store ): array => [
					'id'    => $store['id'],
					'label' => $store['label'],
				],
				$this->store_registry->all()
			)
		);

		wp_add_inline_script(
			'bfmpwl-product-widget-editor-script',
			'window.bfmpwlStores = ' . wp_json_encode( $stores ) . ';',
			'before'
		);
	}

	/**
	 * Whether the Pro plugin's bootstrapper class loaded. Checked with
	 * autoloading on, so this is true as soon as Pro's files are active,
	 * regardless of which plugin WordPress happened to load first.
	 */
	public static function pro_active(): bool {
		return class_exists( '\BlueFairy\MagentoProductWidgetPro\Plugin', true );
	}

	/**
	 * Registers the classic (widget-area) widget.
	 */
	public function register_classic_widget(): void {
		register_widget( new Classic_Widget( $this->store_registry, $this->client, $this->cache, $this->renderer ) );
	}

	/**
	 * Registers the Gutenberg block.
	 */
	public function register_block(): void {
		register_block_type( BFMPWL_DIR . 'blocks/product-widget' );
	}

	/**
	 * Called from blocks/product-widget/render.php — block.json's own
	 * `render` path is the single source of truth for the block's markup, so
	 * there is no second render_callback competing with it.
	 *
	 * @param array<string, mixed> $attributes The block's attributes.
	 */
	public function render_block( array $attributes ): string {
		$store_id = isset( $attributes['storeId'] ) ? (string) $attributes['storeId'] : '';
		$sku      = isset( $attributes['sku'] ) ? (string) $attributes['sku'] : '';

		if ( '' === $store_id || '' === $sku ) {
			return $this->renderer->render_placeholder( __( 'Magento Product: choose a store and enter a SKU.', 'bluefairy-magento-product-widget-lite' ) );
		}

		$product = $this->cache->remember(
			$store_id,
			'sku',
			[ $sku ],
			fn () => $this->client->get_product_by_sku( $this->store_registry, $store_id, $sku )
		);

		if ( is_wp_error( $product ) ) {
			return $this->renderer->render_error( $product );
		}

		return $this->renderer->render_product( $product );
	}

	/**
	 * Returns the shared store registry.
	 */
	public function store_registry(): Store_Registry {
		return $this->store_registry;
	}

	/**
	 * Returns the shared Magento client.
	 */
	public function client(): Magento_Client {
		return $this->client;
	}

	/**
	 * Returns the shared product cache.
	 */
	public function cache(): Product_Cache {
		return $this->cache;
	}

	/**
	 * Returns the shared widget renderer.
	 */
	public function renderer(): Widget_Renderer {
		return $this->renderer;
	}
}
