<?php
/**
 * A page description and business details for search engines.
 * Steps aside when a dedicated SEO plugin is running.
 *
 * @package TreadPlanner
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_head',
	function () {
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
			return;
		}
		$description = '';
		if ( is_singular() && has_excerpt() ) {
			$description = get_the_excerpt( get_queried_object_id() );
		} elseif ( is_front_page() ) {
			$description = get_bloginfo( 'description' );
		} elseif ( is_post_type_archive( 'tread_project' ) ) {
			$description = __( 'Decks we have built, each with its plan, size, decking and days on site.', 'tread-planner' );
		} elseif ( is_post_type_archive( 'tread_town' ) ) {
			$description = __( 'The towns we build in and how far each is from our yard.', 'tread-planner' );
		}
		if ( $description ) {
			echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $description ) ) . '">' . "\n";
		}
		if ( is_front_page() ) {
			$data = array(
				'@context'   => 'https://schema.org',
				'@type'      => 'HomeAndConstructionBusiness',
				'name'       => get_bloginfo( 'name' ),
				'url'        => home_url( '/' ),
				'areaServed' => wp_list_pluck( tread_towns(), 'post_title' ),
			);
			echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>' . "\n";
		}
	},
	5
);
