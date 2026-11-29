<?php
/**
 * TLDers Hosting Comparison uninstall.
 *
 * Settings are kept unless "Delete a TLDers plugin's data when the plugin is deleted" is ticked on the TLDers dashboard. Pages you created stay.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;


if ( ! get_option( 'tlders_delete_data' ) ) {
	return;
}

global $wpdb;
delete_option( 'tlders_compare' );
