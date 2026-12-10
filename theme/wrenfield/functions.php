<?php
/**
 * Wrenfield Row theme setup.
 *
 * @package wrenfield
 */

defined( 'ABSPATH' ) || exit;

define( 'WRENFIELD_VERSION', '1.0.0' );

require_once get_theme_file_path( 'inc/homes.php' );
require_once get_theme_file_path( 'inc/enquiries.php' );
require_once get_theme_file_path( 'inc/seed.php' );

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/site.css' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style(
			'wrenfield-site',
			get_theme_file_uri( 'assets/css/site.css' ),
			array(),
			WRENFIELD_VERSION
		);
	}
);

/**
 * The site uses no emoji, so skip the emoji detection script and its styles.
 */
add_action(
	'init',
	static function () {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
	}
);

/**
 * Register the pattern category used by the theme's own patterns.
 */
add_action(
	'init',
	static function () {
		register_block_pattern_category(
			'wrenfield',
			array( 'label' => __( 'Wrenfield Row', 'wrenfield' ) )
		);
	}
);

/**
 * Block templates run do_shortcode() before patterns are expanded, so a
 * Shortcode block that lives inside a pattern would print as plain text.
 * Render it at block level instead.
 */
add_filter(
	'render_block_core/shortcode',
	static function ( string $content ): string {
		return do_shortcode( shortcode_unautop( $content ) );
	}
);

/**
 * Return the URL of an SVG drawing shipped with the theme.
 *
 * @param string $name File name inside assets/drawings, without extension.
 */
function wrenfield_drawing( string $name ): string {
	return esc_url( get_theme_file_uri( 'assets/drawings/' . sanitize_file_name( $name ) . '.svg' ) );
}

/**
 * Return the URL of a JPEG image shipped with the theme.
 *
 * @param string $name File name inside assets/images, without extension.
 */
function wrenfield_image( string $name ): string {
	return esc_url( get_theme_file_uri( 'assets/images/' . sanitize_file_name( $name ) . '.jpg' ) );
}
