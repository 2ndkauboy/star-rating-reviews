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
	 * @return float 0 if no rating is set. Whole for reviews submitted on the site, possibly
	 *               fractional for imported reviews (e.g. a platform's overall score).
	 */
	public static function get_rating( $comment_id ) {
		$rating = get_comment_meta( $comment_id, 'rating', true );

		return '' !== $rating ? (float) $rating : 0.0;
	}

	/**
	 * Render a row of 5 stars (filled/half-filled/empty) for a (possibly fractional) rating.
	 *
	 * @param float $rating Rating, 0-5. Rounded to the nearest half star.
	 *
	 * @return string
	 */
	public static function render_stars( $rating ) {
		$rounded  = round( $rating * 2 ) / 2;
		$filled   = (int) floor( $rounded );
		$has_half = ( $rounded - $filled ) >= 0.5;
		$empty    = 5 - $filled - ( $has_half ? 1 : 0 );

		return str_repeat( '<span class="srr-star srr-star--filled" aria-hidden="true">★</span>', $filled )
			. ( $has_half ? '<span class="srr-star srr-star--half" aria-hidden="true">★</span>' : '' )
			. str_repeat( '<span class="srr-star srr-star--empty" aria-hidden="true">★</span>', $empty );
	}

	/**
	 * Show only the first ~N words of a block of paragraph-wrapped HTML, with the rest collapsed into
	 * a native `<details>`/`<summary>` "Show more" disclosure (no JS required) — the same word-count
	 * based truncation WordPress itself uses for post excerpts (`wp_trim_words()`), rather than
	 * cutting at a fixed number of paragraphs/lines, which wrapped too early for short lines.
	 *
	 * A paragraph that fits entirely within the visible word budget is kept as-is (so any links
	 * inside it keep working). Only the one paragraph where the cutoff actually falls is rebuilt from
	 * plain words (so it may lose inline formatting at that exact cut point), with an ellipsis added.
	 *
	 * @param string $html          HTML already wrapped in `<p>` tags (e.g. via `wpautop()`).
	 * @param int    $visible_words Number of leading words to always show.
	 *
	 * @return string
	 */
	public static function make_expandable( $html, $visible_words = 30 ) {
		preg_match_all( '/<p[^>]*>.*?<\/p>/s', $html, $matches );
		$paragraphs = $matches[0];

		if ( ! $paragraphs ) {
			return $html;
		}

		$visible     = [];
		$hidden      = [];
		$words_shown = 0;
		$split_done  = false;

		foreach ( $paragraphs as $paragraph ) {
			if ( $split_done ) {
				$hidden[] = $paragraph;
				continue;
			}

			$plain_text = wp_strip_all_tags( preg_replace( '/<br\s*\/?>/i', ' ', $paragraph ) );
			$words      = preg_split( '/\s+/', trim( $plain_text ), -1, PREG_SPLIT_NO_EMPTY );

			$remaining_slots = $visible_words - $words_shown;

			if ( count( $words ) <= $remaining_slots ) {
				$visible[]    = $paragraph;
				$words_shown += count( $words );
				continue;
			}

			$visible_words_in_p = array_slice( $words, 0, max( 0, $remaining_slots ) );
			$hidden_words_in_p  = array_slice( $words, max( 0, $remaining_slots ) );

			if ( $visible_words_in_p ) {
				$visible[] = '<p>' . implode( ' ', $visible_words_in_p ) . '&hellip;</p>';
			}
			if ( $hidden_words_in_p ) {
				$hidden[] = '<p>' . implode( ' ', $hidden_words_in_p ) . '</p>';
			}

			$split_done = true;
		}

		if ( ! $hidden ) {
			return $html;
		}

		return implode( '', $visible )
			. '<details class="srr-show-more"><summary>' . esc_html__( 'Show more', 'star-rating-reviews' ) . '</summary>'
			. implode( '', $hidden )
			. '</details>';
	}
}
