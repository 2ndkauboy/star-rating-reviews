<?php
/**
 * Renders a single review.
 *
 * Expects a `\WP_Comment $review` variable in scope (set by the including code).
 *
 * @package SRR
 */

namespace SRR;

if ( ! isset( $review ) || ! ( $review instanceof \WP_Comment ) ) {
	return;
}

$rating = Helpers::get_rating( $review->comment_ID );
?>
<div class="srr-review" itemscope itemtype="https://schema.org/Review">
	<div class="srr-review__rating" aria-label="<?php echo esc_attr( sprintf(
		/* translators: %d: number of stars, 1-5. */
		_n( '%d out of 5 stars', '%d out of 5 stars', $rating, 'star-rating-reviews' ),
		$rating
	) ); ?>">
		<?php echo Helpers::render_stars( $rating ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>

	<blockquote class="srr-review__text" itemprop="reviewBody">
		<?php echo wp_kses_post( wpautop( get_comment_text( $review ) ) ); ?>
	</blockquote>

	<cite class="srr-review__author" itemprop="author" itemscope itemtype="https://schema.org/Person">
		<span itemprop="name"><?php echo esc_html( get_comment_author( $review ) ); ?></span>
	</cite>

	<time class="srr-review__date" itemprop="datePublished" datetime="<?php echo esc_attr( get_comment_date( 'c', $review ) ); ?>">
		<?php echo esc_html( get_comment_date( get_option( 'date_format' ), $review ) ); ?>
	</time>

	<meta itemprop="reviewRating" content="<?php echo esc_attr( $rating ); ?>" />
</div>
