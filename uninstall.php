<?php
/**
 * Removes the plugin's settings when it is deleted from the Plugins screen,
 * from every site on a multisite network.
 *
 * @package InspireCookieBanner
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $icb_site_id ) {
		switch_to_blog( $icb_site_id );
		delete_option( 'icb_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'icb_settings' );
}
