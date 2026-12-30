<?php
/**
 * Admin convenience: a "Reviews" submenu and a rating column on the comments list table
 *
 * @package SRR
 */

namespace SRR;

/**
 * Makes reviews easy to find and moderate in wp-admin.
 */
class AdminColumns {

	/**
	 * Register the hooks.
	 */
	public function init() {
		add_action( 'admin_menu', [ $this, 'register_submenu' ] );
		add_filter( 'manage_edit-comments_columns', [ $this, 'add_rating_column' ] );
		add_action( 'manage_comments_custom_column', [ $this, 'render_rating_column' ], 10, 2 );
	}

	/**
	 * Add a "Reviews" entry under the Comments admin menu, pre-filtered to the review comment type.
	 */
	public function register_submenu() {
		add_submenu_page(
			'edit-comments.php',
			__( 'Reviews', 'star-rating-reviews' ),
			__( 'Reviews', 'star-rating-reviews' ),
			'moderate_comments',
			'edit-comments.php?comment_type=' . SRR_COMMENT_TYPE
		);
	}

	/**
	 * Add a "Rating" column to the comments list table.
	 *
	 * @param array $columns Existing columns.
	 *
	 * @return array
	 */
	public function add_rating_column( $columns ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['comment_type'] ) || SRR_COMMENT_TYPE !== $_GET['comment_type'] ) {
			return $columns;
		}

		$response = array_slice( $columns, 0, 1, true ) +
			[ 'srr_rating' => __( 'Rating', 'star-rating-reviews' ) ] +
			array_slice( $columns, 1, null, true );

		return $response;
	}

	/**
	 * Render the "Rating" column's content.
	 *
	 * @param string $column     Column name.
	 * @param int    $comment_id Comment ID.
	 */
	public function render_rating_column( $column, $comment_id ) {
		if ( 'srr_rating' !== $column ) {
			return;
		}

		$rating = Helpers::get_rating( $comment_id );

		echo esc_html( str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) );
	}
}
