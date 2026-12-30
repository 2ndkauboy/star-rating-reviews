<?php
/**
 * Registers the plugin-provided Reviews page template
 *
 * @package SRR
 */

namespace SRR;

/**
 * Makes templates/page-reviews.php selectable as a Page Template without touching the active theme.
 */
class ReviewsPageTemplate {

	const TEMPLATE_FILE = 'templates/page-reviews.php';

	/**
	 * Register the hooks.
	 */
	public function init() {
		add_filter( 'theme_page_templates', [ $this, 'register_template' ] );
		add_filter( 'template_include', [ $this, 'load_template' ] );
	}

	/**
	 * Add the template to the "Template" dropdown in the page editor.
	 *
	 * @param array $templates Existing page templates.
	 *
	 * @return array
	 */
	public function register_template( $templates ) {
		$templates[ self::TEMPLATE_FILE ] = __( 'Reviews', 'star-rating-reviews' );

		return $templates;
	}

	/**
	 * Swap in the plugin's template file when a page uses it.
	 *
	 * @param string $template Template path resolved by WordPress.
	 *
	 * @return string
	 */
	public function load_template( $template ) {
		if ( ! is_page() ) {
			return $template;
		}

		$assigned_template = get_page_template_slug( get_queried_object_id() );

		if ( self::TEMPLATE_FILE !== $assigned_template ) {
			return $template;
		}

		$plugin_template = SRR_PATH . self::TEMPLATE_FILE;

		if ( file_exists( $plugin_template ) ) {
			return $plugin_template;
		}

		return $template;
	}
}
