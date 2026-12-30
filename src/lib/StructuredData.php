<?php
/**
 * Outputs schema.org Review / AggregateRating JSON-LD
 *
 * @package SRR
 */

namespace SRR;

/**
 * Collects whichever reviews were displayed in the current request and emits JSON-LD for them.
 *
 * Note: per Google's "self-serving reviews" policy (since 2019), markup for your own business on your
 * own site will not produce star rich snippets in Google Search results. This is added for data
 * correctness and other consumers, not as a rich-snippet guarantee.
 */
class StructuredData {

	/**
	 * Reviews displayed during this request, keyed by comment ID to avoid duplicates.
	 *
	 * @var \WP_Comment[]
	 */
	private static $displayed_reviews = [];

	/**
	 * Register the hooks.
	 */
	public function init() {
		add_action( 'wp_footer', [ $this, 'output_json_ld' ] );
	}

	/**
	 * Register reviews that were rendered on the current page, so they can be included in the JSON-LD.
	 *
	 * @param \WP_Comment[] $reviews Reviews displayed.
	 */
	public static function register_displayed( $reviews ) {
		foreach ( $reviews as $review ) {
			self::$displayed_reviews[ $review->comment_ID ] = $review;
		}
	}

	/**
	 * Print the JSON-LD block, if any reviews were displayed on this request.
	 */
	public function output_json_ld() {
		if ( empty( self::$displayed_reviews ) ) {
			return;
		}

		$aggregate = $this->get_aggregate_rating();

		if ( ! $aggregate ) {
			return;
		}

		$data = [
			'@context'        => 'https://schema.org',
			'@type'           => 'Organization',
			'name'            => get_bloginfo( 'name' ),
			'url'             => home_url( '/' ),
			'aggregateRating' => [
				'@type'       => 'AggregateRating',
				'ratingValue' => $aggregate['average'],
				'reviewCount' => $aggregate['count'],
			],
			'review'          => array_values( array_map( [ $this, 'review_to_schema' ], self::$displayed_reviews ) ),
		];

		echo '<script type="application/ld+json" id="srr-structured-data">' . wp_json_encode( $data, JSON_HEX_TAG ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Build the schema.org Review node for one comment.
	 *
	 * @param \WP_Comment $review Review comment.
	 *
	 * @return array
	 */
	private function review_to_schema( $review ) {
		return [
			'@type'         => 'Review',
			'author'        => [
				'@type' => 'Person',
				'name'  => get_comment_author( $review ),
			],
			'datePublished' => get_comment_date( 'c', $review ),
			'reviewBody'    => get_comment_text( $review ),
			'reviewRating'  => [
				'@type'       => 'Rating',
				'ratingValue' => Helpers::get_rating( $review->comment_ID ),
				'bestRating'  => 5,
				'worstRating' => 1,
			],
		];
	}

	/**
	 * Compute the average rating and count across all approved reviews site-wide.
	 *
	 * @return array|null
	 */
	private function get_aggregate_rating() {
		$all_reviews = get_comments(
			[
				'type'   => SRR_COMMENT_TYPE,
				'status' => 'approve',
			]
		);

		if ( empty( $all_reviews ) ) {
			return null;
		}

		$ratings = array_filter( array_map( fn( $review ) => Helpers::get_rating( $review->comment_ID ), $all_reviews ) );

		if ( empty( $ratings ) ) {
			return null;
		}

		return [
			'average' => round( array_sum( $ratings ) / count( $ratings ), 1 ),
			'count'   => count( $ratings ),
		];
	}
}
