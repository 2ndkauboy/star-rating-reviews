<?php
/**
 * Registers the srr/recent-reviews and srr/rating-summary blocks
 *
 * @package SRR
 */

namespace SRR;

/**
 * Registers the blocks as server-side rendered equivalents of the [srr_recent_reviews] and
 * [srr_rating_summary] shortcodes, so they can be inserted directly in the block editor.
 */
class Blocks {

	/**
	 * Register the hooks.
	 */
	public function init() {
		add_action( 'init', [ $this, 'register' ] );
	}

	/**
	 * Register the editor script and the block types.
	 */
	public function register() {
		wp_register_script(
			'srr-blocks-editor',
			SRR_URL . 'assets/js/blocks.js',
			[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ],
			SRR_VERSION,
			true
		);

		wp_set_script_translations( 'srr-blocks-editor', 'star-rating-reviews', dirname( plugin_basename( SRR_FILE ) ) . '/languages' );

		register_block_type( SRR_PATH . 'blocks/recent-reviews' );
		register_block_type( SRR_PATH . 'blocks/rating-summary' );
	}
}
