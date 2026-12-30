<?php
/**
 * Renders the "N reviews, average rating, breakdown by star" summary.
 *
 * Expects a `$summary` array in scope, shaped like RatingSummary::compute()'s return value.
 *
 * @package SRR
 */

namespace SRR;

if ( ! isset( $summary ) || empty( $summary['count'] ) ) {
	return;
}
?>
<div class="srr-rating-summary" itemscope itemtype="https://schema.org/AggregateRating">
	<div class="srr-rating-summary__average">
		<span class="srr-rating-summary__average-value" itemprop="ratingValue"><?php echo esc_html( number_format_i18n( $summary['average'], 1 ) ); ?></span>
		<span class="srr-rating-summary__stars">
			<?php echo Helpers::render_stars( $summary['average'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</span>
		<span class="srr-rating-summary__count" itemprop="reviewCount">
			<?php
			printf(
				/* translators: %d: number of reviews. */
				esc_html( _n( '%d Review', '%d Reviews', $summary['count'], 'star-rating-reviews' ) ),
				(int) $summary['count']
			);
			?>
		</span>
	</div>

	<ul class="srr-rating-summary__breakdown">
		<?php foreach ( $summary['breakdown'] as $stars => $count ) : ?>
			<li class="srr-rating-summary__breakdown-row">
				<span class="srr-rating-summary__breakdown-label">
					<?php
					/* translators: %d: number of stars. */
					echo esc_html( sprintf( _n( '%d star', '%d stars', $stars, 'star-rating-reviews' ), $stars ) );
					?>
				</span>
				<span class="srr-rating-summary__breakdown-bar">
					<span class="srr-rating-summary__breakdown-bar-fill" style="width: <?php echo esc_attr( round( $count / $summary['count'] * 100 ) ); ?>%"></span>
				</span>
				<span class="srr-rating-summary__breakdown-count"><?php echo esc_html( $count ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
