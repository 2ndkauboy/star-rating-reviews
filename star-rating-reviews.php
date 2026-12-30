<?php
/**
 * Star Rating Reviews
 *
 * @package star-rating-reviews
 * @author  Bernhard Kau
 * @license GPLv3
 *
 * @wordpress-plugin
 * Plugin Name: Star Rating Reviews
 * Plugin URI: https://github.com/2ndkauboy/star-rating-reviews
 * Description: Collect client reviews with a 1-5 star rating via a moderated comment form, and display them as a recent-reviews teaser or on a dedicated reviews page.
 * Version: 1.0.0
 * Author: Bernhard Kau
 * Author URI: https://kau-boys.de
 * Text Domain: star-rating-reviews
 * Domain Path: /languages
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.txt
 */

define( 'SRR_VERSION', '1.0.0' );
define( 'SRR_FILE', __FILE__ );
define( 'SRR_PATH', plugin_dir_path( SRR_FILE ) );
define( 'SRR_URL', plugin_dir_url( SRR_FILE ) );
define( 'SRR_COMMENT_TYPE', 'srr_review' );

// The pre_init function checks the compatibility of the plugin and calls the init function, if the check was successful.
srr_pre_init();

/**
 * Pre init function to check the plugin's compatibility.
 */
function srr_pre_init() {
	// Check, if the min. required PHP version is available and if not, show an admin notice.
	if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
		add_action( 'admin_notices', 'srr_min_php_version_error' );

		// Stop the further processing of the plugin.
		return;
	}

	if ( file_exists( SRR_PATH . 'composer.json' ) && ! file_exists( SRR_PATH . 'vendor/autoload.php' ) ) {
		add_action( 'admin_notices', 'srr_autoloader_missing' );

		// Stop the further processing of the plugin.
		return;
	}

	// If all checks were successful, load the plugin.
	require_once SRR_PATH . 'src/load.php';
}

/**
 * Show an admin notice error message, if the PHP version is too low.
 */
function srr_min_php_version_error() {
	echo '<div class="error"><p>';
	esc_html_e( 'Star Rating Reviews requires PHP version 7.4 or higher to function properly. Please upgrade PHP or deactivate Star Rating Reviews.', 'star-rating-reviews' );
	echo '</p></div>';
}

/**
 * Show an admin notice error message, if the Composer autoloader is missing.
 */
function srr_autoloader_missing() {
	echo '<div class="error"><p>';
	esc_html_e( 'Star Rating Reviews is missing the Composer autoloader file. Please run `composer install` in the root folder of the plugin or use a release version including the `vendor` folder.', 'star-rating-reviews' );
	echo '</p></div>';
}
