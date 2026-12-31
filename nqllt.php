<?php
/**
 * Plugin Name: NExT Query Loop Link Target
 * Description: クエリーループブロックにリンクを target="_blank" で開くコントロールを追加します。
 * Version:     1.0.2
 * Author:      NExT-Season
 * Author URI: https://next-season.net
 * License:     GPL-2.0-or-later
 * Text Domain: nqllt
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP:      7.4
 *
 * @package NExT_Query_Loop_Link_Target
 */

defined( 'ABSPATH' ) || exit;

/**
 * エディター用スクリプトを登録する。
 */
function nqllt_register_scripts() {
	$asset_file = plugin_dir_path( __FILE__ ) . 'build/index.asset.php';

	if ( ! file_exists( $asset_file ) ) {
		return;
	}

	$asset = require $asset_file;

	wp_register_script(
		'nqllt-editor',
		plugin_dir_url( __FILE__ ) . 'build/index.js',
		$asset['dependencies'],
		$asset['version'],
		true
	);

	wp_set_script_translations( 'nqllt-editor', 'nqllt' );
}
add_action( 'init', 'nqllt_register_scripts' );

/**
 * エディター用スクリプトをエンキューする。
 */
function nqllt_enqueue_editor_scripts() {
	wp_enqueue_script( 'nqllt-editor' );
}
add_action( 'enqueue_block_editor_assets', 'nqllt_enqueue_editor_scripts' );

/**
 * クエリーループブロックのレンダリング時に、
 * nqlltOpenInNewTab 属性が true の場合、すべてのリンクに
 * target="_blank" を付与し、rel 属性がなければ rel="noopener noreferrer" を付与する。
 *
 * 属性の書き換えは WP_HTML_Tag_Processor で行う。正規表現で HTML を書き換えると、
 * 属性値の中にある文字列を属性と誤認して引用符の対応を崩し、投稿者が書いた
 * 属性値の中身を新しい属性（onmouseover など）に変えてしまうことがあるため。
 *
 * @param string   $block_content レンダリング済み HTML.
 * @param array    $block         ブロックデータ.
 * @param WP_Block $instance      ブロックインスタンス.
 * @return string 加工済み HTML.
 */
function nqllt_render_query_block( $block_content, $block, $instance ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	if ( ( $block['attrs']['nqlltOpenInNewTab'] ?? false ) !== true ) {
		return $block_content;
	}

	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor( $block_content );

	while ( $processor->next_tag( 'A' ) ) {
		// 既存の target 属性（core/post-title の target="_self" など）も _blank に置換する.
		$processor->set_attribute( 'target', '_blank' );

		// rel がない場合は noopener noreferrer を追加する（reverse tabnabbing 対策）.
		if ( null === $processor->get_attribute( 'rel' ) ) {
			$processor->set_attribute( 'rel', 'noopener noreferrer' );
		}
	}

	return $processor->get_updated_html();
}
add_filter( 'render_block_core/query', 'nqllt_render_query_block', 10, 3 );
