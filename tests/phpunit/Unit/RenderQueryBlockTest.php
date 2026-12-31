<?php
/**
 * Unit tests for nqllt_render_query_block().
 */

namespace NExT\QueryLoopLinkTarget\Tests\Unit;

use Yoast\WPTestUtils\BrainMonkey\TestCase;

/**
 * Tests for nqllt_render_query_block().
 */
class RenderQueryBlockTest extends TestCase {
	/**
	 * nqlltOpenInNewTab が false の場合はコンテンツをそのまま返す.
	 */
	public function test_returns_content_unchanged_when_attr_is_false(): void {
		require_once dirname( __DIR__, 3 ) . '/nqllt.php';

		$html  = '<a href="/page">リンク</a>';
		$block = array( 'attrs' => array( 'nqlltOpenInNewTab' => false ) );

		$result = nqllt_render_query_block( $html, $block, null );

		$this->assertSame( $html, $result );
	}
}
