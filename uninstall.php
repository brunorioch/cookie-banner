<?php
/**
 * Removes the plugin's settings when it is deleted from the Plugins screen.
 *
 * @package InspireCookieBanner
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'icb_settings' );
