<?php
declare(strict_types=1);

namespace BlueFairy\MagentoProductWidgetLite\Tests\Unit;

use BlueFairy\MagentoProductWidgetLite\Magento_Client;
use BlueFairy\MagentoProductWidgetLite\Store_Registry;
use BlueFairy\MagentoProductWidgetLite\Tests\TestCase;
use WP_Error;

final class MagentoClientTest extends TestCase {

	private function store_with_response( array $response ): array {
		$registry = new Store_Registry();
		$id       = $registry->save( '', 'Main', 'https://shop.example', 'token-123', true );
		$GLOBALS['bfmpwl_http_handler'] = static fn (): array => $response;
		return [ $registry, $id ];
	}

	public function test_get_product_by_sku_returns_a_normalised_product(): void {
		[ $registry, $id ] = $this->store_with_response(
			[
				'response' => [ 'code' => 200 ],
				'body'     => json_encode(
					[
						'sku'                    => 'WIDGET-1',
						'name'                   => 'Widget One',
						'price'                  => 19.99,
						'status'                 => 1,
						'media_gallery_entries'  => [ [ 'file' => '/w/i/widget-1.jpg' ] ],
					]
				),
			]
		);

		$client  = new Magento_Client();
		$product = $client->get_product_by_sku( $registry, $id, 'WIDGET-1' );

		$this->assertIsArray( $product );
		$this->assertSame( 'WIDGET-1', $product['sku'] );
		$this->assertSame( 'Widget One', $product['name'] );
		$this->assertSame( 19.99, $product['price'] );
		$this->assertTrue( $product['in_stock'] );
		$this->assertStringContainsString( 'widget-1.jpg', $product['image_url'] );
	}

	/**
	 * `status` is Magento's enabled/disabled flag, not stock. A product with
	 * status=1 (enabled) but is_in_stock=false must show as out of stock,
	 * not fall back to reading status as if it were stock data.
	 */
	public function test_an_enabled_but_out_of_stock_product_is_not_reported_in_stock(): void {
		[ $registry, $id ] = $this->store_with_response(
			[
				'response' => [ 'code' => 200 ],
				'body'     => json_encode(
					[
						'sku'                   => 'WIDGET-1',
						'name'                  => 'Widget One',
						'price'                 => 19.99,
						'status'                => 1,
						'extension_attributes'  => [ 'stock_item' => [ 'is_in_stock' => false ] ],
					]
				),
			]
		);

		$client  = new Magento_Client();
		$product = $client->get_product_by_sku( $registry, $id, 'WIDGET-1' );

		$this->assertFalse( $product['in_stock'] );
	}

	/**
	 * Picks the lowest-position, non-disabled gallery entry rather than
	 * whichever entry Magento happened to list first.
	 */
	public function test_image_selection_skips_disabled_and_higher_position_entries(): void {
		[ $registry, $id ] = $this->store_with_response(
			[
				'response' => [ 'code' => 200 ],
				'body'     => json_encode(
					[
						'sku'                   => 'WIDGET-1',
						'name'                  => 'Widget One',
						'price'                 => 19.99,
						'media_gallery_entries' => [
							[ 'file' => '/d/i/disabled.jpg', 'position' => 0, 'disabled' => true ],
							[ 'file' => '/l/a/later.jpg', 'position' => 2 ],
							[ 'file' => '/m/a/main.jpg', 'position' => 1 ],
						],
					]
				),
			]
		);

		$client  = new Magento_Client();
		$product = $client->get_product_by_sku( $registry, $id, 'WIDGET-1' );

		$this->assertStringContainsString( 'main.jpg', $product['image_url'] );
	}

	/**
	 * The response a broken client would silently turn into an empty array:
	 * confirms a 404 surfaces as a WP_Error instead, never a bare [].
	 */
	public function test_a_404_surfaces_as_a_visible_error_not_an_empty_result(): void {
		[ $registry, $id ] = $this->store_with_response(
			[
				'response' => [ 'code' => 404 ],
				'body'     => json_encode( [ 'message' => 'Requested product doesn\'t exist' ] ),
			]
		);

		$client = new Magento_Client();
		$result = $client->get_product_by_sku( $registry, $id, 'NO-SUCH-SKU' );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertStringContainsString( "doesn't exist", $result->get_error_message() );
	}

	public function test_a_malformed_json_body_surfaces_as_a_visible_error(): void {
		[ $registry, $id ] = $this->store_with_response(
			[
				'response' => [ 'code' => 200 ],
				'body'     => 'this is not json',
			]
		);

		$client = new Magento_Client();
		$result = $client->get_product_by_sku( $registry, $id, 'WIDGET-1' );

		$this->assertInstanceOf( WP_Error::class, $result );
	}

	public function test_an_unconfigured_store_is_an_error_before_any_request(): void {
		$registry = new Store_Registry();
		$client   = new Magento_Client();

		$result = $client->get_product_by_sku( $registry, 'unknown-store', 'WIDGET-1' );

		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'bfmpwl_unknown_store', $result->get_error_code() );
	}
}
