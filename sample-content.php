<?php
/**
 * Fills a fresh WordPress with the sample company's pages. Safe to run once only.
 */
if ( ! defined( 'ABSPATH' ) ) {
	require '/wordpress/wp-load.php';
}
if ( get_page_by_path( 'quote' ) ) {
	return;
}
foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'any', 'numberposts' => -1 ) ) as $old ) {
	wp_delete_post( $old->ID, true );
}
update_option( 'blogname', 'Tamarack & Tread' );
update_option( 'blogdescription', 'Decks, drawn to scale' );
update_option( 'blog_public', '0' );
update_option( 'timezone_string', 'America/Chicago' );
update_option( 'permalink_structure', '/%postname%/' );
$GLOBALS['wp_rewrite']->init();
tread_register_types();

$p = function ( $paragraphs ) {
	return implode( "\n\n", array_map( function ( $t ) {
		return '## ' === substr( $t, 0, 3 )
			? "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . substr( $t, 3 ) . "</h2>\n<!-- /wp:heading -->"
			: "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->";
	}, $paragraphs ) );
};
$add = function ( $type, $title, $content, $more = array() ) {
	return wp_insert_post( wp_slash( array_merge( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content ), $more ) ) );
};

$towns = array();
foreach ( array(
	array( 'Brackwater', 4, 200, 'Our yard is here, so Brackwater jobs start first thing and need no haulage.', array( 'The old mill streets sit on clay that holds water, so we dig footings deeper here and bed them on gravel.', 'Most back yards in the mill rows are narrow. We cut boards at the yard and carry them through the house side by side.' ) ),
	array( 'Alder Falls', 14, 20, 'Steep lots above the river, and decks that need tall posts.', array( 'The lots above the falls drop away fast. Most decks here stand four or five feet up at the front, with a full flight of steps.', 'Spray and shade keep boards damp, so we leave wider gaps and steer people away from untreated cedar on the north side.' ) ),
	array( 'Corriemoor', 24, 112, 'Open, windy ground and plenty of room for a wide deck.', array( 'There is little shelter on the moor road. We bolt the railing posts through the frame instead of screwing them to the face.', 'Lots are wide, so long decks along the back of the house work well here.' ) ),
	array( 'Dunlin Bay', 31, 145, 'Salt air by the water, so the fixings matter as much as the boards.', array( 'Ordinary screws rust in a few seasons beside the bay. We use stainless steel for every fixing within half a mile of the water.', 'Composite sells well here because salt is hard on stain.' ) ),
	array( 'Eastmarch', 38, 62, 'New streets where builders left a door and a drop.', array( 'Many of the newer houses came with a patio door and a temporary step. We can reuse the builder’s ledger if it is bolted, and we check that first.' ) ),
	array( 'Fennick', 43, 300, 'The edge of our area. We book Fennick jobs back to back.', array( 'It is a long drive with a loaded trailer, so we group Fennick jobs into the same month to keep the price down.' ) ),
) as $t ) {
	$towns[ $t[0] ] = $add( 'tread_town', $t[0], $p( array_merge( array( $t[3] ), $t[4] ) ), array( 'post_name' => sanitize_title( $t[0] ), 'post_excerpt' => $t[3], 'meta_input' => array( 'tread_minutes' => $t[1], 'tread_bearing' => $t[2] ) ) );
}

$day = 0;
foreach ( array(
	array( 'A deck around the back of a mill house', 'Brackwater', 14, 10, 18, 'cedar', 'out', 7, array( 'The side passage was 31 inches wide, so nothing longer than ten feet could come through flat. We turned the boards to run out from the house, which let us use ten-foot lengths with no joints.', '## What we found', 'The old patio drained toward the wall. We lifted two rows of slabs and cut a gravel channel before the frame went in.' ) ),
	array( 'Twenty feet above the falls road', 'Alder Falls', 20, 14, 58, 'composite', 'along', 12, array( 'The yard falls nearly five feet across the width of the deck. Six posts carry it, and the steps come down on the side with the gentler slope.', '## What changed on the way', 'The first footing hole hit rock at 20 inches. We pinned that post to the rock and the inspector signed it off the same week.' ) ),
	array( 'A long, low deck on the moor road', 'Corriemoor', 30, 10, 12, 'treated', 'along', 8, array( 'Three rooms open onto one deck, so nobody has to walk around. At a foot off the ground it needs one step and no railing.', '## Why pine', 'At 300 square feet the decking was the biggest line on the bill. Pressure-treated pine kept the whole job inside the budget, and the owners stain it themselves.' ) ),
	array( 'Diagonal boards by the water', 'Dunlin Bay', 16, 16, 30, 'composite', 'diagonal', 11, array( 'A square deck can look like a stage. Laying the boards on the diagonal points them at the water instead.', '## The cost of the angle', 'Diagonal boards need joists 12 inches apart and waste more material at the edges. It added a day and a half.' ) ),
	array( 'A first deck for a new house', 'Eastmarch', 12, 12, 24, 'treated', 'along', 6, array( 'The house came with a patio door two feet above bare soil. This is the smallest deck we would put a table on, and it fits one with four chairs.', '## Kept from the builder', 'The ledger was already bolted to the wall. We checked every bolt, replaced two and kept the rest.' ) ),
	array( 'Cedar steps and a place to sit', 'Fennick', 18, 12, 36, 'cedar', 'along', 9, array( 'The owners wanted somewhere to sit in the evening sun, which reaches only the far corner of the yard. The deck comes out to meet it.', '## Looking after it', 'They oil it each May. It takes one morning and about a gallon.' ) ),
) as $j ) {
	$add( 'tread_project', $j[0], $p( $j[8] ), array(
		'post_excerpt' => sprintf( 'A %d by %d ft %s deck in %s, drawn to scale, with what we found and how long it took.', $j[2], $j[3], $j[5], $j[1] ),
		'post_date'    => gmdate( 'Y-m-d H:i:s', strtotime( '2026-10-20 15:00:00' ) - 86400 * 19 * $day++ ),
		'meta_input'   => array( 'tread_town' => $towns[ $j[1] ], 'tread_width' => $j[2], 'tread_depth' => $j[3], 'tread_height' => $j[4], 'tread_material' => $j[5], 'tread_boards' => $j[6], 'tread_days' => $j[7] ),
	) );
}

$add( 'page', 'Get a quote', '<!-- wp:tread/quote-form /-->', array( 'post_name' => 'quote', 'page_template' => 'page-wide', 'post_excerpt' => 'Send us your deck plan. We reply by email with a time to measure up.' ) );
$add( 'page', 'How we build', $p( array(
	'A deck fails from underneath. Most of what we do is out of sight by the time you put a chair on it.',
	'## Footings', 'We dig below the frost line for your town and pour concrete on undisturbed ground. If the ground is soft we go wider, and we tell you before we do.',
	'## Where it meets the house', 'The ledger is bolted through to the frame of the house, never nailed. Flashing goes over it and under the siding, so water runs out instead of in.',
	'## Joists', 'Sixteen inches apart for straight boards and twelve for diagonal ones. We tape the tops so water cannot sit in the screw holes.',
	'## Boards', 'An eighth of an inch between boards, so leaves stay on top and rain goes through. We lay the best faces where you will see them from the door.',
) ), array( 'post_name' => 'how-we-build', 'post_excerpt' => 'How we dig, frame, flash and board a deck so that it lasts.' ) );

ob_start();
include get_theme_file_path( 'patterns/home.php' );
$home = $add( 'page', 'Home', trim( ob_get_clean() ), array( 'post_name' => 'home', 'post_excerpt' => 'Plan a deck online, see it drawn to scale and get a ballpark price. A sample site for a made-up deck builder.' ) );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );
flush_rewrite_rules();
