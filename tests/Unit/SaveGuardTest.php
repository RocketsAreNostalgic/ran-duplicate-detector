<?php
/**
 * Save safeguard tests.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RAN\DuplicateDetector\DuplicateMatcher;
use RAN\DuplicateDetector\SaveGuard;
use RAN\DuplicateDetector\Settings;
use WP_Error;
use WP_REST_Request;

/** Covers the one-time exact-match approval path. */
final class SaveGuardTest extends TestCase {
	/** Resets the WordPress and database doubles. */
	protected function setUp(): void {
		parent::setUp();
		$GLOBALS['ran_duplicate_detector_test_options']     = array(
			'ran_duplicate_detector_settings' => array(
				'post_types'          => array( 'post' ),
				'isolated_post_types' => array(),
				'pre_save_guard'      => true,
			),
		);
		$GLOBALS['ran_duplicate_detector_test_posts']       = array(
			42 => array(
				'title'  => 'Summer Show',
				'type'   => 'post',
				'status' => 'publish',
			),
		);
		$GLOBALS['ran_duplicate_detector_test_readable']    = array();
		$GLOBALS['ran_duplicate_detector_test_editable']    = array();
		$GLOBALS['ran_duplicate_detector_test_transients']  = array();
		$GLOBALS['ran_duplicate_detector_test_user_id']     = 7;
		$GLOBALS['ran_duplicate_detector_test_token_count'] = 0;
		$GLOBALS['ran_duplicate_detector_test_filters']     = array();
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Matcher reads wpdb.
		$GLOBALS['wpdb'] = new MatcherDatabaseDouble( array( array( 42 ), array() ) );
	}

	/** Cleans up the fake database. */
	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'], $GLOBALS['ran_duplicate_detector_test_post_types'] );
		parent::tearDown();
	}

	/**
	 * Creates a guard using the current matcher double.
	 *
	 * @return SaveGuard Guard under test.
	 */
	private function guard(): SaveGuard {
		$settings = new Settings();

		return new SaveGuard( $settings, new DuplicateMatcher( $settings ) );
	}

	/**
	 * Creates a REST save request.
	 *
	 * @param int    $post_id Saved post ID, or zero for a new post.
	 * @param string $token   One-time approval sent with the save.
	 * @return WP_REST_Request Save request.
	 */
	private function request( int $post_id, string $token = '' ): WP_REST_Request {
		$request = new WP_REST_Request();
		$request->set_param( 'id', $post_id );
		$request->set_header( 'X-RAN-Duplicate-Detector-Override', $token );

		return $request;
	}

	/** Registers the core two-argument filter and binds its post type for creates. */
	public function test_registration_binds_the_post_type_to_core_two_argument_filter(): void {
		$guard = $this->guard();
		$guard->add_save_filters();

		self::assertCount( 1, $GLOBALS['ran_duplicate_detector_test_filters'] );
		$filter = $GLOBALS['ran_duplicate_detector_test_filters'][0];
		self::assertSame( 'rest_pre_insert_post', $filter['hook_name'] );
		self::assertSame( 2, $filter['accepted_args'] );

		$prepared = (object) array( 'post_title' => 'Summer Show' );
		$blocked  = $filter['callback']( $prepared, new WP_REST_Request() );
		self::assertInstanceOf( WP_Error::class, $blocked );
	}

	/** Guards a custom post type that's registered after the plugin loads. */
	public function test_custom_post_type_registered_on_init_requires_confirmation(): void {
		$GLOBALS['ran_duplicate_detector_test_options']['ran_duplicate_detector_settings']['post_types'] = array( 'post', 'book' );
		$GLOBALS['ran_duplicate_detector_test_post_types'] = array( 'post' => 'post' );

		$this->guard()->register();
		self::assertSame( array( 'rest_api_init' ), array_column( $GLOBALS['ran_duplicate_detector_test_filters'], 'hook_name' ) );

		// WordPress runs init, then rest_api_init.
		$GLOBALS['ran_duplicate_detector_test_post_types']['book'] = 'book';
		$GLOBALS['ran_duplicate_detector_test_filters'][0]['callback']();

		$filters = array_column( $GLOBALS['ran_duplicate_detector_test_filters'], 'callback', 'hook_name' );
		self::assertArrayHasKey( 'rest_pre_insert_post', $filters );
		self::assertArrayHasKey( 'rest_pre_insert_book', $filters );

		$blocked = $filters['rest_pre_insert_book']( (object) array( 'post_title' => 'Summer Show' ), new WP_REST_Request() );
		self::assertInstanceOf( WP_Error::class, $blocked );
		self::assertSame( 'ran_duplicate_detector_exact_duplicate', $blocked->get_error_code() );
	}

	/** Lets a save through when it has no title, even if another post is untitled. */
	public function test_saves_without_a_title_are_not_blocked(): void {
		$GLOBALS['ran_duplicate_detector_test_posts'][42]['title'] = '';

		foreach ( array( array(), array( 'post_title' => '' ), array( 'post_title' => ' ' ) ) as $fields ) {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Matcher reads wpdb.
			$GLOBALS['wpdb'] = new MatcherDatabaseDouble( array( array( 42 ), array() ) );
			$prepared        = (object) $fields;

			self::assertSame( $prepared, $this->guard()->validate_rest_save( $prepared, new WP_REST_Request(), 'post' ) );
		}
	}

	/**
	 * Checks the stored title only when a save without one takes a draft live.
	 *
	 * @dataProvider saves_without_a_title
	 *
	 * @param string               $stored_status Status before the save.
	 * @param array<string, mixed> $fields        Fields sent in the save.
	 * @param bool                 $blocked       Whether the save needs confirmation.
	 */
	public function test_stored_title_is_checked_when_a_draft_goes_live( string $stored_status, array $fields, bool $blocked ): void {
		$GLOBALS['ran_duplicate_detector_test_posts'][43] = array(
			'title'  => 'Summer Show',
			'type'   => 'post',
			'status' => $stored_status,
		);

		$result = $this->guard()->validate_rest_save( (object) $fields, $this->request( 43 ), 'post' );

		self::assertSame( $blocked, $result instanceof WP_Error );
	}

	/**
	 * Checks a title that a save sends only if it's new, or the save takes the post live.
	 *
	 * @dataProvider saves_with_a_title
	 *
	 * @param string               $stored_title  Title before the save.
	 * @param string               $stored_status Status before the save.
	 * @param array<string, mixed> $fields        Fields sent in the save.
	 * @param bool                 $blocked       Whether the save needs confirmation.
	 */
	public function test_sent_title_is_checked_unless_it_is_unchanged( string $stored_title, string $stored_status, array $fields, bool $blocked ): void {
		$GLOBALS['ran_duplicate_detector_test_posts'][42]['title'] = $fields['post_title'];
		$GLOBALS['ran_duplicate_detector_test_posts'][43]          = array(
			'title'  => $stored_title,
			'type'   => 'post',
			'status' => $stored_status,
		);

		$result = $this->guard()->validate_rest_save( (object) $fields, $this->request( 43 ), 'post' );

		self::assertSame( $blocked, $result instanceof WP_Error );
	}

	/**
	 * Lists saves that send a title another post already has.
	 *
	 * @return array<string, array{string, string, array<string, mixed>, bool}> Stored title and status, fields sent, and whether it's blocked.
	 */
	public static function saves_with_a_title(): array {
		$title   = array( 'post_title' => 'Summer Show' );
		$publish = $title + array( 'post_status' => 'publish' );

		return array(
			'unchanged on a published post' => array( 'Summer Show', 'publish', $publish, false ),
			'unchanged on a draft'          => array( 'Summer Show', 'draft', $title, false ),
			'unchanged but stored escaped'  => array( 'Food &amp; Drink', 'publish', array( 'post_title' => 'Food & Drink' ), false ),
			'unchanged, publish a draft'    => array( 'Summer Show', 'draft', $publish, true ),
			'changed on a published post'   => array( 'Winter Show', 'publish', $title, true ),
			'changed on a draft'            => array( 'Winter Show', 'draft', $title, true ),
			'only a symbol changed'         => array( 'C++', 'publish', array( 'post_title' => 'C#' ), true ),
			'emoji added to an empty title' => array( '', 'publish', array( 'post_title' => '🚀' ), true ),
			'first title of a new post'     => array( 'Auto Draft', 'auto-draft', $title, true ),
			'new post named "Auto Draft"'   => array( 'Auto Draft', 'auto-draft', array( 'post_title' => 'Auto Draft' ), true ),
		);
	}

	/**
	 * Lists saves of an existing duplicate that don't send its title.
	 *
	 * @return array<string, array{string, array<string, mixed>, bool}> Stored status, fields sent, and whether it's blocked.
	 */
	public static function saves_without_a_title(): array {
		return array(
			'publish a draft'         => array( 'draft', array( 'post_status' => 'publish' ), true ),
			'schedule a draft'        => array( 'draft', array( 'post_status' => 'future' ), true ),
			'publish a pending post'  => array( 'pending', array( 'post_status' => 'publish' ), true ),
			'publish a private post'  => array( 'private', array( 'post_status' => 'publish' ), true ),
			'publish a trashed post'  => array( 'trash', array( 'post_status' => 'publish' ), true ),
			'publish an untitled one' => array( 'auto-draft', array( 'post_status' => 'publish' ), false ),
			'edit a draft'            => array( 'draft', array( 'post_content' => 'New' ), false ),
			'edit a published post'   => array( 'publish', array( 'post_content' => 'New' ), false ),
			'update a published post' => array( 'publish', array( 'post_status' => 'publish' ), false ),
			'publish a scheduled one' => array( 'future', array( 'post_status' => 'publish' ), false ),
			'unpublish a post'        => array( 'publish', array( 'post_status' => 'draft' ), false ),
			'publish, title removed'  => array(
				'draft',
				array(
					'post_status' => 'publish',
					'post_title'  => '',
				),
				false,
			),
		);
	}

	/** Requires and consumes an approval for an exact duplicate REST save. */
	public function test_exact_duplicate_requires_a_single_use_title_bound_override(): void {
		$guard    = $this->guard();
		$prepared = (object) array(
			'post_title' => 'Summer Show',
			'post_type'  => 'post',
		);

		$blocked = $guard->validate_rest_save( $prepared, $this->request( 0 ), 'post' );
		self::assertInstanceOf( WP_Error::class, $blocked );
		self::assertSame( 'ran_duplicate_detector_exact_duplicate', $blocked->get_error_code() );
		self::assertSame( 409, $blocked->get_error_data()['status'] );

		// Fresh matcher queries are needed for the recheck and final save.
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Matcher reads wpdb.
		$GLOBALS['wpdb'] = new MatcherDatabaseDouble( array( array( 42 ), array(), array(), array(), array( 42 ), array(), array(), array(), array( 42 ), array() ) );
		$override        = $guard->issue_override( 'Summer Show', 'post', 0 );
		self::assertIsArray( $override );
		self::assertSame( 300, $override['expires_in'] );

		$approved = $guard->validate_rest_save(
			$prepared,
			$this->request( 0, $override['token'] ),
			'post'
		);
		self::assertSame( $prepared, $approved );

		$reused = $guard->validate_rest_save(
			$prepared,
			$this->request( 0, $override['token'] ),
			'post'
		);
		self::assertInstanceOf( WP_Error::class, $reused );
	}

	/** Leaves autosaves and possible-only results alone. */
	public function test_autosaves_and_possible_matches_are_not_blocked(): void {
		$guard    = $this->guard();
		$prepared = (object) array(
			'post_title' => 'Summer Show',
			'post_type'  => 'post',
		);

		$autosave = $guard->validate_rest_save( $prepared, new WP_REST_Request( 'POST', '/wp/v2/posts/1/autosaves' ), 'post' );
		self::assertSame( $prepared, $autosave );

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Matcher reads wpdb.
		$GLOBALS['wpdb'] = new MatcherDatabaseDouble( array( array(), array( 42 ) ) );
		$possible        = $guard->validate_rest_save(
			(object) array(
				'post_title' => 'Summer Show Venue',
				'post_type'  => 'post',
			),
			new WP_REST_Request(),
			'post'
		);
		self::assertNotInstanceOf( WP_Error::class, $possible );
	}

	/** Keeps the content of an autosave that would publish a duplicate, but doesn't publish it. */
	public function test_an_autosave_cannot_publish_a_duplicate(): void {
		$GLOBALS['ran_duplicate_detector_test_posts'][43] = array(
			'title'  => 'Summer Show',
			'type'   => 'post',
			'status' => 'draft',
		);
		$request = new WP_REST_Request( 'POST', '/wp/v2/posts/43/autosaves' );
		$request->set_param( 'id', 43 );

		$result = $this->guard()->validate_rest_save(
			(object) array(
				'post_content' => 'New',
				'post_status'  => 'publish',
			),
			$request,
			'post'
		);

		self::assertEquals( (object) array( 'post_content' => 'New' ), $result );
	}

	/** Rejects an approval token when another editor attempts to use it. */
	public function test_override_is_bound_to_the_editor_who_confirmed_it(): void {
		$guard = $this->guard();
		// The override recheck and the attempted save each query exact then likely candidates, for published posts and then for the others.
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Matcher reads wpdb.
		$GLOBALS['wpdb'] = new MatcherDatabaseDouble( array( array( 42 ), array(), array(), array(), array( 42 ), array() ) );
		$override        = $guard->issue_override( 'Summer Show', 'post', 0 );
		self::assertIsArray( $override );

		$GLOBALS['ran_duplicate_detector_test_user_id'] = 8;
		$blocked                                        = $guard->validate_rest_save(
			(object) array(
				'post_title' => 'Summer Show',
				'post_type'  => 'post',
			),
			$this->request( 0, $override['token'] ),
			'post'
		);

		self::assertInstanceOf( WP_Error::class, $blocked );
	}

	/** Leaves normal REST saves unchanged when the setting is disabled. */
	public function test_disabled_safeguard_does_not_query_or_block_saves(): void {
		$GLOBALS['ran_duplicate_detector_test_options']['ran_duplicate_detector_settings']['pre_save_guard'] = false;
		$prepared = (object) array(
			'post_title' => 'Summer Show',
			'post_type'  => 'post',
		);

		self::assertSame( $prepared, $this->guard()->validate_rest_save( $prepared, new WP_REST_Request(), 'post' ) );
		self::assertSame( 0, count( $GLOBALS['wpdb']->prepared ) );
	}
}
