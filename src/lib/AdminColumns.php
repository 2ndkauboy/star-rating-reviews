<?php
/**
 * Admin convenience: a "Reviews" submenu, a rating column/edit field, and keeping reviews out of "All Comments"
 *
 * @package SRR
 */

namespace SRR;

/**
 * Makes reviews easy to find and moderate in wp-admin, and keeps them out of the way of regular comments.
 */
class AdminColumns {

	/**
	 * Register the hooks.
	 */
	public function init() {
		add_action( 'admin_menu', [ $this, 'register_submenu' ] );
		add_filter( 'manage_edit-comments_columns', [ $this, 'add_rating_column' ] );
		add_action( 'manage_comments_custom_column', [ $this, 'render_rating_column' ], 10, 2 );
		add_filter( 'manage_edit-comments_sortable_columns', [ $this, 'make_rating_column_sortable' ] );
		add_filter( 'manage_edit-comments_columns', [ $this, 'add_source_column' ] );
		add_action( 'manage_comments_custom_column', [ $this, 'render_source_column' ], 10, 2 );
		add_action( 'restrict_manage_comments', [ $this, 'render_rating_filter_dropdown' ] );
		add_action( 'pre_get_comments', [ $this, 'apply_rating_sort_and_filter' ] );
		add_filter( 'admin_comment_types_dropdown', [ $this, 'add_reviews_to_type_dropdown' ] );
		add_filter( 'submenu_file', [ $this, 'highlight_reviews_submenu' ] );

		add_filter( 'comments_clauses', [ $this, 'exclude_from_all_comments' ], 10, 2 );
		add_filter( 'wp_count_comments', [ $this, 'exclude_from_comment_counts' ], 10, 2 );

		add_action( 'add_meta_boxes_comment', [ $this, 'add_rating_meta_box' ] );
		add_action( 'edit_comment', [ $this, 'save_rating_meta_box' ] );

		add_action( 'admin_head-edit-comments.php', [ $this, 'print_column_widths' ] );
	}

	/**
	 * Keep column headers (e.g. the "Rating" column's sort arrows) from wrapping, and narrow the
	 * "Source" column, on the Reviews list.
	 */
	public function print_column_widths() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['comment_type'] ) || SRR_COMMENT_TYPE !== $_GET['comment_type'] ) {
			return;
		}
		?>
		<style>
			.wp-list-table.comments thead th { white-space: nowrap; }
			.column-srr_source { width: 10%; }
		</style>
		<?php
	}

	/**
	 * Add a "Reviews" entry under the Comments admin menu, pre-filtered to the review comment type.
	 */
	public function register_submenu() {
		add_submenu_page(
			'edit-comments.php',
			__( 'Reviews', 'star-rating-reviews' ),
			__( 'Reviews', 'star-rating-reviews' ),
			'moderate_comments',
			'edit-comments.php?comment_type=' . SRR_COMMENT_TYPE
		);
	}

	/**
	 * Add "Reviews" as a selectable option in the native "Filter by comment type" dropdown.
	 *
	 * Without this, that dropdown only ever offers "All comment types" or "Comments" (core hardcodes
	 * just those two), so submitting it from the Reviews view would silently reset `comment_type` to
	 * empty — wiping the filter that scopes the rating sort/filter and the "All Comments" exclusion.
	 *
	 * @param string[] $types Comment type labels, keyed by type slug.
	 *
	 * @return string[]
	 */
	public function add_reviews_to_type_dropdown( $types ) {
		$types[ SRR_COMMENT_TYPE ] = __( 'Reviews', 'star-rating-reviews' );

		return $types;
	}

	/**
	 * Add a "Rating" column to the comments list table.
	 *
	 * @param array $columns Existing columns.
	 *
	 * @return array
	 */
	public function add_rating_column( $columns ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['comment_type'] ) || SRR_COMMENT_TYPE !== $_GET['comment_type'] ) {
			return $columns;
		}

		// "In response to" is always the Reviews page here, so it's redundant on this screen.
		unset( $columns['response'] );

		$position = array_search( 'comment', array_keys( $columns ), true );
		$position = false === $position ? count( $columns ) : $position + 1;

		return array_slice( $columns, 0, $position, true ) +
			[ 'srr_rating' => __( 'Rating', 'star-rating-reviews' ) ] +
			array_slice( $columns, $position, null, true );
	}

	/**
	 * Render the "Rating" column's content.
	 *
	 * @param string $column     Column name.
	 * @param int    $comment_id Comment ID.
	 */
	public function render_rating_column( $column, $comment_id ) {
		if ( 'srr_rating' !== $column ) {
			return;
		}

		$rating = max( 0, min( 5, (int) round( Helpers::get_rating( $comment_id ) ) ) );

		echo esc_html( str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ) );
	}

	/**
	 * Register the "Rating" column as sortable (clicking its header toggles ascending/descending).
	 *
	 * @param array $columns Sortable columns, keyed by column name, valued by the orderby key passed
	 *                       back in the query string.
	 *
	 * @return array
	 */
	public function make_rating_column_sortable( $columns ) {
		$columns['srr_rating'] = 'srr_rating';

		return $columns;
	}

	/**
	 * Human-readable labels for known `source` meta values.
	 *
	 * @return string[]
	 */
	private static function get_source_labels() {
		return [
			'site'           => __( 'Website', 'star-rating-reviews' ),
			'google_reviews' => __( 'Google Reviews', 'star-rating-reviews' ),
			'provenexpert'   => __( 'ProvenExpert', 'star-rating-reviews' ),
		];
	}

	/**
	 * Add a "Source" column to the comments list table, right after "Rating".
	 *
	 * @param array $columns Existing columns.
	 *
	 * @return array
	 */
	public function add_source_column( $columns ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['comment_type'] ) || SRR_COMMENT_TYPE !== $_GET['comment_type'] ) {
			return $columns;
		}

		$position = array_search( 'srr_rating', array_keys( $columns ), true );
		$position = false === $position ? count( $columns ) : $position + 1;

		return array_slice( $columns, 0, $position, true ) +
			[ 'srr_source' => __( 'Source', 'star-rating-reviews' ) ] +
			array_slice( $columns, $position, null, true );
	}

	/**
	 * Render the "Source" column's content.
	 *
	 * @param string $column     Column name.
	 * @param int    $comment_id Comment ID.
	 */
	public function render_source_column( $column, $comment_id ) {
		if ( 'srr_source' !== $column ) {
			return;
		}

		$source = get_comment_meta( $comment_id, 'source', true );
		$labels = self::get_source_labels();

		echo esc_html( $labels[ $source ] ?? ( $source ?: '—' ) );
	}

	/**
	 * Render a "filter by rating" dropdown above the Reviews list, next to the comment-type dropdown.
	 */
	public function render_rating_filter_dropdown() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['comment_type'] ) || SRR_COMMENT_TYPE !== $_GET['comment_type'] ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$selected = isset( $_GET['srr_rating_filter'] ) ? (int) $_GET['srr_rating_filter'] : 0;
		?>
		<label for="srr_rating_filter" class="screen-reader-text"><?php esc_html_e( 'Filter by rating', 'star-rating-reviews' ); ?></label>
		<select name="srr_rating_filter" id="srr_rating_filter">
			<option value=""><?php esc_html_e( 'All ratings', 'star-rating-reviews' ); ?></option>
			<?php for ( $i = 5; $i >= 1; $i-- ) : ?>
				<option value="<?php echo esc_attr( $i ); ?>" <?php selected( $selected, $i ); ?>>
					<?php echo esc_html( str_repeat( '★', $i ) . str_repeat( '☆', 5 - $i ) ); ?>
				</option>
			<?php endfor; ?>
		</select>
		<?php
	}

	/**
	 * Apply the rating sort order and/or rating filter to the Reviews list query.
	 *
	 * @param \WP_Comment_Query $query The comment query, before it runs.
	 */
	public function apply_rating_sort_and_filter( $query ) {
		if ( SRR_COMMENT_TYPE !== ( $query->query_vars['type'] ?? '' ) ) {
			return;
		}

		if ( 'srr_rating' === ( $query->query_vars['orderby'] ?? '' ) ) {
			$query->query_vars['meta_key'] = 'rating'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$query->query_vars['orderby']  = 'meta_value_num';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['srr_rating_filter'] ) ) {
			$selected = (int) $_GET['srr_rating_filter']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			// Bucket by the nearest whole star, since an imported review's rating can be fractional
			// (e.g. a platform's overall score), and "Filter by rating" is meant to mean "~N stars".
			$query->query_vars['meta_key']     = 'rating'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$query->query_vars['meta_value']   = [ $selected - 0.5, $selected + 0.4999 ];
			$query->query_vars['meta_compare'] = 'BETWEEN';
			$query->query_vars['meta_type']    = 'DECIMAL(3,2)';
		}
	}

	/**
	 * Keep the "Reviews" submenu item highlighted (instead of "All Comments") while viewing the
	 * reviews list or editing a single review comment.
	 *
	 * @param string $submenu_file The current submenu file, as WordPress determined it.
	 *
	 * @return string
	 */
	public function highlight_reviews_submenu( $submenu_file ) {
		global $pagenow;

		$reviews_submenu_file = 'edit-comments.php?comment_type=' . SRR_COMMENT_TYPE;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'edit-comments.php' === $pagenow && isset( $_GET['comment_type'] ) && SRR_COMMENT_TYPE === $_GET['comment_type'] ) {
			return $reviews_submenu_file;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'comment.php' === $pagenow && isset( $_GET['c'] ) ) {
			$comment = get_comment( (int) $_GET['c'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			if ( $comment && SRR_COMMENT_TYPE === $comment->comment_type ) {
				return $reviews_submenu_file;
			}
		}

		return $submenu_file;
	}

	/**
	 * Exclude reviews from the default "All/Mine/Pending/Approved/Spam/Trash" views on the main
	 * Comments screen, so they only show up under the dedicated "Reviews" submenu. A request that
	 * explicitly asks for the review type (our own submenu link) is left untouched.
	 *
	 * @param string[]         $clauses SQL clauses for the comment query.
	 * @param \WP_Comment_Query $query   The comment query.
	 *
	 * @return string[]
	 */
	public function exclude_from_all_comments( $clauses, $query ) {
		if ( ! is_admin() || 'edit-comments' !== ( get_current_screen()?->id ?? '' ) ) {
			return $clauses;
		}

		if ( '' !== (string) $query->query_vars['type'] ) {
			return $clauses;
		}

		global $wpdb;

		$clauses['where'] .= $wpdb->prepare( " AND {$wpdb->comments}.comment_type != %s", SRR_COMMENT_TYPE );

		return $clauses;
	}

	/**
	 * Keep reviews out of the site-wide comment counts (the "All Comments" screen's status tabs, the
	 * admin bar bubble, and the "At a Glance" dashboard widget), consistent with excluding them from
	 * the comments list itself.
	 *
	 * @param array|object $counts  Count values, or an empty array to let core compute them.
	 * @param int          $post_id Post ID, or 0 for the whole site.
	 *
	 * @return array|object
	 */
	public function exclude_from_comment_counts( $counts, $post_id ) {
		if ( 0 !== $post_id ) {
			return $counts;
		}

		global $wpdb;

		$totals = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT comment_approved, COUNT(*) AS total FROM {$wpdb->comments} WHERE comment_type != %s GROUP BY comment_approved",
				SRR_COMMENT_TYPE
			),
			ARRAY_A
		);

		$stats = [
			'approved'            => 0,
			'awaiting_moderation' => 0,
			'spam'                => 0,
			'trash'               => 0,
			'post-trashed'        => 0,
		];

		$mapping = [
			'1'            => 'approved',
			'0'            => 'awaiting_moderation',
			'spam'         => 'spam',
			'trash'        => 'trash',
			'post-trashed' => 'post-trashed',
		];

		foreach ( $totals as $row ) {
			if ( isset( $mapping[ $row['comment_approved'] ] ) ) {
				$stats[ $mapping[ $row['comment_approved'] ] ] = (int) $row['total'];
			}
		}

		$stats['all']            = $stats['approved'] + $stats['awaiting_moderation'];
		$stats['total_comments']  = $stats['all'] + $stats['spam'];
		$stats['moderated']      = $stats['awaiting_moderation'];
		unset( $stats['awaiting_moderation'] );

		return (object) $stats;
	}

	/**
	 * Add a meta box for editing a review's star rating to the single-comment edit screen.
	 *
	 * @param \WP_Comment $comment Comment being edited.
	 */
	public function add_rating_meta_box( $comment ) {
		if ( SRR_COMMENT_TYPE !== $comment->comment_type ) {
			return;
		}

		add_meta_box(
			'srr-rating',
			__( 'Rating', 'star-rating-reviews' ),
			[ $this, 'render_rating_meta_box' ],
			'comment',
			'normal',
			'high'
		);
	}

	/**
	 * The category names used in imported ProvenExpert category ratings, in display order.
	 *
	 * @return string[]
	 */
	private static function get_category_rating_names() {
		return [
			'Quality',
			'Value',
			'Services',
			'Performance',
			'Methods',
			'External conditions',
			'Cost/Benefit',
		];
	}

	/**
	 * Whether this review's overall `rating` should be kept in sync with the average of its
	 * `category_ratings` scores.
	 *
	 * Checking all 77 rows of the 2026-12 ProvenExpert export, the overall rating only ever matched
	 * that average exactly for reviews from 2021 onwards (0 mismatches); reviews from 2016-2020
	 * deviate from it by up to 0.43, following some other, unreproducible formula. So only
	 * ProvenExpert reviews dated 2021 or later get their `rating` recomputed from categories here;
	 * older ProvenExpert reviews, and reviews from any other source, keep `rating` exactly as stored.
	 *
	 * @param \WP_Comment $comment Comment being edited.
	 * @param string      $source  The comment's `source` meta value.
	 *
	 * @return bool
	 */
	private static function rating_is_derived_from_categories( $comment, $source ) {
		if ( 'provenexpert' !== $source ) {
			return false;
		}

		return ( (int) substr( $comment->comment_date, 0, 4 ) ) >= 2021;
	}

	/**
	 * Render the rating meta box.
	 *
	 * @param \WP_Comment $comment Comment being edited.
	 */
	public function render_rating_meta_box( $comment ) {
		wp_nonce_field( 'srr_edit_rating_' . $comment->comment_ID, 'srr_rating_nonce' );

		$rating            = Helpers::get_rating( $comment->comment_ID );
		$source            = get_comment_meta( $comment->comment_ID, 'source', true );
		$category_ratings  = get_comment_meta( $comment->comment_ID, 'category_ratings', true );
		$category_ratings  = is_array( $category_ratings ) ? $category_ratings : [];
		$recompute_rating  = self::rating_is_derived_from_categories( $comment, $source );
		?>
		<p>
			<label for="srr_source"><?php esc_html_e( 'Source', 'star-rating-reviews' ); ?></label>
			<select name="srr_source" id="srr_source">
				<?php foreach ( self::get_source_labels() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $source, $value ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="srr_rating"><?php esc_html_e( 'Rating', 'star-rating-reviews' ); ?></label>
			<input
				type="number"
				id="srr_rating"
				name="srr_rating"
				value="<?php echo esc_attr( $rating ); ?>"
				min="1"
				max="5"
				step="0.01"
				readonly
			/>
		</p>
		<div
			id="srr-category-ratings"
			data-recompute-rating="<?php echo $recompute_rating ? '1' : '0'; ?>"
			<?php echo 'provenexpert' === $source ? '' : 'style="display:none;"'; ?>
		>
			<p><strong><?php esc_html_e( 'Category Ratings', 'star-rating-reviews' ); ?></strong></p>
			<?php foreach ( self::get_category_rating_names() as $category ) : ?>
				<?php $has_sub = ! empty( $category_ratings[ $category ]['sub'] ); ?>
				<div class="srr-category-rating-row">
					<label for="srr_category_rating_<?php echo esc_attr( sanitize_title( $category ) ); ?>">
						<?php echo esc_html__( $category, 'star-rating-reviews' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText ?>
					</label>
					<input
						type="number"
						class="srr-category-rating-input"
						id="srr_category_rating_<?php echo esc_attr( sanitize_title( $category ) ); ?>"
						name="srr_category_ratings[<?php echo esc_attr( $category ); ?>]"
						value="<?php echo esc_attr( $category_ratings[ $category ]['score'] ?? '' ); ?>"
						<?php if ( $has_sub ) : ?>
							min="0"
							max="5"
							step="0.01"
							readonly
						<?php else : ?>
							min="1"
							max="5"
							step="1"
						<?php endif; ?>
					/>
					<?php if ( $has_sub ) : ?>
						<details>
							<summary><?php esc_html_e( 'Sub-categories', 'star-rating-reviews' ); ?></summary>
							<?php foreach ( $category_ratings[ $category ]['sub'] as $sub_category => $sub_score ) : ?>
								<p>
									<label for="srr_sub_rating_<?php echo esc_attr( sanitize_title( $category . '-' . $sub_category ) ); ?>">
										<?php echo esc_html__( $sub_category, 'star-rating-reviews' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText ?>
									</label>
									<input
										type="number"
										class="srr-sub-rating-input"
										id="srr_sub_rating_<?php echo esc_attr( sanitize_title( $category . '-' . $sub_category ) ); ?>"
										data-category="<?php echo esc_attr( $category ); ?>"
										name="srr_category_sub_ratings[<?php echo esc_attr( $category ); ?>][<?php echo esc_attr( $sub_category ); ?>]"
										value="<?php echo esc_attr( $sub_score ); ?>"
										min="1"
										max="5"
										step="1"
									/>
								</p>
							<?php endforeach; ?>
						</details>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<script>
			( function () {
				var sourceField       = document.getElementById( 'srr_source' );
				var categoryRatings   = document.getElementById( 'srr-category-ratings' );
				var ratingField       = document.getElementById( 'srr_rating' );

				if ( ! sourceField || ! categoryRatings ) {
					return;
				}

				var recomputeRating = '1' === categoryRatings.getAttribute( 'data-recompute-rating' );

				sourceField.addEventListener( 'change', function () {
					categoryRatings.style.display = 'provenexpert' === sourceField.value ? '' : 'none';
				} );

				var categoryInputs = categoryRatings.querySelectorAll( '.srr-category-rating-input' );

				function updateOverallRating() {
					if ( ! recomputeRating || ! ratingField ) {
						return;
					}

					var sum   = 0;
					var count = 0;

					categoryInputs.forEach( function ( categoryInput ) {
						if ( '' !== categoryInput.value ) {
							sum += parseFloat( categoryInput.value );
							count++;
						}
					} );

					if ( count > 0 ) {
						ratingField.value = ( sum / count ).toFixed( 2 );
					}
				}

				if ( recomputeRating ) {
					categoryInputs.forEach( function ( categoryInput ) {
						categoryInput.addEventListener( 'input', updateOverallRating );
					} );
				}

				var subInputs = categoryRatings.querySelectorAll( '.srr-sub-rating-input' );

				subInputs.forEach( function ( subInput ) {
					subInput.addEventListener( 'input', function () {
						var category     = subInput.getAttribute( 'data-category' );
						var categorySubs = categoryRatings.querySelectorAll(
							'.srr-sub-rating-input[data-category="' + category + '"]'
						);
						var scoreInput = document.getElementById(
							'srr_category_rating_' + category.toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /(^-|-$)/g, '' )
						);
						var sum   = 0;
						var count = 0;

						categorySubs.forEach( function ( categorySub ) {
							if ( '' !== categorySub.value ) {
								sum += parseFloat( categorySub.value );
								count++;
							}
						} );

						if ( scoreInput && count > 0 ) {
							scoreInput.value = ( sum / count ).toFixed( 2 );
						}

						updateOverallRating();
					} );
				} );
			} )();
		</script>
		<?php
	}

	/**
	 * Save the edited rating, and invalidate the cached rating summary so the change shows up immediately.
	 *
	 * @param int $comment_id Comment ID.
	 */
	public function save_rating_meta_box( $comment_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! isset( $_POST['srr_rating_nonce'], $_POST['srr_rating'] )
			|| ! wp_verify_nonce( $_POST['srr_rating_nonce'], 'srr_edit_rating_' . $comment_id ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		) {
			return;
		}

		if ( ! current_user_can( 'moderate_comments' ) ) {
			return;
		}

		$comment = get_comment( $comment_id );

		if ( ! $comment || SRR_COMMENT_TYPE !== $comment->comment_type ) {
			return;
		}

		update_comment_meta( $comment_id, 'rating', ReviewCommentType::sanitize_rating( (float) $_POST['srr_rating'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$source = '';

		if ( isset( $_POST['srr_source'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$source = sanitize_key( wp_unslash( $_POST['srr_source'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

			if ( array_key_exists( $source, self::get_source_labels() ) ) {
				update_comment_meta( $comment_id, 'source', $source );
			}
		}

		if ( 'provenexpert' === $source && isset( $_POST['srr_category_ratings'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$posted_ratings     = wp_unslash( $_POST['srr_category_ratings'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$posted_sub_ratings = isset( $_POST['srr_category_sub_ratings'] ) ? wp_unslash( $_POST['srr_category_sub_ratings'] ) : []; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$existing_ratings   = get_comment_meta( $comment_id, 'category_ratings', true );
			$existing_ratings   = is_array( $existing_ratings ) ? $existing_ratings : [];
			$category_ratings   = [];

			foreach ( self::get_category_rating_names() as $category ) {
				if ( ! isset( $posted_ratings[ $category ] ) || '' === $posted_ratings[ $category ] ) {
					continue;
				}

				$sub = [];

				if ( ! empty( $posted_sub_ratings[ $category ] ) && is_array( $posted_sub_ratings[ $category ] ) ) {
					foreach ( $posted_sub_ratings[ $category ] as $sub_category => $sub_score ) {
						if ( '' !== $sub_score ) {
							$sub[ $sub_category ] = (float) $sub_score;
						}
					}
				}

				if ( $sub ) {
					// The score is derived from the sub-category breakdown rather than edited
					// directly, so it always stays consistent with it.
					$score = array_sum( $sub ) / count( $sub );
				} else {
					$score = (float) $posted_ratings[ $category ];
				}

				// ProvenExpert itself only ever shows two decimal places (e.g. 4.63).
				$score = round( $score, 2 );

				$category_ratings[ $category ] = [
					'score' => $score,
					'sub'   => $sub,
				];
			}

			update_comment_meta( $comment_id, 'category_ratings', ReviewCommentType::sanitize_category_ratings( $category_ratings ) );

			if ( self::rating_is_derived_from_categories( $comment, $source ) && $category_ratings ) {
				$overall = array_sum( array_column( $category_ratings, 'score' ) ) / count( $category_ratings );

				update_comment_meta( $comment_id, 'rating', ReviewCommentType::sanitize_rating( $overall ) );
			}
		}

		RatingSummary::invalidate_for( $comment );
	}
}
