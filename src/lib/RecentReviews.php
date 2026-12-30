<?php
/**
 * Renders the "last N approved reviews" teaser, as a shortcode and as a block
 *
 * @package SRR
 */

namespace SRR;

/**
 * Renders a "last N approved reviews" teaser, usable via a shortcode or the srr/recent-reviews block.
 */
class RecentReviews {

	/**
	 * Register the hooks.
	 */
	public function init() {
		add_shortcode( 'srr_recent_reviews', [ $this, 'render_shortcode' ] );
	}

	/**
	 * Render the "last N approved reviews" teaser markup.
	 *
	 * @param int $number Number of reviews to show.
	 *
	 * @return string
	 */
	public static function render( $number = 5 ) {
		$reviews = self::get_recent_reviews( $number );

		if ( empty( $reviews ) ) {
			return '';
		}

		StructuredData::register_displayed( $reviews );

		ob_start();
		?>
		<div class="srr-recent-reviews">
			<?php foreach ( $reviews as $review ) : ?>
				<?php include SRR_PATH . 'templates/parts/review-item.php'; ?>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render the [srr_recent_reviews number="5"] shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			[
				'number' => 5,
			],
			$atts,
			'srr_recent_reviews'
		);

		return self::render( (int) $atts['number'] );
	}

	/**
	 * Query the most recent approved reviews, site-wide.
	 *
	 * @param int $number Number of reviews to return.
	 *
	 * @return \WP_Comment[]
	 */
	public static function get_recent_reviews( $number = 5 ) {
		return get_comments(
			[
				'type'   => SRR_COMMENT_TYPE,
				'status' => 'approve',
				'number' => $number,
				'order'  => 'DESC',
			]
		);
	}
}
