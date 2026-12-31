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
$source         = get_comment_meta( $review->comment_ID, 'source', true );
$source_labels  = Helpers::get_source_labels();
$source_url     = Helpers::get_review_source_url( $review->comment_ID );
?>
<div class="srr-review" itemscope itemtype="https://schema.org/Review">
	<div class="srr-review__row">
		<div class="srr-review__rating" aria-label="<?php echo esc_attr( sprintf(
			/* translators: %d: number of stars, 1-5. */
			_n( '%d out of 5 stars', '%d out of 5 stars', $rating_rounded, 'star-rating-reviews' ),
			$rating_rounded
		) ); ?>">
			<?php echo Helpers::render_stars( $rating ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>

		<cite class="srr-review__author" itemprop="author" itemscope itemtype="https://schema.org/Person">
			<span itemprop="name"><?php echo esc_html( get_comment_author( $review ) ); ?></span>
		</cite>

		<time class="srr-review__date" itemprop="datePublished" datetime="<?php echo esc_attr( get_comment_date( 'c', $review ) ); ?>">
			<?php echo esc_html( get_comment_date( get_option( 'date_format' ), $review ) ); ?>
		</time>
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

	<?php if ( $source && isset( $source_labels[ $source ] ) && 'site' !== $source ) : ?>
		<p class="srr-review__source">
			<?php
			$platform_label = $source_labels[ $source ];
			$platform_html  = esc_html( $platform_label );

			if ( $source_url ) {
				$aria_label = sprintf(
					/* translators: %1$s: reviewer name, %2$s: platform name, e.g. "Google Reviews". */
					__( 'Read the review from %1$s on %2$s', 'star-rating-reviews' ),
					get_comment_author( $review ),
					$platform_label
				);

				$platform_html = sprintf(
					'<a href="%1$s" target="_blank" rel="noopener noreferrer" aria-label="%2$s">%3$s</a>',
					esc_url( $source_url ),
					esc_attr( $aria_label ),
					$platform_html
				);
			}

			printf(
				/* translators: %s: platform name, possibly linked, e.g. "Google Reviews". */
				esc_html__( 'Review originally published on %s', 'star-rating-reviews' ),
				$platform_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			);
			?>
		</p>
	<?php endif; ?>
</div>
