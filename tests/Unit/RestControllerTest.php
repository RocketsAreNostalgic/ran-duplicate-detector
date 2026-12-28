<?php
/**
 * REST controller tests.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RAN\DuplicateDetector\DuplicateMatcher;
use RAN\DuplicateDetector\RestController;
use RAN\DuplicateDetector\SaveGuard;
use RAN\DuplicateDetector\Settings;
use WP_Error;
use WP_REST_Request;

/** Covers request validation and the REST argument schema. */
final class RestControllerTest extends TestCase {
	/**
	 * Creates a REST controller for direct validation checks.
	 *
	 * @return RestController Controller under test.
	 */
	private function controller(): RestController {
		$settings = new Settings();

		$matcher = new DuplicateMatcher( $settings );

		return new RestController( $settings, $matcher, new SaveGuard( $settings, $matcher ) );
	}

	/** Rejects blank and oversized titles with the plugin's translated client error. */
	public function test_title_validation_returns_a_translated_client_error(): void {
		$controller = $this->controller();
		$request    = new WP_REST_Request();

		$blank_error = $controller->validate_title( '   ', $request, 'title' );
		$long_error  = $controller->validate_title( str_repeat( 'a', 256 ), $request, 'title' );

		self::assertInstanceOf( WP_Error::class, $blank_error );
		self::assertSame( 'ran_duplicate_detector_invalid_title', $blank_error->get_error_code() );
		self::assertSame( 400, $blank_error->get_error_data()['status'] );
		self::assertInstanceOf( WP_Error::class, $long_error );
		self::assertTrue( $controller->validate_title( 'A valid title', $request, 'title' ) );
	}

	/** Publishes title, post type, and non-negative post ID schemas on the route. */
	public function test_route_declares_the_request_schema(): void {
		$GLOBALS['ran_duplicate_detector_test_routes'] = array();
		$controller                                    = $this->controller();

		$controller->register_routes();
		$route = $GLOBALS['ran_duplicate_detector_test_routes'][0]['args'];

		self::assertSame( 'string', $route['args']['title']['schema']['type'] );
		self::assertSame( 1, $route['args']['title']['schema']['minLength'] );
		self::assertSame( 255, $route['args']['title']['schema']['maxLength'] );
		self::assertSame( 'string', $route['args']['post_type']['schema']['type'] );
		self::assertSame( 0, $route['args']['post_id']['minimum'] );
		self::assertSame( 0, $route['args']['post_id']['schema']['minimum'] );
		$override_route = $GLOBALS['ran_duplicate_detector_test_routes'][1];
		self::assertSame( '/override', $override_route['route'] );
		self::assertSame( $route['args'], $override_route['args']['args'] );
	}
}
