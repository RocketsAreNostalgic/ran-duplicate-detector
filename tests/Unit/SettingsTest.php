<?php
/**
 * Settings defaults tests.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RAN\DuplicateDetector\Settings;

/** Covers stable settings defaults. */
final class SettingsTest extends TestCase {
	/** Checks posts and pages, with both options off, until someone changes that. */
	public function test_defaults_check_posts_and_pages(): void {
		self::assertSame(
			array(
				'post_types'          => array( 'post', 'page' ),
				'isolated_post_types' => array(),
				'include_drafts'      => false,
				'pre_save_guard'      => false,
			),
			Settings::defaults()
		);
	}

	/** Enables draft candidates and the exact-match confirmation safeguard when selected. */
	public function test_sanitize_enables_the_selected_candidate_scope_and_safeguard(): void {
		$settings = ( new Settings() )->sanitize(
			array(
				'post_types'          => array( 'post', 'page' ),
				'isolated_post_types' => array( 'page', 'not-a-post-type' ),
				'include_drafts'      => '1',
				'pre_save_guard'      => '1',
			)
		);

		self::assertSame( array( 'post', 'page' ), $settings['post_types'] );
		self::assertSame( array( 'page' ), $settings['isolated_post_types'] );
		self::assertTrue( $settings['include_drafts'] );
		self::assertTrue( $settings['pre_save_guard'] );
	}

	/** Offers types that only have admin screens, but not media, WordPress's own, hidden types or types without titles. */
	public function test_admin_only_post_types_can_be_chosen(): void {
		$settings = ( new Settings() )->sanitize(
			array( 'post_types' => array( 'post', 'herstory', 'booking', 'attachment', 'wp_block', 'hidden', 'untitled' ) )
		);

		self::assertSame( array( 'post', 'herstory', 'booking' ), $settings['post_types'] );
	}

	/** Leaves drafts out until an administrator opts in, whatever statuses are stored. */
	public function test_get_normalizes_existing_settings_without_drafts(): void {
		$GLOBALS['ran_duplicate_detector_test_options']['ran_duplicate_detector_settings'] = array(
			'post_types'          => array( 'post', 'page' ),
			'isolated_post_types' => array(),
			'statuses'            => array( 'publish', 'draft' ),
		);

		$settings = ( new Settings() )->get();

		self::assertSame( array( 'publish', 'future', 'pending', 'private' ), $settings['statuses'] );
		self::assertFalse( $settings['include_drafts'] );
		self::assertFalse( $settings['pre_save_guard'] );
	}

	/** Saves the defaults for a new site, and never replaces settings that are already there. */
	public function test_activate_saves_the_defaults_once(): void {
		$GLOBALS['ran_duplicate_detector_test_options'] = array();

		Settings::activate();
		self::assertSame( Settings::defaults(), $GLOBALS['ran_duplicate_detector_test_options']['ran_duplicate_detector_settings'] );

		$GLOBALS['ran_duplicate_detector_test_options']['ran_duplicate_detector_settings']['post_types'] = array( 'page' );
		Settings::activate();
		self::assertSame( array( 'page' ), ( new Settings() )->get()['post_types'] );
	}
}
