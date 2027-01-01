<?php
/**
 * Theme setup.
 *
 * @package TamarackTread
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'tamarack-tread', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	}
);
add_action(
	'after_setup_theme',
	function () {
		add_editor_style( 'style.css' );
	}
);

// The font is used in the first heading, so ask for it early.
add_action(
	'wp_head',
	function () {
		echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( 'assets/fonts/archivo.woff2' ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	},
	2
);

// A builder's site has no use for the emoji script.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/** Address of a page by its slug, wherever WordPress is installed. */
function tamarack_page( $slug ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( '/' );
}
