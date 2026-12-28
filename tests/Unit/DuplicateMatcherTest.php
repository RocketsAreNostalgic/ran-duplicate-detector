<?php
/**
 * Duplicate matcher tests.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RAN\DuplicateDetector\DuplicateMatcher;
use RAN\DuplicateDetector\Settings;

/** Covers exact-match priority and bounded likely matches. */
final class DuplicateMatcherTest extends TestCase {
	/** Resets WordPress doubles between tests. */
	protected function setUp(): void {
		parent::setUp();
		$GLOBALS['ran_duplicate_detector_test_options']   = array(
			'ran_duplicate_detector_settings' => array(
				'post_types'          => array( 'post', 'page' ),
				'isolated_post_types' => array(),
			),
		);
		$GLOBALS['ran_duplicate_detector_test_posts']     = array();
		$GLOBALS['ran_duplicate_detector_test_readable']  = array();
		$GLOBALS['ran_duplicate_detector_test_editable']  = array();
		$GLOBALS['ran_duplicate_detector_test_callbacks'] = array();
	}

	/** Cleans up the fake database. */
	protected function tearDown(): void {
		unset( $GLOBALS['wpdb'], $GLOBALS['ran_duplicate_detector_test_callbacks'] );
		parent::tearDown();
	}

	/**
	 * Returns a matcher with queued exact and likely query results.
	 *
	 * @param list<array<int, int>> $responses Queued query result IDs.
	 * @return DuplicateMatcher Matcher under test.
	 */
	private function matcher( array $responses ): DuplicateMatcher {
		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- The matcher reads the wpdb global by design.
		$GLOBALS['wpdb'] = new MatcherDatabaseDouble( $responses );
		// phpcs:enable

		return new DuplicateMatcher( new Settings() );
	}

	/**
	 * Creates one readable post fixture.
	 *
	 * @param int    $id    Post ID.
	 * @param string $title Post title.
	 * @param string $type   Post type.
	 * @param string $status Post status.
	 */
	private function post( int $id, string $title, string $type = 'post', string $status = 'publish' ): void {
		$GLOBALS['ran_duplicate_detector_test_posts'][ $id ] = array(
			'title'  => $title,
			'type'   => $type,
			'status' => $status,
		);
	}

	/** Prioritizes an old literal duplicate ahead of twenty likely matches. */
	public function test_literal_exact_matches_are_returned_before_likely_matches_and_truncation_is_reported(): void {
		$this->post( 99, 'Summer Show' );
		foreach ( range( 1, 21 ) as $id ) {
			$this->post( $id, 'Summer Show Venue ' . $id );
		}

		$matcher  = $this->matcher( array( array( 99 ), range( 1, 21 ) ) );
		$result   = $matcher->find( 'Summer Show', 'post' );
		$database = $GLOBALS['wpdb'];

		self::assertTrue( $result['truncated'] );
		self::assertCount( 21, $result['matches'] );
		self::assertSame( 99, $result['matches'][0]['id'] );
		self::assertSame( 'exact', $result['matches'][0]['match'] );
		self::assertStringContainsString( 'post_title = %s', $database->prepared[0]['query'] );
		self::assertStringContainsString( 'LIMIT 500', $database->prepared[1]['query'] );
	}

	/** Still finds literal exact matches when the title is too short for likely matching. */
	public function test_short_titles_still_receive_literal_exact_matching(): void {
		$this->post( 77, 'AB' );
		$matcher = $this->matcher( array( array( 77 ) ) );

		$result = $matcher->find( 'AB', 'post' );

		self::assertFalse( $result['too_short'] );
		self::assertFalse( $result['truncated'] );
		self::assertSame( array( 77 ), array_column( $result['matches'], 'id' ) );
		self::assertSame( 2, count( $GLOBALS['wpdb']->prepared ) );
	}

	/** Searches admin-only types, such as coupons, only for users who can open their list. Public types are searched for everyone. */
	public function test_admin_only_types_are_searched_for_users_who_can_open_their_list(): void {
		$GLOBALS['ran_duplicate_detector_test_options']['ran_duplicate_detector_settings']['post_types'] = array( 'post', 'herstory', 'booking' );

		$this->matcher( array() )->find( 'Summer Show', 'post' );
		self::assertContains( 'booking', $GLOBALS['wpdb']->prepared[0]['parameters'] );

		$GLOBALS['ran_duplicate_detector_test_edits_bookings'] = false;
		try {
			$this->matcher( array() )->find( 'Summer Show', 'post' );
		} finally {
			unset( $GLOBALS['ran_duplicate_detector_test_edits_bookings'] );
		}
		foreach ( $GLOBALS['wpdb']->prepared as $query ) {
			self::assertContains( 'herstory', $query['parameters'] );
			self::assertNotContains( 'booking', $query['parameters'] );
		}
	}

	/** Does not show unreadable candidates even when their title is an exact match. */
	public function test_unreadable_candidates_are_not_returned(): void {
		$this->post( 45, 'Private Show' );
		$GLOBALS['ran_duplicate_detector_test_readable'][45] = false;
		$matcher = $this->matcher( array( array( 45 ), array() ) );

		$result = $matcher->find( 'Private Show', 'post' );

		self::assertSame( array(), $result['matches'] );
	}

	/** Includes readable drafts only when the optional draft scope is enabled. */
	public function test_draft_scope_respects_the_current_editors_read_capability(): void {
		$GLOBALS['ran_duplicate_detector_test_options']['ran_duplicate_detector_settings']['include_drafts'] = true;
		$this->post( 46, 'Working Title', 'post', 'draft' );
		$this->post( 47, 'Hidden Working Title', 'post', 'draft' );
		$GLOBALS['ran_duplicate_detector_test_readable'][47] = false;
		$matcher = $this->matcher( array( array(), array(), array( 46 ), array(), array(), array(), array( 47 ), array() ) );

		$readable = $matcher->find( 'Working Title', 'post' );
		$hidden   = $matcher->find( 'Hidden Working Title', 'post' );

		self::assertSame( array( 46 ), array_column( $readable['matches'], 'id' ) );
		self::assertSame( array(), $hidden['matches'] );
		self::assertSame(
			array( 'post', 'page', 'future', 'pending', 'private', 'draft', 0, 'Working Title' ),
			$GLOBALS['wpdb']->prepared[2]['parameters']
		);
	}

	/** Searches only the current type when that type has isolated matching enabled. */
	public function test_isolated_post_types_are_used_for_the_exact_query_scope(): void {
		$GLOBALS['ran_duplicate_detector_test_options']['ran_duplicate_detector_settings']['isolated_post_types'] = array( 'page' );
		$matcher = $this->matcher( array( array(), array() ) );

		$matcher->find( 'Venue Page', 'page', 123 );
		$parameters = $GLOBALS['wpdb']->prepared[0]['parameters'];

		self::assertSame( array( 'page', 'publish', 123, 'Venue Page' ), $parameters );
	}

	/** Leaves out titles that share words but name something else. */
	public function test_titles_that_only_share_words_are_not_returned(): void {
		$this->post( 81, 'May 13, 2026 – Riverside Theater' );
		$this->post( 82, 'May 12, 2026 – Riverside Theatre' );
		$matcher = $this->matcher( array( array(), array( 81, 82 ) ) );

		$result = $matcher->find( 'May 12, 2026 – Riverside Theater', 'post' );

		self::assertSame( array( 82 ), array_column( $result['matches'], 'id' ) );
		self::assertSame( 'possible', $result['matches'][0]['match'] );
		self::assertContains( '%12%', $GLOBALS['wpdb']->prepared[1]['parameters'] );
		self::assertContains( '%thea%', $GLOBALS['wpdb']->prepared[1]['parameters'] );
	}

	/**
	 * Keeps titles exact when they differ only in ways that normalizing removes.
	 *
	 * @dataProvider same_titles
	 * @param string $existing Title of an existing post.
	 * @param string $title    Title being written.
	 */
	public function test_other_punctuation_stays_exact( string $existing, string $title ): void {
		$this->post( 91, $existing );

		$result = $this->matcher( array( array(), array( 91 ) ) )->find( $title, 'post' );

		self::assertSame( array( 'exact' ), array_column( $result['matches'], 'match' ) );
	}

	/**
	 * Lists titles that are the same after normalizing.
	 *
	 * @return array<string, array{string, string}> Existing and new title.
	 */
	public static function same_titles(): array {
		return array(
			'backtick'          => array( 'O`Brien Pub', "O'Brien Pub" ),
			'hyphen'            => array( 'O-Brien Pub', "O'Brien Pub" ),
			'left quote'        => array( 'O‘Brien Pub', "O'Brien Pub" ),
			'dot in a time'     => array( 'Riverside Theater: 8.00pm', 'Riverside Theater: 8:00pm' ),
			'dot in half hours' => array( 'Riverside Theater: 7.30pm', 'Riverside Theater: 7:30pm' ),
		);
	}

	/** Finds the same title behind more similar ones than are shown. */
	public function test_many_similar_titles_do_not_hide_the_same_title(): void {
		foreach ( range( 1, 22 ) as $id ) {
			$this->post( $id, 'Riverside Theatre ' . $id );
		}
		$this->post( 90, 'Riverside – Theater' );

		$result = $this->matcher( array( array(), array_merge( range( 1, 22 ), array( 90 ) ) ) )->find( 'Riverside Theater', 'post' );

		self::assertSame( 90, $result['matches'][0]['id'] );
		self::assertSame( 'exact', $result['matches'][0]['match'] );
		self::assertCount( 21, $result['matches'] );
		self::assertTrue( $result['truncated'] );
	}

	/** Passes the search words first, and asks for the titles that share the most. */
	public function test_similar_titles_are_searched_by_shared_words(): void {
		$this->matcher( array( array(), array() ) )->find( 'Riverside Theater 12', 'post', 7 );
		$search = $GLOBALS['wpdb']->prepared[1];

		self::assertSame( array( '%rive%', '%thea%', '%12%', 'post', 'page', 'publish', 7, 'Riverside Theater 12', 20 ), $search['parameters'] );
		// Other statuses have a search of their own, so they can't push published posts past its limit.
		self::assertSame( array( '%rive%', '%thea%', '%12%', 'post', 'page', 'future', 'pending', 'private', 7, 'Riverside Theater 12', 20 ), $GLOBALS['wpdb']->prepared[3]['parameters'] );
		self::assertStringContainsString( 'HAVING shared_words > 0 ORDER BY shared_words DESC, ABS( CHAR_LENGTH( post_title ) - %d ), post_date DESC', $search['query'] );
	}

	/** Names the post type and status the way WordPress does, and shows the stored title as plain text. */
	public function test_scheduled_matches_are_described_in_plain_words(): void {
		$this->post( 61, 'Rock &amp; <em>Roll</em> Night', 'post', 'future' );

		$match = $this->matcher( array( array(), array( 61 ) ) )->find( 'Rock & Roll Night', 'post' )['matches'][0];

		self::assertSame( array( 'Rock & Roll Night', 'future', '(Post, Scheduled)', 'exact' ), array( $match['title'], $match['status'], $match['details'], $match['match'] ) );
	}

	/** Similar posts that the editor can't read don't use up the places in the list. */
	public function test_unreadable_similar_titles_do_not_hide_readable_ones(): void {
		foreach ( range( 1, 25 ) as $id ) {
			$this->post( $id, 'Riverside Theatre ' . $id, 'post', 'future' );
			$GLOBALS['ran_duplicate_detector_test_readable'][ $id ] = 25 === $id;
		}

		$result = $this->matcher( array( array(), range( 1, 25 ) ) )->find( 'Riverside Theater', 'post' );

		self::assertSame( array( 25 ), array_column( $result['matches'], 'id' ) );
		self::assertFalse( $result['truncated'] );
	}

	/** Same titles that the editor can't read, or that a site leaves out, don't hide another one. */
	public function test_left_out_exact_titles_do_not_hide_another_one(): void {
		foreach ( range( 1, 42 ) as $id ) {
			$this->post( $id, 'Open Mic Night' );
			$GLOBALS['ran_duplicate_detector_test_readable'][ $id ] = $id > 20;
		}
		$GLOBALS['ran_duplicate_detector_test_callbacks']['ran_duplicate_detector_matches'] = static fn( array $matches ): array => array_filter( $matches, static fn( array $candidate ): bool => $candidate['id'] > 41 );

		$result = $this->matcher( array( range( 1, 42 ), array() ) )->find( 'Open Mic Night', 'post' );

		self::assertSame( array( 42 ), array_column( $result['matches'], 'id' ) );
	}

	/** Lets a site leave out matches, and tells it which post is being edited. */
	public function test_matches_can_be_filtered(): void {
		$this->post( 71, 'Summer Show' );
		$this->post( 72, 'Summer Show' );
		$received = array();
		$GLOBALS['ran_duplicate_detector_test_callbacks']['ran_duplicate_detector_matches'] = static function ( array $matches, mixed ...$context ) use ( &$received ): array {
			$received = $context;

			return array( 'other-key' => $matches[1] );
		};

		$result = $this->matcher( array( array( 71, 72 ), array() ) )->find( 'Summer Show', 'post', 9 );

		self::assertSame( array( 71, 72 ), $GLOBALS['ran_duplicate_detector_test_primed'] );
		self::assertSame( array( 'Summer Show', 'post', 9 ), $received );
		self::assertSame( array( 0 => 72 ), array_map( static fn( array $found ): int => $found['id'], $result['matches'] ) );
	}

	/** Classifies normalized punctuation and accent variants as exact matches. */
	public function test_normalized_title_variants_are_classified_as_exact_matches(): void {
		$this->post( 71, 'Café & Show' );
		$matcher = $this->matcher( array( array(), array( 71 ) ) );

		$result = $matcher->find( 'Cafe Show', 'post' );

		self::assertSame( 'exact', $result['matches'][0]['match'] );
	}
}
