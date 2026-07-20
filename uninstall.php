<?php
/**
 * Uninstall RAN Duplicate Detector.
 *
 * @package RanDuplicateDetector
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'ran_duplicate_detector_settings' );
