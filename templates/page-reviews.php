<?php
/**
 * Template Name: Reviews
 * Description: Lists approved reviews and offers a form to submit a new one.
 *
 * @package SRR
 */

namespace SRR;

get_header(); ?>

<div id="primary" class="content-area">
	<main id="main" class="site-main">

	<?php while ( have_posts() ) : the_post(); ?>

		<?php get_template_part( 'content', 'page' ); ?>

		<?php
		$page_id = get_queried_object_id();
		$reviews = get_comments(
			[
				'post_id' => $page_id,
				'type'    => SRR_COMMENT_TYPE,
				'status'  => 'approve',
			]
		);
		?>

		<div id="comments" class="comments-area srr-reviews-area">

			<?php if ( ! empty( $reviews ) ) : ?>
				<?php
				StructuredData::register_displayed( $reviews );
				echo RatingSummary::render( $page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>

				<div class="srr-review-list">
					<?php foreach ( $reviews as $review ) : ?>
						<?php include SRR_PATH . 'templates/parts/review-item.php'; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( comments_open( $page_id ) ) : ?>
				<?php comment_form( [], $page_id ); ?>
			<?php else : ?>
				<p class="no-comments"><?php esc_html_e( 'Reviews are currently closed.', 'star-rating-reviews' ); ?></p>
			<?php endif; ?>

		</div><!-- #comments -->

	<?php endwhile; // End of the loop. ?>

	</main><!-- #main -->
</div><!-- #primary -->

<?php get_footer(); ?>
