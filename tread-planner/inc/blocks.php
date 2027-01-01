<?php
/**
 * Blocks. All are drawn by PHP, so pages work before any script loads.
 *
 * @package TreadPlanner
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		wp_register_style( 'tread-blocks', TREAD_URL . 'assets/blocks.css', array(), TREAD_VERSION );
		wp_register_script( 'tread-planner', TREAD_URL . 'assets/planner.js', array(), TREAD_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_register_script( 'tread-editor', TREAD_URL . 'assets/editor.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ), TREAD_VERSION, true );

		$blocks = array(
			'estimator'     => array( 'tread_block_estimator', array( 'heading' => array( 'type' => 'string', 'default' => '' ), 'text' => array( 'type' => 'string', 'default' => '' ) ) ),
			'quote-form'    => array( 'tread_block_quote_form', array() ),
			'project-grid'  => array( 'tread_block_project_grid', array( 'count' => array( 'type' => 'integer', 'default' => 6 ) ) ),
			'project-sheet' => array( 'tread_block_project_sheet', array() ),
			'service-map'   => array( 'tread_block_service_map', array() ),
			'materials'     => array( 'tread_block_materials', array() ),
		);
		foreach ( $blocks as $name => $block ) {
			register_block_type(
				'tread/' . $name,
				array(
					'api_version'           => 3,
					'attributes'            => $block[1],
					'supports'              => array( 'align' => array( 'wide', 'full' ), 'html' => false ),
					'uses_context'          => array( 'postId', 'postType' ),
					'render_callback'       => $block[0],
					'style_handles'         => array( 'tread-blocks' ),
					'editor_script_handles' => array( 'tread-editor' ),
					'view_script_handles'   => 'estimator' === $name ? array( 'tread-planner' ) : array(),
				)
			);
		}
	}
);

/** Address of the page that holds the quote form. */
function tread_quote_url() {
	$page = get_page_by_path( 'quote' );
	return $page ? get_permalink( $page ) : home_url( '/' );
}

/** A plan with a fresh clip id each time. */
function tread_plan( $deck ) {
	return tread_plan_svg( $deck, wp_unique_id( 'tread-clip-' ), tread_describe( $deck ) );
}

/** The planner on the home page. */
function tread_block_estimator( $attributes ) {
	$deck   = tread_deck_from( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
	$e      = tread_estimate( $deck, tread_rates() );
	$labels = array(
		'width'  => array( __( 'Width along the house', 'tread-planner' ), 'ft' ),
		'depth'  => array( __( 'Depth into the yard', 'tread-planner' ), 'ft' ),
		'height' => array( __( 'Height off the ground', 'tread-planner' ), 'in' ),
	);
	$id     = wp_unique_id( 'tread-est-' );
	$words  = tread_materials() + array( 'alt' => __( '%1$d by %2$d ft deck in %3$s, %4$d in off the ground', 'tread-planner' ) );
	$quote  = tread_quote_url();
	ob_start();
	?>
	<form <?php echo get_block_wrapper_attributes( array( 'class' => 'tread-estimator', 'id' => $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> action="<?php echo esc_url( $quote ); ?>" method="get" data-rates="<?php echo esc_attr( wp_json_encode( tread_rates() ) ); ?>" data-words="<?php echo esc_attr( wp_json_encode( $words ) ); ?>">
		<?php
		// Without pretty links the page lives in the query string, and a GET form would drop it.
		$query = array();
		wp_parse_str( (string) wp_parse_url( $quote, PHP_URL_QUERY ), $query );
		foreach ( $query as $key => $value ) {
			echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
		}
		?>
		<div class="tread-intro">
			<?php if ( $attributes['heading'] ) : ?>
				<h1><?php echo esc_html( $attributes['heading'] ); ?></h1>
			<?php endif; ?>
			<?php if ( $attributes['text'] ) : ?>
				<p><?php echo esc_html( $attributes['text'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="tread-scene"><?php echo tread_plan( $deck ); // phpcs:ignore WordPress.Security.EscapeOutput -- clean numbers only. ?></div>
		<div class="tread-controls">
			<?php foreach ( tread_limits() as $key => $limit ) : ?>
				<div class="tread-range">
					<label for="<?php echo esc_attr( $id . '-' . $key ); ?>"><?php echo esc_html( $labels[ $key ][0] ); ?></label>
					<output data-out="<?php echo esc_attr( $key ); ?>" for="<?php echo esc_attr( $id . '-' . $key ); ?>"><?php echo esc_html( $deck[ $key ] . ' ' . $labels[ $key ][1] ); ?></output>
					<input type="range" id="<?php echo esc_attr( $id . '-' . $key ); ?>" name="tread_<?php echo esc_attr( $key ); ?>" min="<?php echo (int) $limit[0]; ?>" max="<?php echo (int) $limit[1]; ?>" step="<?php echo (int) $limit[2]; ?>" value="<?php echo (int) $deck[ $key ]; ?>">
				</div>
			<?php endforeach; ?>
			<?php
			tread_radios( __( 'Decking', 'tread-planner' ), 'tread_material', tread_materials(), $deck['material'], $id );
			tread_radios( __( 'Boards run', 'tread-planner' ), 'tread_boards', tread_directions(), $deck['boards'], $id );
			?>
			<div class="tread-result">
				<p class="tread-price"><span><?php esc_html_e( 'Ballpark, built', 'tread-planner' ); ?></span> <strong data-out="price"><?php echo esc_html( tread_price_range( $e ) ); ?></strong></p>
				<p class="tread-counts">
					<?php
					$counts = array(
						'area'   => __( 'sq ft', 'tread-planner' ),
						'boards' => __( '16 ft boards', 'tread-planner' ),
						'joists' => __( 'joists', 'tread-planner' ),
						'steps'  => __( 'steps', 'tread-planner' ),
						'rail'   => __( 'ft of railing', 'tread-planner' ),
					);
					foreach ( $counts as $key => $unit ) {
						echo '<span><b data-out="' . esc_attr( $key ) . '">' . (int) $e[ $key ] . '</b> ' . esc_html( $unit ) . '</span> ';
					}
					?>
				</p>
				<button type="submit" class="wp-element-button"><?php esc_html_e( 'Get a quote for this deck', 'tread-planner' ); ?></button>
			</div>
		</div>
	</form>
	<?php
	return ob_get_clean();
}

/** A row of choices. */
function tread_radios( $legend, $name, $options, $current, $id ) {
	echo '<fieldset class="tread-choice"><legend>' . esc_html( $legend ) . '</legend>';
	foreach ( $options as $value => $label ) {
		$input = $id . '-' . $value;
		echo '<input type="radio" id="' . esc_attr( $input ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . checked( $current, $value, false ) . '><label for="' . esc_attr( $input ) . '">' . esc_html( $label ) . '</label>';
	}
	echo '</fieldset>';
}

/** The quote form, its errors and its thank-you message. */
function tread_block_quote_form() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	$values = array( 'name' => '', 'email' => '', 'phone' => '', 'place' => '', 'notes' => '', 'deck' => tread_deck_from( $_GET ) );
	$errors = array();
	if ( isset( $_GET['tread_back'] ) && is_string( $_GET['tread_back'] ) ) {
		$back = get_transient( 'tread_back_' . preg_replace( '/[^A-Za-z0-9]/', '', wp_unslash( $_GET['tread_back'] ) ) );
		if ( is_array( $back ) ) {
			$errors = $back['errors'];
			$values = $back['values'];
		}
	}
	$sent = isset( $_GET['tread_sent'] );
	// phpcs:enable
	$wrap = get_block_wrapper_attributes( array( 'class' => 'tread-quote', 'id' => 'tread-quote' ) );
	if ( $sent ) {
		return '<div ' . $wrap . '><div class="tread-thanks" role="status"><h2>' . esc_html__( 'Your request is in', 'tread-planner' ) . '</h2><p>' . esc_html__( 'We will look at the plan and reply by email with a time to measure up.', 'tread-planner' ) . '</p></div></div>';
	}
	$deck  = $values['deck'];
	$e     = tread_estimate( $deck, tread_rates() );
	$field = function ( $key, $label, $type, $extra = '' ) use ( $values, $errors ) {
		$bad = isset( $errors[ $key ] );
		echo '<p class="tread-field"><label for="tread-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
		if ( $bad ) {
			echo '<span class="tread-error" id="tread-' . esc_attr( $key ) . '-error">' . esc_html( $errors[ $key ] ) . '</span>';
		}
		$aria = $bad ? ' aria-invalid="true" aria-describedby="tread-' . esc_attr( $key ) . '-error"' : '';
		echo '<input type="' . esc_attr( $type ) . '" id="tread-' . esc_attr( $key ) . '" name="tread_' . esc_attr( $key ) . '" value="' . esc_attr( $values[ $key ] ) . '"' . $aria . $extra . '></p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed strings.
	};
	ob_start();
	?>
	<div <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<div class="tread-quote-plan">
			<?php echo tread_plan( $deck ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><strong><?php echo esc_html( tread_describe( $deck ) ); ?></strong><br><?php echo esc_html__( 'Ballpark, built:', 'tread-planner' ) . ' ' . esc_html( tread_price_range( $e ) ); ?></p>
			<p><a href="<?php echo esc_url( add_query_arg( array( 'tread_width' => $deck['width'], 'tread_depth' => $deck['depth'], 'tread_height' => $deck['height'], 'tread_material' => $deck['material'], 'tread_boards' => $deck['boards'] ), home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Change the plan', 'tread-planner' ); ?></a></p>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php if ( $errors ) : ?>
				<p class="tread-error" role="alert"><?php echo esc_html( isset( $errors['form'] ) ? $errors['form'] : __( 'Not sent yet. Please fix the fields marked below.', 'tread-planner' ) ); ?></p>
			<?php endif; ?>
			<input type="hidden" name="action" value="tread_quote">
			<input type="hidden" name="tread_page" value="<?php echo esc_url( get_permalink() ); ?>">
			<?php
			wp_nonce_field( 'tread_quote', 'tread_nonce', false );
			foreach ( $deck as $key => $value ) {
				echo '<input type="hidden" name="tread_' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
			}
			$field( 'name', __( 'Your name', 'tread-planner' ), 'text', ' required autocomplete="name" maxlength="120"' );
			$field( 'email', __( 'Email', 'tread-planner' ), 'email', ' required autocomplete="email"' );
			$field( 'phone', __( 'Phone (if you prefer a call)', 'tread-planner' ), 'tel', ' autocomplete="tel" maxlength="40"' );
			?>
			<p class="tread-field"><label for="tread-place"><?php esc_html_e( 'Town', 'tread-planner' ); ?></label>
				<select id="tread-place" name="tread_place">
					<option value=""><?php esc_html_e( 'Choose a town', 'tread-planner' ); ?></option>
					<?php
					foreach ( array_merge( wp_list_pluck( tread_towns(), 'post_title' ), array( __( 'Somewhere else', 'tread-planner' ) ) ) as $town ) {
						echo '<option' . selected( $values['place'], $town, false ) . '>' . esc_html( $town ) . '</option>';
					}
					?>
				</select></p>
			<p class="tread-field"><label for="tread-notes"><?php esc_html_e( 'Anything we should know?', 'tread-planner' ); ?></label>
				<textarea id="tread-notes" name="tread_notes" rows="4" maxlength="2000"><?php echo esc_textarea( $values['notes'] ); ?></textarea></p>
			<p class="tread-hp" aria-hidden="true"><label for="tread-website">Website</label><input type="text" id="tread-website" name="tread_website" tabindex="-1" autocomplete="off"></p>
			<p><button type="submit" class="wp-element-button"><?php esc_html_e( 'Send request', 'tread-planner' ); ?></button></p>
		</form>
	</div>
	<?php
	return ob_get_clean();
}

/** Projects. On a town page it shows that town's projects only. */
function tread_block_project_grid( $attributes, $content, $block ) {
	$town = isset( $block->context['postType'] ) && 'tread_town' === $block->context['postType'] ? (int) $block->context['postId'] : 0;
	$args = array( 'post_type' => 'tread_project', 'posts_per_page' => max( 1, min( 24, (int) $attributes['count'] ) ) );
	if ( $town ) {
		$args['meta_key']   = 'tread_town'; // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['meta_value'] = $town; // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	if ( is_singular( 'tread_project' ) ) {
		$args['post__not_in'] = array( get_queried_object_id() );
	}
	$posts = get_posts( $args );
	if ( ! $posts ) {
		return '<p>' . esc_html__( 'No finished projects here yet.', 'tread-planner' ) . '</p>';
	}
	$materials = tread_materials();
	$html      = '<ul ' . get_block_wrapper_attributes( array( 'class' => 'tread-grid' ) ) . '>';
	foreach ( $posts as $post ) {
		$deck  = tread_project_deck( $post->ID );
		$place = (int) get_post_meta( $post->ID, 'tread_town', true );
		$html .= '<li><div class="tread-card-plan">' . tread_plan( $deck ) . '</div><h3><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h3><p>'
			. esc_html( implode( ', ', array_filter( array( $place ? get_the_title( $place ) : '', $materials[ $deck['material'] ] ) ) ) ) . '</p></li>';
	}
	return $html . '</ul>';
}

/** Plan and facts at the top of a project page. */
function tread_block_project_sheet( $attributes, $content, $block ) {
	$id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_the_ID();
	if ( 'tread_project' !== get_post_type( $id ) ) {
		return '';
	}
	$deck       = tread_project_deck( $id );
	$e          = tread_estimate( $deck, tread_rates() );
	$materials  = tread_materials();
	$directions = tread_directions();
	$town       = (int) get_post_meta( $id, 'tread_town', true );
	$days       = (int) get_post_meta( $id, 'tread_days', true );
	$facts      = array(
		__( 'Size', 'tread-planner' )         => sprintf( '%1$d × %2$d ft, %3$s', $deck['width'], $deck['depth'], $e['area'] . ' sq ft' ),
		__( 'Height', 'tread-planner' )       => $deck['height'] . ' in, ' . $e['steps'] . ' ' . _n( 'step', 'steps', $e['steps'], 'tread-planner' ),
		__( 'Decking', 'tread-planner' )      => $materials[ $deck['material'] ],
		__( 'Boards run', 'tread-planner' )   => $directions[ $deck['boards'] ],
		__( 'Railing', 'tread-planner' )      => $e['rail'] ? $e['rail'] . ' ft' : __( 'None needed', 'tread-planner' ),
		__( 'Days on site', 'tread-planner' ) => $days ? $days : '',
	);
	$html = '<div ' . get_block_wrapper_attributes( array( 'class' => 'tread-sheet' ) ) . '><div class="tread-sheet-plan">' . tread_plan( $deck ) . '</div><dl>';
	if ( $town ) {
		$html .= '<div><dt>' . esc_html__( 'Town', 'tread-planner' ) . '</dt><dd><a href="' . esc_url( get_permalink( $town ) ) . '">' . esc_html( get_the_title( $town ) ) . '</a></dd></div>';
	}
	foreach ( $facts as $label => $value ) {
		if ( '' !== $value ) {
			$html .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
		}
	}
	return $html . '</dl></div>';
}

/** Towns placed by drive time and direction. A diagram, not a road map. */
function tread_block_service_map() {
	$towns = tread_towns();
	$s     = '<svg viewBox="-260 -250 520 500" aria-hidden="true"><rect x="-260" y="-250" width="520" height="500" fill="#3c7a4a"/>';
	foreach ( array( 45 => '#42834f', 30 => '#4b8d58', 15 => '#569a63' ) as $minutes => $fill ) {
		$r  = $minutes * 5;
		$s .= '<circle r="' . $r . '" fill="' . $fill . '"/><text y="' . ( $r - 8 ) . '" class="ring">' . $minutes . ' min</text>';
	}
	$home = '';
	$s   .= '<rect x="-11" y="-11" width="22" height="22" fill="#ffd21f"/>';
	$list = '';
	foreach ( $towns as $town ) {
		$minutes = (int) get_post_meta( $town->ID, 'tread_minutes', true );
		$list   .= '<li><a href="' . esc_url( get_permalink( $town ) ) . '">' . esc_html( $town->post_title ) . '</a> <span>' . esc_html( $minutes ) . ' ' . esc_html__( 'min', 'tread-planner' ) . '</span></li>';
		// A town this close sits under the yard marker, so it lends the marker its name.
		if ( $minutes < 8 ) {
			$home = ', ' . $town->post_title;
			continue;
		}
		$angle   = deg2rad( (int) get_post_meta( $town->ID, 'tread_bearing', true ) );
		$x       = tread_n( min( 48, $minutes ) * 5 * sin( $angle ) );
		$y       = tread_n( -min( 48, $minutes ) * 5 * cos( $angle ) );
		$s      .= '<circle cx="' . $x . '" cy="' . $y . '" r="7" fill="#fff"/><text x="' . $x . '" y="' . ( (float) $y - 14 ) . '">' . esc_html( $town->post_title ) . '</text>';
	}
	$s .= '<text y="-19">' . esc_html( __( 'Our yard', 'tread-planner' ) . $home ) . '</text>';
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'tread-map' ) ) . '>' . $s . '</svg><ul>' . $list . '</ul></div>';
}

/** Decking compared, using the owner's own prices. */
function tread_block_materials() {
	$rates = tread_rates();
	$rows  = array(
		'treated'   => array( __( 'Costs least. Stain it every two or three years or it greys and cracks.', 'tread-planner' ), __( 'Every 2 to 3 years', 'tread-planner' ) ),
		'cedar'     => array( __( 'Cool under bare feet and easy to repair. Oil keeps the color; left alone it turns silver.', 'tread-planner' ), __( 'Every 1 to 2 years', 'tread-planner' ) ),
		'composite' => array( __( 'No staining, only washing. It gets hot in full sun, and light colors help.', 'tread-planner' ), __( 'Wash only', 'tread-planner' ) ),
	);
	$names = tread_materials();
	$html  = '<div ' . get_block_wrapper_attributes( array( 'class' => 'tread-materials' ) ) . '>';
	foreach ( $rows as $key => $row ) {
		$html .= '<section class="is-' . $key . '"><div class="tread-boards" aria-hidden="true"></div><h3>' . esc_html( $names[ $key ] ) . '</h3><p class="tread-rate"><strong>$' . (int) $rates[ $key ] . '</strong> ' . esc_html__( 'per sq ft, built', 'tread-planner' ) . '</p><p>' . esc_html( $row[0] ) . '</p><p class="tread-care">' . esc_html__( 'Upkeep:', 'tread-planner' ) . ' ' . esc_html( $row[1] ) . '</p></section>';
	}
	return $html . '</div>';
}
