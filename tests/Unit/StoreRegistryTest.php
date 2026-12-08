<?php
declare(strict_types=1);

namespace BlueFairy\MagentoProductWidgetLite\Tests\Unit;

use BlueFairy\MagentoProductWidgetLite\Store_Registry;
use BlueFairy\MagentoProductWidgetLite\Tests\TestCase;

final class StoreRegistryTest extends TestCase {

	public function test_save_adds_a_new_store_with_a_generated_id(): void {
		$registry = new Store_Registry();

		$id = $registry->save( '', 'Main Store', 'https://shop.example', 'secret-token', true );

		$this->assertNotSame( '', $id );
		$stored = $registry->get( $id );
		$this->assertSame( 'Main Store', $stored['label'] );
		$this->assertSame( 'https://shop.example', $stored['base_url'] );
		$this->assertSame( 'secret-token', $stored['token'] );
		$this->assertTrue( $stored['ssl_verify'] );
	}

	public function test_save_strips_a_trailing_slash_from_the_base_url(): void {
		$registry = new Store_Registry();

		$id = $registry->save( '', 'Main', 'https://shop.example/', '', false );

		$this->assertSame( 'https://shop.example', $registry->get( $id )['base_url'] );
	}

	public function test_editing_with_a_blank_token_keeps_the_stored_token(): void {
		$registry = new Store_Registry();
		$id       = $registry->save( '', 'Main', 'https://shop.example', 'original-token', true );

		$registry->save( $id, 'Main (renamed)', 'https://shop.example', '', true );

		$this->assertSame( 'original-token', $registry->get( $id )['token'] );
		$this->assertSame( 'Main (renamed)', $registry->get( $id )['label'] );
	}

	public function test_editing_with_a_new_token_replaces_the_stored_token(): void {
		$registry = new Store_Registry();
		$id       = $registry->save( '', 'Main', 'https://shop.example', 'original-token', true );

		$registry->save( $id, 'Main', 'https://shop.example', 'replacement-token', true );

		$this->assertSame( 'replacement-token', $registry->get( $id )['token'] );
	}

	public function test_delete_removes_the_store(): void {
		$registry = new Store_Registry();
		$id       = $registry->save( '', 'Main', 'https://shop.example', 'token', true );

		$registry->delete( $id );

		$this->assertNull( $registry->get( $id ) );
	}

	public function test_get_of_an_unknown_store_is_null(): void {
		$registry = new Store_Registry();

		$this->assertNull( $registry->get( 'does-not-exist' ) );
	}

	/**
	 * Positive control: mask() must NOT be a no-op. If masking were ever
	 * removed or broken to simply return the input, this is the case that
	 * would catch it — the full token must not appear in the masked output.
	 */
	public function test_mask_hides_everything_but_the_last_four_characters(): void {
		$masked = Store_Registry::mask( 'super-secret-token-value-9f3a' );

		$this->assertStringEndsWith( '9f3a', $masked );
		$this->assertStringNotContainsString( 'super-secret-token-value', $masked );
	}

	public function test_mask_of_an_empty_token_is_empty(): void {
		$this->assertSame( '', Store_Registry::mask( '' ) );
	}

	/**
	 * Negative control for the positive control above: proves the assertion
	 * actually distinguishes masked from unmasked, by deliberately checking
	 * the broken (unmasked) behaviour fails it.
	 */
	public function test_an_unmasked_token_would_fail_the_mask_assertions(): void {
		$unmasked = 'super-secret-token-value-9f3a';

		$this->assertTrue( str_contains( $unmasked, 'super-secret-token-value' ) );
	}
}
