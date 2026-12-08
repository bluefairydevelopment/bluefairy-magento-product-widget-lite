<?php
/**
 * Server-side render for the bfmpwl/product-widget block.
 *
 * @package BlueFairy\MagentoProductWidgetLite
 *
 * @var array<string, mixed> $attributes
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

echo wp_kses_post( \BlueFairy\MagentoProductWidgetLite\Plugin::instance()->render_block( $attributes ) );
