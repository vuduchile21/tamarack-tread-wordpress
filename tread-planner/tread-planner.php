<?php
/**
 * Plugin Name:       Tread Planner
 * Description:       Deck planner with live drawing and ballpark price, quote requests, project pages and town pages.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Clearbench Works
 * License:           GPL-2.0-or-later
 * Text Domain:       tread-planner
 *
 * @package TreadPlanner
 */

defined( 'ABSPATH' ) || exit;

define( 'TREAD_VERSION', '1.0.0' );
define( 'TREAD_DIR', plugin_dir_path( __FILE__ ) );
define( 'TREAD_URL', plugin_dir_url( __FILE__ ) );

require TREAD_DIR . 'inc/plan.php';
require TREAD_DIR . 'inc/content-types.php';
require TREAD_DIR . 'inc/settings.php';
require TREAD_DIR . 'inc/quotes.php';
require TREAD_DIR . 'inc/blocks.php';
require TREAD_DIR . 'inc/seo.php';

register_activation_hook(
	__FILE__,
	function () {
		tread_register_types();
		flush_rewrite_rules();
	}
);
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
