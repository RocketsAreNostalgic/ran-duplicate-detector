<?php
/**
 * Matcher database test double.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector\Tests\Unit;

/** Records matcher queries and returns queued ID results. */
final class MatcherDatabaseDouble {
	/**
	 * WordPress posts table name.
	 *
	 * @var string
	 */
	public $posts = 'wp_posts';

	/**
	 * Queued query result IDs.
	 *
	 * @var list<array<int, int>>
	 */
	private $responses;

	/**
	 * Recorded prepared queries.
	 *
	 * @var list<array{query: string, parameters: array<int, mixed>}>
	 */
	public $prepared = array();

	/**
	 * Creates the database double.
	 *
	 * @param list<array<int, int>> $responses Queued query result IDs.
	 */
	public function __construct( array $responses ) {
		$this->responses = $responses;
	}

	/**
	 * Escapes a LIKE fragment.
	 *
	 * @param string $text Source fragment.
	 * @return string Escaped fragment.
	 */
	public function esc_like( string $text ): string {
		return addcslashes( $text, '_%\\' );
	}

	/**
	 * Records a prepared statement.
	 *
	 * @param string $query      Query SQL.
	 * @param mixed  ...$parameters Prepared values.
	 * @return string Prepared statement marker.
	 */
	public function prepare( string $query, mixed ...$parameters ): string {
		$this->prepared[] = array(
			'query'      => $query,
			'parameters' => $parameters,
		);

		return $query;
	}

	/**
	 * Returns queued query result IDs.
	 *
	 * @param string $query Prepared query.
	 * @return list<int> Queued query result IDs.
	 */
	public function get_col( string $query ): array {
		unset( $query );

		return array_shift( $this->responses ) ?? array();
	}

	/**
	 * Returns queued IDs as rows with the titles of the test posts.
	 *
	 * @param string $query Prepared query.
	 * @return list<object{ID: int, post_title: string}> Queued rows.
	 */
	public function get_results( string $query ): array {
		return array_map(
			static fn( int $id ): object => (object) array(
				'ID'         => $id,
				'post_title' => $GLOBALS['ran_duplicate_detector_test_posts'][ $id ]['title'],
			),
			$this->get_col( $query )
		);
	}
}
