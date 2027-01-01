<?php
/**
 * The deck maths and the plan drawing.
 *
 * assets/planner.js draws the same plan in the browser while someone drags a
 * slider. The two must stay in step; tests/parity.js compares them.
 *
 * @package TreadPlanner
 */

defined( 'ABSPATH' ) || exit;

/** Names shown to visitors. */
function tread_materials() {
	return array(
		'treated'   => __( 'Pressure-treated pine', 'tread-planner' ),
		'cedar'     => __( 'Cedar', 'tread-planner' ),
		'composite' => __( 'Composite', 'tread-planner' ),
	);
}

/** Board directions. */
function tread_directions() {
	return array(
		'along'    => __( 'Along the house', 'tread-planner' ),
		'out'      => __( 'Out from the house', 'tread-planner' ),
		'diagonal' => __( 'Diagonal', 'tread-planner' ),
	);
}

/** Allowed sizes: min, max, step, default. Feet, except height in inches. */
function tread_limits() {
	return array(
		'width'  => array( 8, 32, 1, 16 ),
		'depth'  => array( 6, 20, 1, 12 ),
		'height' => array( 6, 60, 2, 24 ),
	);
}

/**
 * Turn anything a visitor sends into a deck we can build.
 *
 * @param array $raw Untrusted values.
 * @return array
 */
function tread_clean_deck( $raw ) {
	$deck = array();
	foreach ( tread_limits() as $key => $limit ) {
		$value        = isset( $raw[ $key ] ) && is_numeric( $raw[ $key ] ) ? (int) $raw[ $key ] : $limit[3];
		$deck[ $key ] = max( $limit[0], min( $limit[1], $value ) );
	}
	$material          = isset( $raw['material'] ) && is_string( $raw['material'] ) ? $raw['material'] : '';
	$boards            = isset( $raw['boards'] ) && is_string( $raw['boards'] ) ? $raw['boards'] : '';
	$deck['material']  = array_key_exists( $material, tread_materials() ) ? $material : 'cedar';
	$deck['boards']    = array_key_exists( $boards, tread_directions() ) ? $boards : 'along';
	return $deck;
}

/**
 * Work out quantities and a ballpark price.
 *
 * @param array $deck  Clean deck.
 * @param array $rates Prices from the settings page.
 * @return array
 */
function tread_estimate( $deck, $rates ) {
	$area    = $deck['width'] * $deck['depth'];
	$waste   = 'diagonal' === $deck['boards'] ? 1.15 : 1.1;
	$spacing = 'diagonal' === $deck['boards'] ? 12 : 16;
	$span    = 'out' === $deck['boards'] ? $deck['depth'] : $deck['width'];
	$risers  = (int) ceil( $deck['height'] / 7.5 );
	$steps   = max( 0, $risers - 1 );
	$rail    = $deck['height'] >= 24 ? $deck['width'] + 2 * $deck['depth'] - 4 : 0;
	$cost    = $area * $rates[ $deck['material'] ] + $steps * $rates['step'] + $rail * $rates['rail'];

	return array(
		'area'   => $area,
		// 5.5 inch boards with a 1/8 inch gap, in 16 foot lengths.
		'boards' => (int) ceil( $area * 12 / 5.625 * $waste / 16 ),
		'joists' => (int) ceil( $span * 12 / $spacing ) + 1,
		'steps'  => $steps,
		'rail'   => $rail,
		'low'    => (int) floor( $cost * 0.88 / 100 + 0.5 ) * 100,
		'high'   => (int) floor( $cost * 1.12 / 100 + 0.5 ) * 100,
	);
}

/** One decimal, the same way JavaScript does it. */
function tread_n( $value ) {
	return (string) ( floor( $value * 10 + 0.5 ) / 10 );
}

/** One SVG rectangle. */
function tread_rect( $x, $y, $w, $h, $fill, $more = '' ) {
	return '<rect x="' . tread_n( $x ) . '" y="' . tread_n( $y ) . '" width="' . tread_n( $w ) . '" height="' . tread_n( $h ) . '" fill="' . $fill . '"' . $more . '/>';
}

/**
 * Draw the deck from above, in inches, the house at the top.
 *
 * @param array  $deck Clean deck.
 * @param string $id   Unique id for the clip path.
 * @param string $alt  Text for screen readers.
 * @return string SVG markup built only from clean numbers and fixed strings.
 */
function tread_plan_svg( $deck, $id, $alt ) {
	$tones = array(
		'treated'   => array( '#c9b27c', '#d1bb87', '#c0a972', '#d6c18f', '#c5ad76' ),
		'cedar'     => array( '#bd7a45', '#c6854f', '#b3703c', '#cc8f5a', '#b97540' ),
		'composite' => array( '#85807a', '#8a857f', '#817c76', '#8d8882', '#837e78' ),
	);
	$tone  = $tones[ $deck['material'] ];
	$dark  = array( 'treated' => '#7d6a3d', 'cedar' => '#6e3f1e', 'composite' => '#4b4743' )[ $deck['material'] ];
	$w     = $deck['width'] * 12;
	$d     = $deck['depth'] * 12;
	$steps = max( 0, (int) ceil( $deck['height'] / 7.5 ) - 1 );
	$run   = $steps * 11;
	$vw    = max( $w + 112, 300 );
	$vx    = ( $w - $vw ) / 2 + 12;
	$vy    = -52;
	$vh    = $d + $run + 52 + 46;
	$fs    = tread_n( max( $vw, $vh ) / 27 );
	$drop  = 5 + $deck['height'] * 0.22;
	$sx    = floor( ( $w - 48 ) * 0.7 );
	$s     = '<svg class="tread-plan" viewBox="' . tread_n( $vx ) . ' ' . tread_n( $vy ) . ' ' . tread_n( $vw ) . ' ' . tread_n( $vh ) . '" role="img" aria-label="' . esc_attr( $alt ) . '">';

	// Lawn, in mown stripes.
	$s .= tread_rect( -1500, -600, 3400, 2400, '#3c7a4a' );
	for ( $x = -1500; $x < 1900; $x += 96 ) {
		$s .= tread_rect( $x, -600, 48, 2400, '#42834f' );
	}
	// Shrubs against the house.
	foreach ( array( array( -34, 20, 19 ), array( -62, 14, 15 ), array( $w + 52, 18, 20 ), array( $w + 84, 13, 14 ) ) as $b ) {
		$s .= '<circle cx="' . ( $b[0] + 5 ) . '" cy="' . ( $b[1] + 6 ) . '" r="' . $b[2] . '" fill="#1d4429" opacity=".55"/><circle cx="' . $b[0] . '" cy="' . $b[1] . '" r="' . $b[2] . '" fill="#24563a"/><circle cx="' . ( $b[0] - 4 ) . '" cy="' . ( $b[1] - 4 ) . '" r="' . tread_n( $b[2] * 0.62 ) . '" fill="#35724b"/>';
	}
	// Shadows on the grass.
	$s .= tread_rect( $drop, 0, $w, $d + $drop, '#12301c', ' opacity=".5"' );
	// Steps.
	for ( $i = 0; $i < $steps; $i++ ) {
		$y  = $d + $i * 11;
		$s .= tread_rect( $sx + 4, $y + 4, 48, 11, '#12301c', ' opacity=".4"' );
		$s .= tread_rect( $sx, $y, 48, 11, $dark ) . tread_rect( $sx, $y + 1, 48, 4.5, $tone[ $i % 5 ] ) . tread_rect( $sx, $y + 6, 48, 4.3, $tone[ ( $i + 2 ) % 5 ] );
	}
	// Deck boards.
	$s .= tread_rect( 0, 0, $w, $d, $dark );
	if ( 'along' === $deck['boards'] ) {
		for ( $i = 0; $i * 5.625 < $d; $i++ ) {
			$y  = $i * 5.625;
			$h  = min( 4.9, $d - $y );
			$s .= tread_rect( 0, $y, $w, $h, $tone[ $i * 7 % 5 ] );
			for ( $x = 96 + ( $i % 3 ) * 48; $x < $w; $x += 192 ) {
				$s .= tread_rect( $x, $y, 0.8, $h, $dark );
			}
		}
	} elseif ( 'out' === $deck['boards'] ) {
		for ( $i = 0; $i * 5.625 < $w; $i++ ) {
			$x  = $i * 5.625;
			$h  = min( 4.9, $w - $x );
			$s .= tread_rect( $x, 0, $h, $d, $tone[ $i * 7 % 5 ] );
			for ( $y = 96 + ( $i % 3 ) * 48; $y < $d; $y += 192 ) {
				$s .= tread_rect( $x, $y, $h, 0.8, $dark );
			}
		}
	} else {
		$r  = ( $w + $d ) * 0.71;
		$s .= '<clipPath id="' . $id . '"><rect width="' . $w . '" height="' . $d . '"/></clipPath><g clip-path="url(#' . $id . ')"><g transform="translate(' . tread_n( $w / 2 ) . ' ' . tread_n( $d / 2 ) . ') rotate(45)">';
		for ( $i = 0; $i * 5.625 < $r; $i++ ) {
			$s .= tread_rect( -$r, $i * 5.625 - $r / 2, 2 * $r, 4.9, $tone[ $i * 7 % 5 ] );
		}
		$s .= '</g></g>';
	}
	$s .= '<path d="M0 0V' . $d . 'H' . $w . 'V0" fill="none" stroke="' . $dark . '" stroke-width="2.4"/>';
	// Railing, when the deck is two feet up or more.
	if ( $deck['height'] >= 24 ) {
		$s .= '<path d="M3 0V' . ( $d - 3 ) . 'H' . $sx . 'M' . ( $sx + 48 ) . ' ' . ( $d - 3 ) . 'H' . ( $w - 3 ) . 'V0" fill="none" stroke="#f4f1ea" stroke-width="2.6"/>';
		foreach ( array( array( 3, $d - 3 ), array( $w - 3, $d - 3 ), array( $sx, $d - 3 ), array( $sx + 48, $d - 3 ), array( 3, $d / 2 ), array( $w - 3, $d / 2 ) ) as $p ) {
			$s .= tread_rect( $p[0] - 2.8, $p[1] - 2.8, 5.6, 5.6, '#ffffff' );
		}
	}
	// A parasol, for scale.
	if ( $w >= 120 && $d >= 96 ) {
		$r  = 38;
		$cx = floor( $w * 0.3 );
		$cy = floor( $d * 0.5 );
		$s .= '<circle cx="' . ( $cx + 9 ) . '" cy="' . ( $cy + 10 ) . '" r="36" fill="#000" opacity=".28"/>';
		for ( $i = 0; $i < 8; $i++ ) {
			$a  = ( $i * 45 + 22.5 ) * 0.0174533;
			$b  = ( $i * 45 + 67.5 ) * 0.0174533;
			$s .= '<path d="M' . $cx . ' ' . $cy . 'L' . tread_n( $cx + $r * cos( $a ) ) . ' ' . tread_n( $cy + $r * sin( $a ) ) . 'L' . tread_n( $cx + $r * cos( $b ) ) . ' ' . tread_n( $cy + $r * sin( $b ) ) . 'Z" fill="' . ( $i % 2 ? '#ffffff' : ( $i > 2 && $i < 7 ? '#f6f0df' : '#e6e2d6' ) ) . '"/>';
		}
		$s .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="2.6" fill="#33413a"/>';
	}
	// Roof edge and its shadow on the deck.
	$s .= tread_rect( -1500, 0, 3400, 9, '#0e1f16', ' opacity=".28"' );
	$s .= tread_rect( -1500, -600, 3400, 594, '#47505a' );
	for ( $y = -16; $y > -130; $y -= 10 ) {
		$s .= tread_rect( -1500, $y, 3400, 1.2, '#39414a' );
	}
	$s .= tread_rect( -1500, -7, 3400, 7, '#eef0ee' );
	// Tape measures.
	$ty = $d + $run + 20;
	$s .= tread_tape( 0, $ty, $w, false ) . tread_tape( $w + 26, 0, $d, true );
	$s .= tread_tag( $w / 2, $ty + 4, $deck['width'] . ' ft', $fs ) . tread_tag( $w + 30, $d / 2, $deck['depth'] . ' ft', $fs );
	return $s . '</svg>';
}

/** A yellow tape with a mark every foot. */
function tread_tape( $x, $y, $len, $down ) {
	$s = $down ? tread_rect( $x, $y, 8, $len, '#ffd21f' ) : tread_rect( $x, $y, $len, 8, '#ffd21f' );
	for ( $i = 12; $i < $len; $i += 12 ) {
		$t  = 0 === $i % 48 ? 7 : 4;
		$s .= $down ? tread_rect( $x, $y + $i, $t, 0.9, '#1a1f1c' ) : tread_rect( $x + $i, $y, 0.9, $t, '#1a1f1c' );
	}
	return $s;
}

/** A size label. */
function tread_tag( $cx, $cy, $text, $fs ) {
	$w = $fs * ( strlen( $text ) * 0.56 + 0.9 );
	return tread_rect( $cx - $w / 2, $cy - $fs * 0.75, $w, $fs * 1.5, '#ffd21f', ' rx="2"' ) . '<text x="' . tread_n( $cx ) . '" y="' . tread_n( $cy + $fs * 0.35 ) . '" font-size="' . $fs . '" font-weight="700" text-anchor="middle" fill="#1a1f1c">' . $text . '</text>';
}

/** Plain words for a deck. */
function tread_describe( $deck ) {
	$materials = tread_materials();
	return sprintf(
		/* translators: 1: width, 2: depth, 3: material, 4: height */
		__( '%1$d by %2$d ft deck in %3$s, %4$d in off the ground', 'tread-planner' ),
		$deck['width'],
		$deck['depth'],
		strtolower( $materials[ $deck['material'] ] ),
		$deck['height']
	);
}
