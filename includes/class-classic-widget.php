<?php
/**
 * Legacy widget-area widget: one Magento product, by SKU, from a configured store.
 *
 * @package BlueFairy\MagentoProductWidgetLite
 */

declare(strict_types=1);

namespace BlueFairy\MagentoProductWidgetLite;

defined( 'ABSPATH' ) || exit;

/**
 * Legacy widget-area widget: one Magento product, by SKU.
 */
class Classic_Widget extends \WP_Widget {

	/**
	 * Constructs the widget.
	 *
	 * @param Store_Registry  $store_registry The configured stores.
	 * @param Magento_Client  $client         The Magento REST client.
	 * @param Product_Cache   $cache          The product lookup cache.
	 * @param Widget_Renderer $renderer       The shared product card renderer.
	 */
	public function __construct(
		private readonly Store_Registry $store_registry,
		private readonly Magento_Client $client,
		private readonly Product_Cache $cache,
		private readonly Widget_Renderer $renderer
	) {
		parent::__construct(
			'bfmpwl_widget',
			__( 'BlueFairy Magento Product', 'bluefairy-magento-product-widget-lite' ),
			[ 'description' => __( 'Shows one Magento product by SKU.', 'bluefairy-magento-product-widget-lite' ) ]
		);
	}

	/**
	 * Renders the widget on the front end.
	 *
	 * @param array<string, mixed> $args     The widget's display arguments.
	 * @param array<string, mixed> $instance The widget's saved settings.
	 */
	public function widget( $args, $instance ): void {
		// WP_Widget's own methods take no native type hint (its stub types
		// them as mixed), so a narrower `array` hint here would not be
		// contravariant with the parent signature.
		$args     = (array) $args;
		$instance = (array) $instance;
		$store_id = (string) ( $instance['store_id'] ?? '' );
		$sku      = (string) ( $instance['sku'] ?? '' );

		echo wp_kses_post( $args['before_widget'] ?? '' );

		if ( ! empty( $instance['title'] ) ) {
			echo wp_kses_post( ( $args['before_title'] ?? '' ) . apply_filters( 'widget_title', $instance['title'] ) . ( $args['after_title'] ?? '' ) );
		}

		if ( '' === $store_id || '' === $sku ) {
			echo wp_kses_post( $this->renderer->render_placeholder( __( 'Magento Product: choose a store and enter a SKU.', 'bluefairy-magento-product-widget-lite' ) ) );
		} else {
			$product = $this->cache->remember(
				$store_id,
				'sku',
				[ $sku ],
				fn () => $this->client->get_product_by_sku( $this->store_registry, $store_id, $sku )
			);

			echo is_wp_error( $product ) ? wp_kses_post( $this->renderer->render_error( $product ) ) : wp_kses_post( $this->renderer->render_product( $product ) );
		}

		echo wp_kses_post( $args['after_widget'] ?? '' );
	}

	/**
	 * Renders the widget's admin form.
	 *
	 * @param array<string, mixed> $instance The widget's saved settings.
	 */
	public function form( $instance ) {
		$instance = (array) $instance;
		$title    = (string) ( $instance['title'] ?? '' );
		$store_id = (string) ( $instance['store_id'] ?? '' );
		$sku      = (string) ( $instance['sku'] ?? '' );
		$stores   = $this->store_registry->all();
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'bluefairy-magento-product-widget-lite' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'store_id' ) ); ?>"><?php esc_html_e( 'Magento store', 'bluefairy-magento-product-widget-lite' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'store_id' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'store_id' ) ); ?>">
				<option value=""><?php esc_html_e( '— Select a store —', 'bluefairy-magento-product-widget-lite' ); ?></option>
				<?php foreach ( $stores as $store ) : ?>
					<option value="<?php echo esc_attr( $store['id'] ); ?>" <?php selected( $store_id, $store['id'] ); ?>><?php echo esc_html( $store['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( [] === $stores ) : ?>
				<br />
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=bfmpwl-settings' ) ); ?>"><?php esc_html_e( 'Add a Magento store', 'bluefairy-magento-product-widget-lite' ); ?></a>
			<?php endif; ?>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'sku' ) ); ?>"><?php esc_html_e( 'SKU', 'bluefairy-magento-product-widget-lite' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'sku' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'sku' ) ); ?>" type="text" value="<?php echo esc_attr( $sku ); ?>" />
		</p>
		<?php
		return null;
	}

	/**
	 * Sanitizes the widget's settings before they are saved.
	 *
	 * @param array<string, mixed> $new_instance The submitted settings.
	 * @param array<string, mixed> $old_instance The previously saved settings.
	 * @return array<string, mixed>
	 */
	public function update( $new_instance, $old_instance ): array {
		$new_instance = (array) $new_instance;
		return [
			'title'    => sanitize_text_field( (string) ( $new_instance['title'] ?? '' ) ),
			'store_id' => sanitize_text_field( (string) ( $new_instance['store_id'] ?? '' ) ),
			'sku'      => sanitize_text_field( (string) ( $new_instance['sku'] ?? '' ) ),
		];
	}
}
