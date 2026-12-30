<?php
/**
 * Shared helper functions
 *
 * @package SRR
 */

namespace SRR;

/**
 * Static helper methods shared across modules.
 */
class Helpers {

	/**
	 * Get the ID of the page using the Reviews page template, if any.
	 *
	 * @return int 0 if no page uses the template.
	 */
	public static function get_reviews_page_id() {
		static $page_id = null;

		if ( null !== $page_id ) {
			return $page_id;
		}

		$pages = get_posts(
			[
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'meta_key'       => '_wp_page_template',
				'meta_value'     => ReviewsPageTemplate::TEMPLATE_FILE,
				'posts_per_page' => 1,
				'fields'         => 'ids',
			]
		);

		$page_id = ! empty( $pages ) ? (int) $pages[0] : 0;

		return $page_id;
	}

	/**
	 * Whether the currently queried object is the Reviews page.
	 *
	 * @return bool
	 */
	public static function is_reviews_page() {
		return is_page_template( ReviewsPageTemplate::TEMPLATE_FILE );
	}

	/**
	 * Get an approved review's rating.
	 *
	 * @param int $comment_id Comment ID.
	 *
	 * @return int 0 if no rating is set.
	 */
	public static function get_rating( $comment_id ) {
		$rating = get_comment_meta( $comment_id, 'rating', true );

		return $rating ? (int) $rating : 0;
	}

	/**
	 * Render a row of 5 filled/empty stars for a (possibly fractional) rating.
	 *
	 * @param float $rating Rating, 0-5. A fractional value rounds to the nearest whole star.
	 *
	 * @return string
	 */
	public static function render_stars( $rating ) {
		$filled = (int) round( $rating );
		$markup = '';

		for ( $i = 1; $i <= 5; $i++ ) {
			$class  = $i <= $filled ? 'srr-star--filled' : 'srr-star--empty';
			$markup .= '<span class="srr-star ' . $class . '" aria-hidden="true">★</span>';
		}

		return $markup;
	}

	/**
	 * Show only the first paragraph(s) of a block of paragraph-wrapped HTML, with the rest collapsed
	 * into a native `<details>`/`<summary>` "Show more" disclosure (no JS required).
	 *
	 * @param string $html             HTML already wrapped in `<p>` tags (e.g. via `wpautop()`).
	 * @param int    $visible_paragraphs Number of leading paragraphs to always show.
	 *
	 * @return string
	 */
	public static function make_expandable( $html, $visible_paragraphs = 1 ) {
		preg_match_all( '/<p[^>]*>.*?<\/p>/s', $html, $matches );
		$paragraphs = $matches[0];

		if ( count( $paragraphs ) <= $visible_paragraphs ) {
			return $html;
		}

		$visible_html = implode( '', array_slice( $paragraphs, 0, $visible_paragraphs ) );
		$hidden_html  = implode( '', array_slice( $paragraphs, $visible_paragraphs ) );

		return $visible_html
			. '<details class="srr-show-more"><summary>' . esc_html__( 'Show more', 'star-rating-reviews' ) . '</summary>'
			. $hidden_html
			. '</details>';
	}
}
