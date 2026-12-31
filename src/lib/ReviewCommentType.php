<?php
/**
 * Registers the review comment type and its rating meta
 *
 * @package SRR
 */

namespace SRR;

/**
 * Turns comments submitted on the Reviews page into a dedicated, always-moderated comment type with a star rating.
 */
class ReviewCommentType {

	/**
	 * Register the hooks.
	 */
	public function init() {
		add_action( 'init', [ $this, 'register_rating_meta' ] );
		add_action( 'init', [ $this, 'register_source_meta' ] );
		add_filter( 'preprocess_comment', [ $this, 'preprocess_comment' ] );
		add_filter( 'pre_comment_approved', [ $this, 'force_pending' ], 10, 2 );
		add_action( 'comment_post', [ $this, 'save_rating' ], 10, 3 );
	}

	/**
	 * Register the `rating` comment meta field.
	 */
	public function register_rating_meta() {
		register_meta(
			'comment',
			'rating',
			[
				'type'              => 'integer',
				'description'       => __( 'Star rating (1-5) given with a review.', 'star-rating-reviews' ),
				'single'            => true,
				'sanitize_callback' => [ self::class, 'sanitize_rating' ],
				'show_in_rest'      => false,
			]
		);
	}

	/**
	 * Register the `source` comment meta field.
	 */
	public function register_source_meta() {
		register_meta(
			'comment',
			'source',
			[
				'type'              => 'string',
				'description'       => __( 'Where a review came from, e.g. "site" or "google_reviews".', 'star-rating-reviews' ),
				'single'            => true,
				'sanitize_callback' => 'sanitize_key',
				'show_in_rest'      => false,
			]
		);
	}

	/**
	 * Clamp a rating value to the 1-5 range.
	 *
	 * @param mixed $rating Raw rating value.
	 *
	 * @return int
	 */
	public static function sanitize_rating( $rating ) {
		return max( 1, min( 5, (int) $rating ) );
	}

	/**
	 * Mark comments submitted on the Reviews page as reviews, and validate the required rating.
	 *
	 * @param array $commentdata Comment data about to be saved.
	 *
	 * @return array
	 */
	public function preprocess_comment( $commentdata ) {
		$reviews_page_id = Helpers::get_reviews_page_id();

		if ( ! $reviews_page_id || (int) $commentdata['comment_post_ID'] !== $reviews_page_id ) {
			return $commentdata;
		}

		$commentdata['comment_type'] = SRR_COMMENT_TYPE;

		$rating = isset( $_POST['rating'] ) ? (int) $_POST['rating'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $rating < 1 || $rating > 5 ) {
			wp_die(
				esc_html__( 'Please choose a star rating between 1 and 5 for your review.', 'star-rating-reviews' ),
				esc_html__( 'Comment Submission Failure', 'star-rating-reviews' ),
				[ 'response' => 403, 'back_link' => true ]
			);
		}

		return $commentdata;
	}

	/**
	 * Always put reviews into the moderation queue, regardless of the site's comment-approval settings.
	 *
	 * @param int|string $approved    The approval status.
	 * @param array      $commentdata Comment data.
	 *
	 * @return int|string
	 */
	public function force_pending( $approved, $commentdata ) {
		if ( isset( $commentdata['comment_type'] ) && SRR_COMMENT_TYPE === $commentdata['comment_type'] ) {
			return 0;
		}

		return $approved;
	}

	/**
	 * Save the submitted rating as comment meta.
	 *
	 * @param int        $comment_id       Comment ID.
	 * @param int|string $comment_approved Approval status.
	 * @param array      $commentdata      Comment data.
	 */
	public function save_rating( $comment_id, $comment_approved, $commentdata ) {
		if ( ! isset( $commentdata['comment_type'] ) || SRR_COMMENT_TYPE !== $commentdata['comment_type'] ) {
			return;
		}

		$rating = isset( $_POST['rating'] ) ? (int) $_POST['rating'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		update_comment_meta( $comment_id, 'rating', self::sanitize_rating( $rating ) );
		update_comment_meta( $comment_id, 'source', 'site' );
	}
}
