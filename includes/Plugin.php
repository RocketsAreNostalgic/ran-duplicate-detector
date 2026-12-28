<?php
/**
 * Plugin hook registration.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector;

defined( 'ABSPATH' ) || exit;

/** Registers the plugin's WordPress integrations. */
final class Plugin {
	/** Registers the plugin services. */
	public function register(): void {
		$settings = new Settings();
		$settings->register();

		$matcher = new DuplicateMatcher( $settings );
		$guard   = new SaveGuard( $settings, $matcher );
		$guard->register();
		( new RestController( $settings, $matcher, $guard ) )->register();
		( new EditorAssets( $settings ) )->register();
		( new ClassicEditor( $settings ) )->register();
	}
}
