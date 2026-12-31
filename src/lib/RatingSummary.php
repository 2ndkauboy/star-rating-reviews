<?php
/**
 * Computes and renders the "N reviews, average rating, breakdown by star" summary
 *
 * @package SRR
 */

namespace SRR;

/**
 * Summarizes a set of reviews (average rating, count, per-star breakdown).
 *
 * The computed summary is cached in a transient per scope (site-wide, or a specific post ID), since
 * computing it means querying every approved review. The cache is invalidated whenever a review is
 * added, deleted, or its status changes (approved/unapproved/spam/trash).
 */
class RatingSummary {

	/**
	 * Register the hooks.
	 */
	public function init() {
		add_shortcode( 'srr_rating_summary', [ $this, 'render_shortcode' ] );

		add_action( 'wp_insert_comment', [ $this, 'invalidate_on_insert' ], 10, 2 );
		add_action( 'deleted_comment', [ $this, 'invalidate_on_delete' ], 10, 2 );
		add_action( 'transition_comment_status', [ $this, 'invalidate_on_status_change' ], 10, 3 );
	}

	/**
	 * Get the cached summary for a scope, computing and caching it on a cache miss.
	 *
	 * @param int $post_id Post ID to scope the summary to, or 0 for site-wide.
	 *
	 * @return array See compute().
	 */
	public static function get_summary( $post_id = 0 ) {
		$cached = get_transient( self::cache_key( $post_id ) );

		if ( false !== $cached ) {
			return $cached;
		}

		$args = [
			'type'   => SRR_COMMENT_TYPE,
			'status' => 'approve',
		];

		if ( $post_id ) {
			$args['post_id'] = $post_id;
		}

		$summary = self::compute( get_comments( $args ) );

		set_transient( self::cache_key( $post_id ), $summary, DAY_IN_SECONDS );

		return $summary;
	}

	/**
	 * Compute the average rating, total count, and per-star breakdown for a set of reviews.
	 *
	 * @param \WP_Comment[] $reviews Reviews to summarize.
	 *
	 * @return array {
	 *     @type float $average   Average rating, rounded to 1 decimal. 0 if there are no ratings.
	 *     @type int   $count     Number of rated reviews.
	 *     @type int[] $breakdown Count of reviews per star value, keyed 5 down to 1.
	 * }
	 */
	public static function compute( $reviews ) {
		$breakdown = [ 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 ];
		$sum       = 0;
		$count     = 0;

		foreach ( $reviews as $review ) {
			$rating = Helpers::get_rating( $review->comment_ID );

			if ( $rating < 1 || $rating > 5 ) {
				continue;
			}

			$bucket = max( 1, min( 5, (int) round( $rating ) ) );

			++$breakdown[ $bucket ];
			$sum += $rating;
			++$count;
		}

		return [
			'average'   => $count ? round( $sum / $count, 1 ) : 0,
			'count'     => $count,
			'breakdown' => $breakdown,
		];
	}

	/**
	 * Render the rating summary markup for a scope.
	 *
	 * @param int $post_id Post ID to scope the summary to, or 0 for site-wide.
	 *
	 * @return string
	 */
	public static function render( $post_id = 0 ) {
		$summary = self::get_summary( $post_id );

		if ( ! $summary['count'] ) {
			return '';
		}

		ob_start();
		include SRR_PATH . 'templates/parts/rating-summary.php';

		return ob_get_clean();
	}

	/**
	 * Render the [srr_rating_summary] shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			[
				'post_id' => 0,
			],
			$atts,
			'srr_rating_summary'
		);

		return self::render( (int) $atts['post_id'] );
	}

	/**
	 * Invalidate the cache when a new review comment is inserted.
	 *
	 * @param int         $id      Comment ID.
	 * @param \WP_Comment $comment Comment object.
	 */
	public function invalidate_on_insert( $id, $comment ) {
		self::invalidate_for( $comment );
	}

	/**
	 * Invalidate the cache when a review comment is deleted.
	 *
	 * @param string      $comment_id Comment ID.
	 * @param \WP_Comment $comment    Comment object.
	 */
	public function invalidate_on_delete( $comment_id, $comment ) {
		self::invalidate_for( $comment );
	}

	/**
	 * Invalidate the cache when a review comment's status changes (approved/unapproved/spam/trash/...).
	 *
	 * @param string      $new_status New comment status.
	 * @param string      $old_status Old comment status.
	 * @param \WP_Comment $comment    Comment object.
	 */
	public function invalidate_on_status_change( $new_status, $old_status, $comment ) {
		if ( $new_status === $old_status ) {
			return;
		}

		self::invalidate_for( $comment );
	}

	/**
	 * Clear every cached summary scope that could be affected by a given review comment.
	 *
	 * Public so other code that changes a review's data (e.g. editing its rating in wp-admin)
	 * can invalidate the cache too, without needing to know the cache's internal key scheme.
	 *
	 * @param \WP_Comment $comment Comment object.
	 */
	public static function invalidate_for( $comment ) {
		if ( ! ( $comment instanceof \WP_Comment ) || SRR_COMMENT_TYPE !== $comment->comment_type ) {
			return;
		}

		self::clear_cache( 0 );
		self::clear_cache( (int) $comment->comment_post_ID );

		$reviews_page_id = Helpers::get_reviews_page_id();

		if ( $reviews_page_id && $reviews_page_id !== (int) $comment->comment_post_ID ) {
			self::clear_cache( $reviews_page_id );
		}
	}

	/**
	 * Delete the cached summary for a scope.
	 *
	 * @param int $post_id Post ID, or 0 for the site-wide scope.
	 */
	private static function clear_cache( $post_id ) {
		delete_transient( self::cache_key( $post_id ) );
	}

	/**
	 * Build the transient key for a scope.
	 *
	 * @param int $post_id Post ID, or 0 for the site-wide scope.
	 *
	 * @return string
	 */
	private static function cache_key( $post_id ) {
		return 'srr_rating_summary_' . (int) $post_id;
	}
}
