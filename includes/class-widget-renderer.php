<?php
/**
 * The one markup path for a product card, shared by the classic widget and
 * the block, and (via extension) by Pro's product grid.
 *
 * @package BlueFairy\MagentoProductWidgetLite
 */

declare(strict_types=1);

namespace BlueFairy\MagentoProductWidgetLite;

defined( 'ABSPATH' ) || exit;

/**
 * Renders a product card, an error message, or a configuration placeholder,
 * and enqueues the stylesheet they share.
 */
class Widget_Renderer {

	/**
	 * Whether the shared stylesheet has already been enqueued this request.
	 *
	 * @var bool
	 */
	private static bool $assets_enqueued = false;

	/**
	 * Enqueues the shared widget/grid stylesheet, once per request.
	 */
	public function enqueue_assets(): void {
		if ( self::$assets_enqueued ) {
			return;
		}
		self::$assets_enqueued = true;

		wp_enqueue_style( 'bfmpwl-widget', BFMPWL_URL . 'assets/css/widget.css', [], BFMPWL_VERSION );
	}

	/**
	 * Renders one product card.
	 *
	 * @param array<string, mixed> $product The normalised product to render.
	 */
	public function render_product( array $product ): string {
		$this->enqueue_assets();

		$name     = (string) ( $product['name'] ?? '' );
		$price    = (float) ( $product['price'] ?? 0 );
		$url      = (string) ( $product['product_url'] ?? '' );
		$image    = (string) ( $product['image_url'] ?? '' );
		$in_stock = (bool) ( $product['in_stock'] ?? false );

		ob_start();
		?>
		<div class="bfmpwl-product">
			<a class="bfmpwl-product__link" href="<?php echo esc_url( $url ); ?>">
				<?php if ( '' !== $image ) : ?>
					<img class="bfmpwl-product__image" src="<?php echo esc_url( $image ); ?>" alt="" loading="lazy" />
				<?php endif; ?>
				<h3 class="bfmpwl-product__name"><?php echo esc_html( $name ); ?></h3>
			</a>
			<div class="bfmpwl-product__body">
				<div class="bfmpwl-product__price"><?php echo wp_kses_post( self::format_price( $price ) ); ?></div>
				<div class="bfmpwl-product__stock bfmpwl-product__stock--<?php echo $in_stock ? 'in' : 'out'; ?>">
					<?php echo $in_stock ? esc_html__( 'In stock', 'bluefairy-magento-product-widget-lite' ) : esc_html__( 'Out of stock', 'bluefairy-magento-product-widget-lite' ); ?>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renders an error: the real message for an admin, a quiet generic
	 * message for anyone else.
	 *
	 * @param \WP_Error $error The error to render.
	 */
	public function render_error( \WP_Error $error ): string {
		if ( ! current_user_can( 'manage_options' ) ) {
			// Visitors get a quiet, generic message rather than silence —
			// an empty widget/block looks broken, not merely unconfigured.
			return '<p class="bfmpwl-unavailable">' . esc_html__( 'This product is currently unavailable.', 'bluefairy-magento-product-widget-lite' ) . '</p>';
		}

		return '<p class="bfmpwl-error">' . esc_html( $error->get_error_message() ) . '</p>';
	}

	/**
	 * Shown in place of a silent empty render when the widget/block has not
	 * been configured yet (no store, SKU, category or keyword set). Visible
	 * only to people who could fix it; visitors see nothing, same as before.
	 *
	 * @param string $message The configuration hint to show an admin.
	 */
	public function render_placeholder( string $message ): string {
		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}

		return '<p class="bfmpwl-placeholder">' . esc_html( $message ) . '</p>';
	}

	/**
	 * Formats a price without depending on WooCommerce, since this plugin
	 * stands alone.
	 *
	 * @param float $amount The price to format.
	 */
	protected static function format_price( float $amount ): string {
		return '<span class="bfmpwl-price-amount">' . esc_html( number_format_i18n( $amount, 2 ) ) . '</span>';
	}
}
