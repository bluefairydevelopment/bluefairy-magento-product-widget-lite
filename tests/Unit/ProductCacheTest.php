<?php
declare(strict_types=1);

namespace BlueFairy\MagentoProductWidgetLite\Tests\Unit;

use BlueFairy\MagentoProductWidgetLite\Product_Cache;
use BlueFairy\MagentoProductWidgetLite\Tests\TestCase;
use WP_Error;

final class ProductCacheTest extends TestCase {

	public function test_a_cache_miss_calls_the_fetcher_and_stores_the_result(): void {
		$cache = new Product_Cache();
		$calls = 0;

		$result = $cache->remember(
			'store-1',
			'sku',
			[ 'WIDGET-1' ],
			function () use ( &$calls ) {
				++$calls;
				return [ 'sku' => 'WIDGET-1' ];
			}
		);

		$this->assertSame( 1, $calls );
		$this->assertSame( [ 'sku' => 'WIDGET-1' ], $result );
	}

	/**
	 * Positive control: proves the cache is actually caching, not just
	 * passing every call straight through to the fetcher. Underlying data
	 * changes between the two calls; within the TTL window the SECOND call
	 * must still see the first answer, or this test fails.
	 */
	public function test_a_cache_hit_within_the_ttl_does_not_call_the_fetcher_again(): void {
		$cache = new Product_Cache();
		$calls = 0;
		$fetch = function () use ( &$calls ) {
			++$calls;
			return [ 'call_number' => $calls ];
		};

		$first  = $cache->remember( 'store-1', 'sku', [ 'WIDGET-1' ], $fetch );
		$second = $cache->remember( 'store-1', 'sku', [ 'WIDGET-1' ], $fetch );

		$this->assertSame( 1, $calls );
		$this->assertSame( $first, $second );
	}

	/**
	 * Companion to the test above: once the TTL has elapsed, the changed
	 * underlying data MUST reappear — confirms the cache expires rather than
	 * pinning a value forever.
	 */
	public function test_a_cache_entry_expires_after_its_ttl(): void {
		$cache = new Product_Cache();
		$calls = 0;
		$fetch = function () use ( &$calls ) {
			++$calls;
			return [ 'call_number' => $calls ];
		};

		$first = $cache->remember( 'store-1', 'sku', [ 'WIDGET-1' ], $fetch );

		// Advance the stub clock past the default 15-minute TTL.
		$GLOBALS['bfmpwl_now'] = static fn (): int => 1700000000 + 16 * 60;

		$second = $cache->remember( 'store-1', 'sku', [ 'WIDGET-1' ], $fetch );

		$this->assertSame( 2, $calls );
		$this->assertNotSame( $first, $second );
	}

	public function test_different_query_params_do_not_share_a_cache_entry(): void {
		$cache = new Product_Cache();
		$calls = 0;
		$fetch = function () use ( &$calls ) {
			++$calls;
			return [ 'call_number' => $calls ];
		};

		$cache->remember( 'store-1', 'sku', [ 'WIDGET-1' ], $fetch );
		$cache->remember( 'store-1', 'sku', [ 'WIDGET-2' ], $fetch );

		$this->assertSame( 2, $calls );
	}

	public function test_an_error_result_is_never_cached(): void {
		$cache = new Product_Cache();
		$calls = 0;
		$fetch = function () use ( &$calls ) {
			++$calls;
			return new WP_Error( 'bfmpwl_unreachable', 'down' );
		};

		$cache->remember( 'store-1', 'sku', [ 'WIDGET-1' ], $fetch );
		$cache->remember( 'store-1', 'sku', [ 'WIDGET-1' ], $fetch );

		$this->assertSame( 2, $calls );
	}

	public function test_the_bfmpwl_cache_ttl_filter_changes_the_ttl(): void {
		add_filter( 'bfmpwl_cache_ttl', static fn (): int => 5 );

		$cache = new Product_Cache();
		$calls = 0;
		$fetch = function () use ( &$calls ) {
			++$calls;
			return [ 'call_number' => $calls ];
		};

		$cache->remember( 'store-1', 'sku', [ 'WIDGET-1' ], $fetch );

		$GLOBALS['bfmpwl_now'] = static fn (): int => 1700000000 + 6;

		$cache->remember( 'store-1', 'sku', [ 'WIDGET-1' ], $fetch );

		$this->assertSame( 2, $calls );
	}
}
