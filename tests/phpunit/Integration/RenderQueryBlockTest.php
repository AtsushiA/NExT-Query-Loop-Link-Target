<?php
/**
 * Integration tests for nqllt_render_query_block().
 *
 * WP_HTML_Tag_Processor を使うため、WordPress を読み込んだ環境で実行する.
 */

namespace NExT\QueryLoopLinkTarget\Tests\Integration;

use WP_UnitTestCase;

/**
 * Tests for nqllt_render_query_block() link rewriting.
 */
class RenderQueryBlockTest extends WP_UnitTestCase {
	/**
	 * nqlltOpenInNewTab が true の場合はリンクに target="_blank" を付与する.
	 */
	public function test_adds_target_blank_when_attr_is_true(): void {
		$html  = '<a href="/page">リンク</a>';
		$block = array( 'attrs' => array( 'nqlltOpenInNewTab' => true ) );

		$result = nqllt_render_query_block( $html, $block, null );

		$this->assertStringContainsString( 'target="_blank"', $result );
		$this->assertStringContainsString( 'rel="noopener noreferrer"', $result );
	}

	/**
	 * すでに target 属性があるリンクは target="_blank" に置換される.
	 */
	public function test_replaces_existing_target_attribute(): void {
		$html  = '<a href="/page" target="_self">リンク</a>';
		$block = array( 'attrs' => array( 'nqlltOpenInNewTab' => true ) );

		$result = nqllt_render_query_block( $html, $block, null );

		$this->assertStringContainsString( 'target="_blank"', $result );
		$this->assertStringNotContainsString( 'target="_self"', $result );
	}

	/**
	 * 既存の rel 属性は上書きしない.
	 */
	public function test_keeps_existing_rel_attribute(): void {
		$html  = '<a href="/page" rel="nofollow">リンク</a>';
		$block = array( 'attrs' => array( 'nqlltOpenInNewTab' => true ) );

		$result = nqllt_render_query_block( $html, $block, null );

		$this->assertStringContainsString( 'target="_blank"', $result );
		$this->assertStringContainsString( 'rel="nofollow"', $result );
		$this->assertStringNotContainsString( 'noopener noreferrer', $result );
	}

	/**
	 * 属性値の中にある "target=" を属性と誤認せず、新しい属性を生まない.
	 *
	 * WordPress 6.9 以前の kses は単一引用符の属性値をそのまま保存するため、
	 * unfiltered_html を持たない投稿者でもこの形の HTML を保存できる.
	 */
	public function test_does_not_turn_attribute_value_into_new_attribute(): void {
		$html  = '<a href="/page" title=\'x target="\' class="z\' onmouseover=alert(1) b=\'c\'">リンク</a>';
		$block = array( 'attrs' => array( 'nqlltOpenInNewTab' => true ) );

		$result = nqllt_render_query_block( $html, $block, null );

		$processor = new \WP_HTML_Tag_Processor( $result );
		$this->assertTrue( $processor->next_tag( 'A' ) );
		$this->assertNull( $processor->get_attribute( 'onmouseover' ) );
		$this->assertSame( 'x target="', $processor->get_attribute( 'title' ) );
		$this->assertSame( "z' onmouseover=alert(1) b='c'", $processor->get_attribute( 'class' ) );
		$this->assertSame( '_blank', $processor->get_attribute( 'target' ) );
		$this->assertSame( 'noopener noreferrer', $processor->get_attribute( 'rel' ) );
	}
}
