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

$rating         = Helpers::get_rating( $review->comment_ID );
$rating_rounded = (int) round( $rating );
$review_text    = trim( get_comment_text( $review ) );
?>
<div class="srr-review" itemscope itemtype="https://schema.org/Review">
	<cite class="srr-review__author" itemprop="author" itemscope itemtype="https://schema.org/Person">
		<span itemprop="name"><?php echo esc_html( get_comment_author( $review ) ); ?></span>
	</cite>

	<time class="srr-review__date" itemprop="datePublished" datetime="<?php echo esc_attr( get_comment_date( 'c', $review ) ); ?>">
		<?php echo esc_html( get_comment_date( get_option( 'date_format' ), $review ) ); ?>
	</time>

	<div class="srr-review__rating" aria-label="<?php echo esc_attr( sprintf(
		/* translators: %d: number of stars, 1-5. */
		_n( '%d out of 5 stars', '%d out of 5 stars', $rating_rounded, 'star-rating-reviews' ),
		$rating_rounded
	) ); ?>">
		<?php echo Helpers::render_stars( $rating ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>

	<meta itemprop="reviewRating" content="<?php echo esc_attr( $rating ); ?>" />

	<?php if ( '' !== $review_text ) : ?>
		<blockquote class="srr-review__text" itemprop="reviewBody">
			<?php echo Helpers::make_expandable( wp_kses_post( wpautop( $review_text ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</blockquote>
	<?php endif; ?>

	<?php
	$srr_replies = get_comments(
		[
			'parent' => $review->comment_ID,
			'status' => 'approve',
			'order'  => 'ASC',
		]
	);
	?>
	<?php foreach ( $srr_replies as $srr_reply ) : ?>
		<div class="srr-review__reply">
			<cite class="srr-review__reply-author"><?php echo esc_html( get_comment_author( $srr_reply ) ); ?></cite>
			<blockquote class="srr-review__reply-text">
				<?php echo Helpers::make_expandable( wp_kses_post( wpautop( get_comment_text( $srr_reply ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</blockquote>
		</div>
	<?php endforeach; ?>
</div>
