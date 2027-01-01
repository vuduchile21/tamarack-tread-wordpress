<?php
/**
 * Prices the owner can change without touching code.
 *
 * @package TreadPlanner
 */

defined( 'ABSPATH' ) || exit;

/** Labels for each price. */
function tread_rate_labels() {
	return array(
		'treated'   => __( 'Pressure-treated pine, per square foot', 'tread-planner' ),
		'cedar'     => __( 'Cedar, per square foot', 'tread-planner' ),
		'composite' => __( 'Composite, per square foot', 'tread-planner' ),
		'step'      => __( 'Each step', 'tread-planner' ),
		'rail'      => __( 'Railing, per foot', 'tread-planner' ),
	);
}

/** Current prices, with defaults. */
function tread_rates() {
	$defaults = array( 'treated' => 46, 'cedar' => 61, 'composite' => 79, 'step' => 190, 'rail' => 85 );
	return array_map( 'absint', array_intersect_key( wp_parse_args( get_option( 'tread_rates', array() ), $defaults ), $defaults ) );
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'tread_planner',
			'tread_rates',
			array(
				'type'              => 'array',
				'sanitize_callback' => function ( $input ) {
					$clean = tread_rates();
					foreach ( $clean as $key => $old ) {
						if ( isset( $input[ $key ] ) && is_numeric( $input[ $key ] ) ) {
							$clean[ $key ] = min( 9999, absint( $input[ $key ] ) );
						}
					}
					return $clean;
				},
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=tread_quote', __( 'Planner prices', 'tread-planner' ), __( 'Planner prices', 'tread-planner' ), 'manage_options', 'tread-prices', 'tread_prices_page' );
	}
);

/** The settings screen. */
function tread_prices_page() {
	$rates = tread_rates();
	echo '<div class="wrap"><h1>' . esc_html__( 'Planner prices', 'tread-planner' ) . '</h1>';
	settings_errors();
	echo '<p>' . esc_html__( 'The planner, the quote form and the decking table on the home page all use these prices.', 'tread-planner' ) . '</p>';
	echo '<form method="post" action="options.php">';
	settings_fields( 'tread_planner' );
	echo '<table class="form-table" role="presentation">';
	foreach ( tread_rate_labels() as $key => $label ) {
		printf(
			'<tr><th scope="row"><label for="tread-rate-%1$s">%2$s</label></th><td>$ <input type="number" min="0" max="9999" id="tread-rate-%1$s" name="tread_rates[%1$s]" value="%3$d" class="small-text"></td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			(int) $rates[ $key ]
		);
	}
	echo '</table>';
	submit_button( __( 'Save prices', 'tread-planner' ) );
	echo '</form></div>';
}
