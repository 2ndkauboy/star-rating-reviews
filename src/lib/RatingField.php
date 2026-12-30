<?php
/**
 * Adds the star-rating field to the comment form on the Reviews page
 *
 * @package SRR
 */

namespace SRR;

/**
 * Injects a required 1-5 star rating field into comment_form(), scoped to the Reviews page only.
 */
class RatingField {

	/**
	 * Register the hooks.
	 */
	public function init() {
		add_filter( 'comment_form_fields', [ $this, 'add_rating_field' ] );
		add_filter( 'comment_form_defaults', [ $this, 'form_defaults' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	/**
	 * Add the rating field right after the comment textarea field.
	 *
	 * @param array $fields Comment form fields.
	 *
	 * @return array
	 */
	public function add_rating_field( $fields ) {
		if ( ! Helpers::is_reviews_page() ) {
			return $fields;
		}

		$rating_field = '<p class="comment-form-rating">' .
			'<label for="rating">' . esc_html__( 'Your Rating', 'star-rating-reviews' ) . ' <span class="required">*</span></label>' .
			'<span class="srr-star-rating" role="radiogroup" aria-label="' . esc_attr__( 'Your Rating', 'star-rating-reviews' ) . '">';

		for ( $i = 5; $i >= 1; $i-- ) {
			$rating_field .= sprintf(
				'<input type="radio" name="rating" id="rating-%1$d" value="%1$d" required /><label for="rating-%1$d"><span class="screen-reader-text">%2$s</span></label>',
				$i,
				/* translators: %d: number of stars. */
				esc_html( sprintf( _n( '%d star', '%d stars', $i, 'star-rating-reviews' ), $i ) )
			);
		}

		$rating_field .= '</span></p>';

		// Insert right before the comment textarea, so the required rating is answered first.
		$fields = $this->insert_before( $fields, 'comment', 'rating', $rating_field );

		return $fields;
	}

	/**
	 * Insert a new field before an existing one in an ordered fields array.
	 *
	 * @param array  $fields     Existing fields.
	 * @param string $before_key Key to insert before.
	 * @param string $new_key    New field key.
	 * @param string $new_value  New field markup.
	 *
	 * @return array
	 */
	private function insert_before( $fields, $before_key, $new_key, $new_value ) {
		$position = array_search( $before_key, array_keys( $fields ), true );

		if ( false === $position ) {
			$fields[ $new_key ] = $new_value;

			return $fields;
		}

		return array_slice( $fields, 0, $position, true ) +
			[ $new_key => $new_value ] +
			array_slice( $fields, $position, null, true );
	}

	/**
	 * Tailor the comment form's labels for the Reviews page.
	 *
	 * @param array $defaults Comment form defaults.
	 *
	 * @return array
	 */
	public function form_defaults( $defaults ) {
		if ( ! Helpers::is_reviews_page() ) {
			return $defaults;
		}

		$defaults['title_reply']         = __( 'Leave a Review', 'star-rating-reviews' );
		$defaults['label_submit']        = __( 'Submit Review', 'star-rating-reviews' );
		$defaults['comment_field']       = '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'Your Review', 'star-rating-reviews' ) . ' <span class="required">*</span></label><textarea id="comment" name="comment" cols="45" rows="8" maxlength="65525" required></textarea></p>';
		$defaults['comment_notes_after'] = '<p class="comment-notes">' . esc_html__( 'Your review will be checked before it is published.', 'star-rating-reviews' ) . '</p>';

		return $defaults;
	}

	/**
	 * Enqueue the star-rating styles everywhere (reviews and the summary can be shown via shortcode on any
	 * page), and the rating-input script only on the Reviews page, where the submission form lives.
	 */
	public function enqueue_assets() {
		wp_enqueue_style( 'srr-star-rating', SRR_URL . 'assets/css/star-rating.css', [], SRR_VERSION );

		if ( Helpers::is_reviews_page() ) {
			wp_enqueue_script( 'srr-star-rating', SRR_URL . 'assets/js/star-rating.js', [], SRR_VERSION, true );
		}
	}
}
