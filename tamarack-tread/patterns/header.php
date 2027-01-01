<?php
/**
 * Title: Header
 * Slug: tamarack-tread/header
 * Inserter: no
 */
$links = array(
	__( 'Plan a deck', 'tamarack-tread' ) => home_url( '/' ),
	__( 'Projects', 'tamarack-tread' )    => get_post_type_archive_link( 'tread_project' ),
	__( 'Towns', 'tamarack-tread' )       => get_post_type_archive_link( 'tread_town' ),
	__( 'How we build', 'tamarack-tread' ) => tamarack_page( 'how-we-build' ),
	__( 'Get a quote', 'tamarack-tread' ) => tamarack_page( 'quote' ),
);
?>
<!-- wp:paragraph {"className":"sample-note"} -->
<p class="sample-note"><?php esc_html_e( 'Sample site for a made-up company. Its projects, prices and towns are invented.', 'tamarack-tread' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:group {"align":"full","className":"site-head","layout":{"type":"constrained","contentSize":"1240px"}} -->
<div class="wp-block-group alignfull site-head"><!-- wp:group {"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} -->
<div class="wp-block-group"><!-- wp:site-title {"level":0} /-->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap"},"style":{"spacing":{"blockGap":"28px"}}} -->
<div class="wp-block-group"><!-- wp:navigation {"overlayMenu":"mobile","ariaLabel":"Main","layout":{"type":"flex"},"style":{"spacing":{"blockGap":"24px"}}} -->
<?php foreach ( $links as $label => $url ) : ?>
<!-- wp:navigation-link <?php echo wp_json_encode( array( 'label' => $label, 'url' => esc_url( $url ), 'kind' => 'custom' ) ); ?> /-->
<?php endforeach; ?>
<!-- /wp:navigation -->
<!-- wp:paragraph {"className":"is-phone"} -->
<p class="is-phone"><a href="tel:+15555550142" aria-label="<?php esc_attr_e( 'Call 555-555-0142', 'tamarack-tread' ); ?>"><span class="on-desk">555-555-0142</span><span class="on-phone"><?php esc_html_e( 'Call', 'tamarack-tread' ); ?></span></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
