<?php
/**
 * Projects, towns and quote requests.
 *
 * @package TreadPlanner
 */

defined( 'ABSPATH' ) || exit;

/** Fields kept on each type: key => label, sanitizer. */
function tread_fields() {
	return array(
		'tread_project' => array(
			'tread_width'    => __( 'Width (ft)', 'tread-planner' ),
			'tread_depth'    => __( 'Depth (ft)', 'tread-planner' ),
			'tread_height'   => __( 'Height (in)', 'tread-planner' ),
			'tread_material' => __( 'Decking', 'tread-planner' ),
			'tread_boards'   => __( 'Board direction', 'tread-planner' ),
			'tread_town'     => __( 'Town', 'tread-planner' ),
			'tread_days'     => __( 'Days on site', 'tread-planner' ),
		),
		'tread_town'    => array(
			'tread_minutes' => __( 'Drive from the yard (minutes)', 'tread-planner' ),
			'tread_bearing' => __( 'Direction from the yard (degrees, 0 is north)', 'tread-planner' ),
		),
	);
}

/** Register the post types and their fields. */
function tread_register_types() {
	register_post_type(
		'tread_project',
		array(
			'labels'       => array(
				'name'          => __( 'Projects', 'tread-planner' ),
				'singular_name' => __( 'Project', 'tread-planner' ),
				'add_new_item'  => __( 'Add project', 'tread-planner' ),
				'edit_item'     => __( 'Edit project', 'tread-planner' ),
			),
			'public'       => true,
			'has_archive'  => 'projects',
			'rewrite'      => array( 'slug' => 'projects', 'with_front' => false ),
			'menu_icon'    => 'dashicons-hammer',
			'show_in_rest' => true,
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		)
	);
	register_post_type(
		'tread_town',
		array(
			'labels'       => array(
				'name'          => __( 'Towns', 'tread-planner' ),
				'singular_name' => __( 'Town', 'tread-planner' ),
				'add_new_item'  => __( 'Add town', 'tread-planner' ),
				'edit_item'     => __( 'Edit town', 'tread-planner' ),
			),
			'public'       => true,
			'has_archive'  => 'towns',
			'rewrite'      => array( 'slug' => 'towns', 'with_front' => false ),
			'menu_icon'    => 'dashicons-location',
			'show_in_rest' => true,
			'supports'     => array( 'title', 'editor', 'excerpt', 'revisions' ),
		)
	);
	// Quote requests hold people's contact details: administrators only, never public, never in the REST API.
	register_post_type(
		'tread_quote',
		array(
			'labels'          => array(
				'name'          => __( 'Quote requests', 'tread-planner' ),
				'singular_name' => __( 'Quote request', 'tread-planner' ),
				'menu_name'     => __( 'Quotes', 'tread-planner' ),
				'edit_item'     => __( 'Quote request', 'tread-planner' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_rest'    => false,
			'menu_icon'       => 'dashicons-email-alt',
			'supports'        => array( 'title' ),
			'map_meta_cap'    => false,
			'capabilities'    => array_merge(
				array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'delete_posts', 'publish_posts', 'read_private_posts' ), 'manage_options' ),
				array( 'create_posts' => 'do_not_allow' )
			),
		)
	);

	foreach ( tread_fields() as $type => $fields ) {
		foreach ( array_keys( $fields ) as $key ) {
			$text = in_array( $key, array( 'tread_material', 'tread_boards' ), true );
			register_post_meta(
				$type,
				$key,
				array(
					'type'              => $text ? 'string' : 'integer',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => $text ? 'sanitize_key' : 'absint',
					'auth_callback'     => function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}
}
add_action( 'init', 'tread_register_types' );

/** The deck saved on a project. */
function tread_project_deck( $post_id ) {
	$raw = array();
	foreach ( array( 'width', 'depth', 'height', 'material', 'boards' ) as $key ) {
		$raw[ $key ] = get_post_meta( $post_id, 'tread_' . $key, true );
	}
	return tread_clean_deck( $raw );
}

/** Towns, nearest first. */
function tread_towns() {
	return get_posts(
		array(
			'post_type'      => 'tread_town',
			'posts_per_page' => 50,
			'meta_key'       => 'tread_minutes', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'meta_value_num',
			'order'          => 'ASC',
		)
	);
}

add_action(
	'add_meta_boxes',
	function () {
		foreach ( array_keys( tread_fields() ) as $type ) {
			add_meta_box( 'tread-details', __( 'Details', 'tread-planner' ), 'tread_details_box', $type, 'normal', 'high' );
		}
	}
);

/** The details form under the editor. */
function tread_details_box( $post ) {
	wp_nonce_field( 'tread_details', 'tread_details_nonce' );
	$choices = array(
		'tread_material' => tread_materials(),
		'tread_boards'   => tread_directions(),
	);
	if ( 'tread_project' === $post->post_type ) {
		$choices['tread_town'] = array( 0 => __( 'None', 'tread-planner' ) ) + wp_list_pluck( tread_towns(), 'post_title', 'ID' );
	}
	echo '<table class="form-table" role="presentation">';
	foreach ( tread_fields()[ $post->post_type ] as $key => $label ) {
		$value = get_post_meta( $post->ID, $key, true );
		echo '<tr><th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( isset( $choices[ $key ] ) ) {
			echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">';
			foreach ( $choices[ $key ] as $option => $name ) {
				echo '<option value="' . esc_attr( $option ) . '"' . selected( (string) $value, (string) $option, false ) . '>' . esc_html( $name ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input type="number" min="0" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" class="small-text">';
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

add_action(
	'save_post',
	function ( $post_id, $post ) {
		$fields = tread_fields();
		if ( ! isset( $fields[ $post->post_type ], $_POST['tread_details_nonce'] )
			|| ! wp_verify_nonce( sanitize_key( $_POST['tread_details_nonce'] ), 'tread_details' )
			|| wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id )
			|| ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( array_keys( $fields[ $post->post_type ] ) as $key ) {
			if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) {
				update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
			}
		}
	},
	10,
	2
);

// Towns read best nearest first, and both lists fit on one page.
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( array( 'tread_project', 'tread_town' ) ) ) {
			return;
		}
		$query->set( 'posts_per_page', 24 );
	}
);

/** "Dunlin Bay" reads as "Decks in Dunlin Bay" in its heading and browser title; lists keep the plain name. */
function tread_town_heading( $name ) {
	/* translators: %s: town */
	return sprintf( __( 'Decks in %s', 'tread-planner' ), $name );
}
add_filter(
	'single_post_title',
	function ( $title, $post ) {
		return 'tread_town' === $post->post_type ? tread_town_heading( $title ) : $title;
	},
	10,
	2
);
add_filter(
	'render_block_core/post-title',
	function ( $html, $block, $instance ) {
		$id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;
		if ( ! $id || ! is_singular( 'tread_town' ) || get_queried_object_id() !== $id ) {
			return $html;
		}
		$name = get_the_title( $id );
		return str_replace( '>' . $name . '<', '>' . esc_html( tread_town_heading( '' ) ) . $name . '<', $html );
	},
	10,
	3
);
