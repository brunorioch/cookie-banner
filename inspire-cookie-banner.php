<?php
/**
 * Plugin Name:       INSPIRE Cookie Banner
 * Description:       Cookie consent banner with Google Consent Mode v2 and Google Tag Manager. Nothing optional loads until a visitor opts in.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            INSPIRE
 * Author URI:        https://inspiredm.co.uk
 * License:           GPL-2.0-or-later
 * Text Domain:       inspire-cookie-banner
 */

defined( 'ABSPATH' ) || exit;

define( 'ICB_VERSION', '1.0.1' );
define( 'ICB_FILE', __FILE__ );
define( 'ICB_DIR', plugin_dir_path( __FILE__ ) );
define( 'ICB_URL', plugin_dir_url( __FILE__ ) );
define( 'ICB_OPTION', 'icb_settings' );

require_once ICB_DIR . 'includes/class-icb-settings.php';
require_once ICB_DIR . 'includes/class-icb-frontend.php';

ICB_Settings::init();
ICB_Frontend::init();

/**
 * Settings link on the Plugins screen.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		$url = admin_url( 'options-general.php?page=inspire-cookie-banner' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'inspire-cookie-banner' ) . '</a>' );
		return $links;
	}
);
