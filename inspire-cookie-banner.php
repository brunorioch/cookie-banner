<?php
/**
 * Plugin Name:       INSPIRE Cookie Banner
 * Description:       Cookie consent banner with Google Consent Mode v2 and Google Tag Manager. Nothing optional loads until a visitor opts in.
 * Version:           1.2.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Update URI:        https://github.com/brunorioch/cookie-banner
 * Author:            INSPIRE
 * Author URI:        https://inspiredm.co.uk
 * License:           GPL-2.0-or-later
 * Text Domain:       inspire-cookie-banner
 */

defined( 'ABSPATH' ) || exit;

define( 'ICB_VERSION', '1.2.0' );
define( 'ICB_FILE', __FILE__ );
define( 'ICB_DIR', plugin_dir_path( __FILE__ ) );
define( 'ICB_URL', plugin_dir_url( __FILE__ ) );
define( 'ICB_OPTION', 'icb_settings' );

/**
 * GitHub repository the plugin updates from. Each site checks it for new
 * releases and shows the normal "Update available" notice in WP Admin.
 */
define( 'ICB_UPDATE_REPO', 'https://github.com/brunorioch/cookie-banner/' );

require_once ICB_DIR . 'includes/class-icb-settings.php';
require_once ICB_DIR . 'includes/class-icb-frontend.php';

ICB_Settings::init();
ICB_Frontend::init();

/**
 * Self-updates from GitHub releases (Plugin Update Checker library, same
 * version as INSPIRE Mobile Nav).
 *
 * To release: bump the Version header and ICB_VERSION, then publish a GitHub
 * release tagged e.g. v1.1.1 with inspire-cookie-banner.zip attached. The zip
 * must unpack to an inspire-cookie-banner/ folder. For a private repo, add
 * define( 'ICB_GITHUB_TOKEN', '...' ); to the site's wp-config.php.
 */
function icb_init_updater() {
	if ( ! file_exists( ICB_DIR . 'lib/plugin-update-checker/plugin-update-checker.php' ) ) {
		return;
	}
	require_once ICB_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';

	$checker = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
		ICB_UPDATE_REPO,
		ICB_FILE,
		'inspire-cookie-banner'
	);
	// Use the zip attached to the release, which unpacks to the right folder name.
	// GitHub's own source zip would unpack to cookie-banner-<tag>/ instead.
	$checker->getVcsApi()->enableReleaseAssets( '/inspire-cookie-banner.*\.zip($|[?&#])/i' );

	if ( defined( 'ICB_GITHUB_TOKEN' ) && ICB_GITHUB_TOKEN ) {
		$checker->setAuthentication( ICB_GITHUB_TOKEN );
	}
}
icb_init_updater();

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
