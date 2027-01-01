<?php
/**
 * Receiving and listing quote requests.
 *
 * @package TreadPlanner
 */

defined( 'ABSPATH' ) || exit;

/** Read the deck from planner-style field names. */
function tread_deck_from( $source ) {
	$raw = array();
	foreach ( array( 'width', 'depth', 'height', 'material', 'boards' ) as $key ) {
		if ( isset( $source[ 'tread_' . $key ] ) && is_scalar( $source[ 'tread_' . $key ] ) ) {
			$raw[ $key ] = sanitize_text_field( wp_unslash( (string) $source[ 'tread_' . $key ] ) );
		}
	}
	return tread_clean_deck( $raw );
}

add_action( 'admin_post_tread_quote', 'tread_receive_quote' );
add_action( 'admin_post_nopriv_tread_quote', 'tread_receive_quote' );

/** Check a request, save it, email the owner, then send the visitor back. */
function tread_receive_quote() {
	$text = function ( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked below.
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) ) : '';
	};
	$page = wp_validate_redirect( $text( 'tread_page' ), home_url( '/' ) );
	$page = remove_query_arg( array( 'tread_sent', 'tread_back' ), $page );

	// A field people never see. Bots fill it in; tell them nothing.
	if ( '' !== $text( 'tread_website' ) ) {
		wp_safe_redirect( $page );
		exit;
	}

	$values = array(
		'name'  => mb_substr( sanitize_text_field( $text( 'tread_name' ) ), 0, 120 ),
		'email' => sanitize_email( $text( 'tread_email' ) ),
		'phone' => mb_substr( sanitize_text_field( $text( 'tread_phone' ) ), 0, 40 ),
		'place' => mb_substr( sanitize_text_field( $text( 'tread_place' ) ), 0, 80 ),
		'notes' => mb_substr( $text( 'tread_notes' ), 0, 2000 ),
		'deck'  => tread_deck_from( $_POST ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
	);

	$errors = array();
	if ( ! isset( $_POST['tread_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tread_nonce'] ), 'tread_quote' ) ) {
		$errors['form'] = __( 'This page was open for a long time, so we could not send it. Please press Send again.', 'tread-planner' );
	}
	if ( '' === $values['name'] ) {
		$errors['name'] = __( 'Enter your name.', 'tread-planner' );
	}
	if ( ! is_email( $values['email'] ) ) {
		$errors['email']  = __( 'Enter an email address we can reply to, like name@example.com.', 'tread-planner' );
		$values['email'] = sanitize_text_field( $text( 'tread_email' ) );
	}

	if ( $errors ) {
		$key = wp_generate_password( 20, false );
		set_transient( 'tread_back_' . $key, compact( 'errors', 'values' ), 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'tread_back', $key, $page ) . '#tread-quote' );
		exit;
	}

	$estimate = tread_estimate( $values['deck'], tread_rates() );
	$id       = wp_insert_post(
		array(
			'post_type'   => 'tread_quote',
			'post_status' => 'private',
			'post_title'  => $values['name'],
			'meta_input'  => array( '_tread_quote' => wp_slash( $values + array( 'estimate' => $estimate ) ) ),
		)
	);
	if ( ! $id ) {
		wp_die( esc_html__( 'Sorry, your request was not saved. Please call us instead.', 'tread-planner' ), '', array( 'back_link' => true ) );
	}
	wp_mail(
		get_option( 'admin_email' ),
		/* translators: %s: name */
		sprintf( __( 'Quote request from %s', 'tread-planner' ), $values['name'] ),
		tread_quote_text( $id ),
		array( 'Reply-To: ' . $values['email'] )
	);
	wp_safe_redirect( add_query_arg( 'tread_sent', '1', $page ) . '#tread-quote' );
	exit;
}

/** One request as plain text. */
function tread_quote_text( $id ) {
	$q = get_post_meta( $id, '_tread_quote', true );
	if ( ! is_array( $q ) ) {
		return '';
	}
	$directions = tread_directions();
	$lines      = array(
		__( 'Name', 'tread-planner' )      => $q['name'],
		__( 'Email', 'tread-planner' )     => $q['email'],
		__( 'Phone', 'tread-planner' )     => $q['phone'],
		__( 'Town', 'tread-planner' )      => $q['place'],
		__( 'Deck', 'tread-planner' )      => tread_describe( $q['deck'] ),
		__( 'Boards run', 'tread-planner' ) => strtolower( $directions[ $q['deck']['boards'] ] ),
		__( 'Ballpark', 'tread-planner' )  => tread_price_range( $q['estimate'] ),
		__( 'Notes', 'tread-planner' )     => $q['notes'],
	);
	$text = '';
	foreach ( array_filter( $lines, 'strlen' ) as $label => $value ) {
		$text .= $label . ': ' . $value . "\n";
	}
	return $text;
}

/** "$9,900 to $12,600". */
function tread_price_range( $estimate ) {
	/* translators: 1: low price, 2: high price */
	return sprintf( __( '$%1$s to $%2$s', 'tread-planner' ), number_format( $estimate['low'] ), number_format( $estimate['high'] ) );
}

add_filter(
	'manage_tread_quote_posts_columns',
	function () {
		return array(
			'cb'            => '<input type="checkbox">',
			'title'         => __( 'Name', 'tread-planner' ),
			'tread_contact' => __( 'Contact', 'tread-planner' ),
			'tread_deck'    => __( 'Deck', 'tread-planner' ),
			'tread_price'   => __( 'Ballpark', 'tread-planner' ),
			'date'          => __( 'Received', 'tread-planner' ),
		);
	}
);
add_action(
	'manage_tread_quote_posts_custom_column',
	function ( $column, $id ) {
		$q = get_post_meta( $id, '_tread_quote', true );
		if ( ! is_array( $q ) ) {
			return;
		}
		if ( 'tread_contact' === $column ) {
			echo '<a href="' . esc_url( 'mailto:' . $q['email'] ) . '">' . esc_html( $q['email'] ) . '</a><br>' . esc_html( trim( $q['phone'] . ' ' . $q['place'] ) );
		} elseif ( 'tread_deck' === $column ) {
			echo esc_html( tread_describe( $q['deck'] ) );
		} elseif ( 'tread_price' === $column ) {
			echo esc_html( tread_price_range( $q['estimate'] ) );
		}
	},
	10,
	2
);
add_action(
	'add_meta_boxes_tread_quote',
	function () {
		add_meta_box(
			'tread-request',
			__( 'Request', 'tread-planner' ),
			function ( $post ) {
				$q = get_post_meta( $post->ID, '_tread_quote', true );
				echo '<p style="font-size:14px;line-height:1.7">' . nl2br( esc_html( tread_quote_text( $post->ID ) ) ) . '</p>';
				if ( is_array( $q ) ) {
					echo '<div style="max-width:420px">' . tread_plan_svg( $q['deck'], 'tread-admin-clip', tread_describe( $q['deck'] ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from clean numbers.
				}
			},
			'tread_quote',
			'normal',
			'high'
		);
	}
);
