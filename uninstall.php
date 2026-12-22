<?php
/**
 * Remove this plugin's saved settings when it is deleted.
 *
 * WordPress runs this once, so a network needs every site cleared here. Settings
 * from the older Duplicate Detector plugin don't belong to this file and stay in
 * place. One-time save approvals have random names and expire after five minutes,
 * so WordPress's own cleanup of expired transients removes them.
 *
 * @package RanDuplicateDetector
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	$ran_duplicate_detector_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $ran_duplicate_detector_site_ids as $ran_duplicate_detector_site_id ) {
		switch_to_blog( $ran_duplicate_detector_site_id );
		delete_option( 'ran_duplicate_detector_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'ran_duplicate_detector_settings' );
}
