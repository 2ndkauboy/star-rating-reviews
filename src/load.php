<?php
/**
 * Main plugin file to load other classes
 *
 * @package SRR
 */

namespace SRR;

use SRR\ReviewCommentType;
use SRR\RatingField;
use SRR\ReviewsPageTemplate;
use SRR\RecentReviews;
use SRR\RatingSummary;
use SRR\StructuredData;
use SRR\AdminColumns;
use SRR\Blocks;

/**
 * Init function of the plugin
 */
function load() {
	load_plugin_textdomain( 'star-rating-reviews', false, dirname( plugin_basename( SRR_FILE ) ) . '/languages' );

	// Load Composer autoloader.
	$autoloader = SRR_PATH . 'vendor/autoload.php';

	if ( is_readable( $autoloader ) ) {
		include $autoloader;
	} else {
		spl_autoload_register(
			function ( $class ) {
				if ( 0 !== strpos( $class, __NAMESPACE__ . '\\' ) ) {
					return;
				}

				$relative_class = substr( $class, strlen( __NAMESPACE__ . '\\' ) );
				$file           = SRR_PATH . 'src/lib/' . str_replace( '\\', '/', $relative_class ) . '.php';

				if ( is_readable( $file ) ) {
					require $file;
				}
			}
		);
	}

	// Construct all modules to initialize.
	$modules = [
		'review_comment_type'  => new ReviewCommentType(),
		'rating_field'          => new RatingField(),
		'reviews_page_template' => new ReviewsPageTemplate(),
		'recent_reviews'        => new RecentReviews(),
		'rating_summary'        => new RatingSummary(),
		'structured_data'       => new StructuredData(),
		'admin_columns'         => new AdminColumns(),
		'blocks'                => new Blocks(),
	];

	// Initialize all modules.
	foreach ( $modules as $module ) {
		if ( is_callable( [ $module, 'init' ] ) ) {
			call_user_func( [ $module, 'init' ] );
		}
	}
}

add_action( 'plugins_loaded', 'SRR\load' );
