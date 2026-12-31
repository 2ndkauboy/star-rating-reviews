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
		add_action( 'init', [ $this, 'register_category_ratings_meta' ] );
		add_action( 'init', [ $this, 'register_provenexpert_raw_row_meta' ] );
		add_action( 'init', [ $this, 'register_google_review_url_meta' ] );
		add_filter( 'preprocess_comment', [ $this, 'preprocess_comment' ] );
		add_filter( 'pre_comment_approved', [ $this, 'force_pending' ], 10, 2 );
		add_action( 'comment_post', [ $this, 'save_rating' ], 10, 3 );
	}

	/**
	 * Register the `rating` comment meta field.
	 *
	 * For ProvenExpert imports, `rating` is always taken as-is from the CSV's `Gesamtbewertung`
	 * column and never (re)computed from `category_ratings` — it is NOT reliably the average of the
	 * parent-category scores. See bin/import-provenexpert-reviews.php for the data behind that.
	 */
	public function register_rating_meta() {
		register_meta(
			'comment',
			'rating',
			[
				'type'              => 'number',
				'description'       => __( 'Star rating (1-5) given with a review. Whole numbers for reviews submitted on the site, possibly fractional for imported reviews (e.g. a platform\'s overall score).', 'star-rating-reviews' ),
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
	 * Register the `category_ratings` comment meta field.
	 */
	public function register_category_ratings_meta() {
		register_meta(
			'comment',
			'category_ratings',
			[
				'type'              => 'array',
				'description'       => __( 'Per-category star ratings, e.g. imported from a review platform.', 'star-rating-reviews' ),
				'single'            => true,
				'sanitize_callback' => [ self::class, 'sanitize_category_ratings' ],
				'show_in_rest'      => false,
			]
		);
	}

	/**
	 * Register the `provenexpert_raw_row` comment meta field: the whole original CSV row, keyed by
	 * column name (see ProvenExpertCsv::get_header()), stored as-is for reviews imported from
	 * ProvenExpert. This lets `rating` and `category_ratings` be re-derived later without needing
	 * the original CSV export file again (see bin/verify-provenexpert-imports.php).
	 */
	public function register_provenexpert_raw_row_meta() {
		register_meta(
			'comment',
			'provenexpert_raw_row',
			[
				'type'              => 'array',
				'description'       => __( 'The original ProvenExpert CSV row a review was imported from, keyed by column name.', 'star-rating-reviews' ),
				'single'            => true,
				'sanitize_callback' => [ self::class, 'sanitize_provenexpert_raw_row' ],
				'show_in_rest'      => false,
			]
		);
	}

	/**
	 * Register the `google_review_url` comment meta field: the `maps.app.goo.gl` share link for a
	 * review imported from Google Reviews (obtained via the "Share review" action on Google Maps).
	 * Only reviews that have text get such a link from Google in the first place; a star-only review
	 * has no `google_review_url`.
	 */
	public function register_google_review_url_meta() {
		register_meta(
			'comment',
			'google_review_url',
			[
				'type'              => 'string',
				'description'       => __( 'The maps.app.goo.gl share link for a review imported from Google Reviews.', 'star-rating-reviews' ),
				'single'            => true,
				'sanitize_callback' => 'esc_url_raw',
				'show_in_rest'      => false,
			]
		);
	}

	/**
	 * Make sure a `provenexpert_raw_row` value is a flat array of strings.
	 *
	 * @param mixed $row Raw `[ column => value ]` map.
	 *
	 * @return array
	 */
	public static function sanitize_provenexpert_raw_row( $row ) {
		if ( ! is_array( $row ) ) {
			return [];
		}

		$sanitized = [];

		foreach ( $row as $column => $value ) {
			$sanitized[ sanitize_text_field( $column ) ] = is_scalar( $value ) ? (string) $value : '';
		}

		return $sanitized;
	}

	/**
	 * Clamp a set of category ratings to the 0-5 range.
	 *
	 * @param mixed $ratings Raw `[ category => [ 'score' => float, 'sub' => [ subcategory => float ] ] ]` map.
	 *                       Also accepts the older flat `[ category => float ]` shape for backward compatibility.
	 *
	 * @return array
	 */
	public static function sanitize_category_ratings( $ratings ) {
		if ( ! is_array( $ratings ) ) {
			return [];
		}

		$sanitized = [];

		foreach ( $ratings as $category => $data ) {
			$category = sanitize_text_field( $category );

			if ( ! is_array( $data ) ) {
				$sanitized[ $category ] = [
					'score' => max( 0, min( 5, (float) $data ) ),
					'sub'   => [],
				];
				continue;
			}

			$sub = [];

			if ( isset( $data['sub'] ) && is_array( $data['sub'] ) ) {
				foreach ( $data['sub'] as $sub_category => $sub_score ) {
					$sub[ sanitize_text_field( $sub_category ) ] = max( 0, min( 5, (float) $sub_score ) );
				}
			}

			$sanitized[ $category ] = [
				'score' => isset( $data['score'] ) ? max( 0, min( 5, (float) $data['score'] ) ) : 0.0,
				'sub'   => $sub,
			];
		}

		return $sanitized;
	}

	/**
	 * Clamp a rating value to the 1-5 range.
	 *
	 * @param mixed $rating Raw rating value.
	 *
	 * @return float
	 */
	public static function sanitize_rating( $rating ) {
		return round( max( 1.0, min( 5.0, (float) $rating ) ), 2 );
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
