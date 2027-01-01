<?php
/**
 * Title: Home page
 * Slug: tamarack-tread/home
 * Categories: featured
 * Block Types: core/post-content
 * Post Types: page
 */
$band = '"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80"}}},"layout":{"type":"constrained","contentSize":"1240px"}';
$pad  = 'style="padding-top:var(--wp--preset--spacing--80);padding-bottom:var(--wp--preset--spacing--80)"';
$faq  = array(
	__( 'Is the ballpark price a quote?', 'tamarack-tread' ) => __( 'No. It covers an ordinary site with good access. We give you a fixed price after we have measured and looked at the ground.', 'tamarack-tread' ),
	__( 'Do I need a permit?', 'tamarack-tread' )            => __( 'Often, yes, above all when the deck is attached to the house or well off the ground. We check with your town before we price the job, and we draw the plans it asks for.', 'tamarack-tread' ),
	__( 'Can you build over my old deck?', 'tamarack-tread' ) => __( 'Sometimes we can keep the frame. We lift a few boards on the first visit, and if the joists are sound we will say so.', 'tamarack-tread' ),
	__( 'When do I need a railing?', 'tamarack-tread' )      => __( 'The planner adds one at 24 inches. Your town may set a different height, and we build to the stricter of the two.', 'tamarack-tread' ),
);
$steps = array(
	__( 'We measure', 'tamarack-tread' )        => __( 'One visit, about an hour. We check the ground, the wall and the way in.', 'tamarack-tread' ),
	__( 'You get a fixed price', 'tamarack-tread' ) => __( 'With a drawing, a board list and a start date. It changes only if you change the deck.', 'tamarack-tread' ),
	__( 'We dig and frame', 'tamarack-tread' )  => __( 'Footings first, then the inspection if your town needs one, then the frame.', 'tamarack-tread' ),
	__( 'We lay the boards', 'tamarack-tread' ) => __( 'Most decks take one to two weeks on site. We sweep up every evening.', 'tamarack-tread' ),
);
?>
<!-- wp:tread/estimator {"heading":"<?php echo esc_attr__( 'Draw your deck and see what it costs', 'tamarack-tread' ); ?>","text":"<?php echo esc_attr__( 'Move the sizes. The boards, the steps and the price follow.', 'tamarack-tread' ); ?>","align":"full"} /-->

<!-- wp:group {<?php echo $band; // phpcs:ignore ?>} -->
<div class="wp-block-group alignfull" <?php echo $pad; // phpcs:ignore ?>><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Three kinds of decking, and what each asks of you', 'tamarack-tread' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:tread/materials /--></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","backgroundColor":"mist","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80"}}},"layout":{"type":"constrained","contentSize":"1240px"}} -->
<div class="wp-block-group alignfull has-mist-background-color has-background" <?php echo $pad; // phpcs:ignore ?>><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Decks we have built', 'tamarack-tread' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:tread/project-grid {"count":3} /-->
<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( get_post_type_archive_link( 'tread_project' ) ); ?>"><?php esc_html_e( 'See all projects', 'tamarack-tread' ); ?></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {<?php echo $band; // phpcs:ignore ?>} -->
<div class="wp-block-group alignfull" <?php echo $pad; // phpcs:ignore ?>><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'From first visit to last board', 'tamarack-tread' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:columns {"className":"steps"} -->
<div class="wp-block-columns steps"><?php foreach ( $steps as $title => $text ) : ?><!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html( $title ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php echo esc_html( $text ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --><?php endforeach; ?></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","backgroundColor":"mist","style":{"spacing":{"padding":{"top":"var:preset|spacing|80","bottom":"var:preset|spacing|80"}}},"layout":{"type":"constrained","contentSize":"1240px"}} -->
<div class="wp-block-group alignfull has-mist-background-color has-background" <?php echo $pad; // phpcs:ignore ?>><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'We build within 45 minutes of the yard', 'tamarack-tread' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:tread/service-map /--></div>
<!-- /wp:group -->

<!-- wp:group {<?php echo $band; // phpcs:ignore ?>} -->
<div class="wp-block-group alignfull" <?php echo $pad; // phpcs:ignore ?>><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Questions people ask first', 'tamarack-tread' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:group {"layout":{"type":"default"},"style":{"spacing":{"blockGap":"0"}}} -->
<div class="wp-block-group"><?php foreach ( $faq as $q => $a ) : ?><!-- wp:details -->
<details class="wp-block-details"><summary><?php echo esc_html( $q ); ?></summary><!-- wp:paragraph -->
<p><?php echo esc_html( $a ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details --><?php endforeach; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
