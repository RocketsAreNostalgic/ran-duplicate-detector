<?php
/**
 * Bounded title-only duplicate matching.
 *
 * @package RanDuplicateDetector
 */

declare(strict_types = 1);

namespace Ran\DuplicateDetector;

/** Finds safe, bounded exact and possible title matches. */
final class DuplicateMatcher {
	private const LIKELY_MATCH_LIMIT = 20;

	/**
	 * Creates the duplicate matcher.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( private Settings $settings ) {}

	/**
	 * Finds title matches that the current user can read.
	 *
	 * @param string $title             Candidate title.
	 * @param string $current_post_type Post type being edited.
	 * @param int    $exclude_id        Current post ID to exclude.
	 * @return array{title: string, matches: list<array{id: int, title: string, type: string, status: string, match: string, edit_url: string, view_url: string}>, too_short: bool, truncated: bool} Match result.
	 */
	public function find( string $title, string $current_post_type, int $exclude_id = 0 ): array {
		$title            = sanitize_text_field( $title );
		$normalised_title = self::normalise_title( $title );
		$settings         = $this->settings->get();
		$post_types       = in_array( $current_post_type, $settings['isolated_post_types'], true ) ? array( $current_post_type ) : $settings['post_types'];
		$tokens           = array_slice( $this->tokens( $normalised_title ), 0, 8 );
		$too_short        = mb_strlen( $normalised_title ) < 4;
		if ( array() === $post_types ) {
			return array(
				'title'     => $title,
				'matches'   => array(),
				'too_short' => $too_short,
				'truncated' => false,
			);
		}

		$exact_matches  = $this->matches_from_ids(
			$this->query_exact_ids( $title, $post_types, $settings['statuses'], $exclude_id ),
			$normalised_title
		);
		$likely_matches = array();
		$truncated      = false;

		if ( ! $too_short && array() !== $tokens ) {
			$likely_ids     = $this->query_likely_ids( $title, $tokens, $post_types, $settings['statuses'], $exclude_id );
			$truncated      = count( $likely_ids ) > self::LIKELY_MATCH_LIMIT;
			$likely_matches = $this->matches_from_ids( array_slice( $likely_ids, 0, self::LIKELY_MATCH_LIMIT ), $normalised_title );
		}

		$matches = array_merge( $exact_matches, $likely_matches );
		usort(
			$matches,
			static fn( array $a, array $b ): int => ( 'exact' === $a['match'] ? 0 : 1 ) <=> ( 'exact' === $b['match'] ? 0 : 1 )
		);

		return array(
			'title'     => $title,
			'matches'   => $matches,
			'too_short' => $too_short && array() === $matches,
			'truncated' => $truncated,
		);
	}

	/**
	 * Queries literal exact-title IDs before any likely-match cap.
	 *
	 * @param string        $title       Candidate title.
	 * @param array<string> $post_types  Enabled post types.
	 * @param array<string> $statuses    Eligible statuses.
	 * @param int           $exclude_id  Current post ID to exclude.
	 * @return list<int> Candidate IDs.
	 */
	private function query_exact_ids( string $title, array $post_types, array $statuses, int $exclude_id ): array {
		global $wpdb;

		$type_placeholders   = implode( ', ', array_fill( 0, count( $post_types ), '%s' ) );
		$status_placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
		$parameters          = array_merge( $post_types, $statuses, array( $exclude_id, $title ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic fragments contain only generated placeholders and the WordPress posts table.
		$sql = "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ({$type_placeholders}) AND post_status IN ({$status_placeholders}) AND ID != %d AND post_title = %s ORDER BY post_date DESC LIMIT " . self::LIKELY_MATCH_LIMIT;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic fragments contain only generated placeholders and all values are passed to prepare().
		$query = $wpdb->prepare( $sql, ...$parameters );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The preceding statement prepares every value before execution.
		$ids = $wpdb->get_col( $query );

		return array_map( 'absint', is_array( $ids ) ? $ids : array() );
	}

	/**
	 * Queries one more likely candidate than is displayed to report truncation.
	 *
	 * @param string        $title       Candidate title.
	 * @param array<string> $tokens      Normalized search tokens.
	 * @param array<string> $post_types  Enabled post types.
	 * @param array<string> $statuses    Eligible statuses.
	 * @param int           $exclude_id  Current post ID to exclude.
	 * @return list<int> Candidate IDs.
	 */
	private function query_likely_ids( string $title, array $tokens, array $post_types, array $statuses, int $exclude_id ): array {
		global $wpdb;

		$type_placeholders   = implode( ', ', array_fill( 0, count( $post_types ), '%s' ) );
		$status_placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
		$token_clauses       = array();
		$parameters          = array_merge( $post_types, $statuses, array( $exclude_id, $title ) );
		foreach ( $tokens as $token ) {
			$token_clauses[] = 'post_title LIKE %s';
			$parameters[]    = '%' . $wpdb->esc_like( $token ) . '%';
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic fragments contain only generated placeholders and the WordPress posts table.
		$sql = "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ({$type_placeholders}) AND post_status IN ({$status_placeholders}) AND ID != %d AND post_title != '' AND post_title != %s AND (" . implode( ' AND ', $token_clauses ) . ') ORDER BY post_date DESC LIMIT ' . ( self::LIKELY_MATCH_LIMIT + 1 );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic fragments contain only generated placeholders and all values are passed to prepare().
		$query = $wpdb->prepare( $sql, ...$parameters );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The preceding statement prepares every value before execution.
		$ids = $wpdb->get_col( $query );

		return array_map( 'absint', is_array( $ids ) ? $ids : array() );
	}

	/**
	 * Builds permitted match records from post IDs.
	 *
	 * @param array<int> $ids              Candidate IDs.
	 * @param string     $normalised_title Normalized requested title.
	 * @return list<array{id: int, title: string, type: string, status: string, match: string, edit_url: string, view_url: string}> Match records.
	 */
	private function matches_from_ids( array $ids, string $normalised_title ): array {
		$matches = array();
		foreach ( $ids as $id ) {
			if ( ! current_user_can( 'read_post', $id ) ) {
				continue;
			}

			$match_title = get_the_title( $id );
			$matches[]   = array(
				'id'       => $id,
				'title'    => $match_title,
				'type'     => (string) get_post_type( $id ),
				'status'   => (string) get_post_status( $id ),
				'match'    => self::normalise_title( $match_title ) === $normalised_title ? 'exact' : 'possible',
				'edit_url' => current_user_can( 'edit_post', $id ) ? (string) get_edit_post_link( $id, 'raw' ) : '',
				'view_url' => (string) get_permalink( $id ),
			);
		}

		return $matches;
	}

	/**
	 * Normalizes a title for exact comparison.
	 *
	 * @param string $title Source title.
	 * @return string Normalized title.
	 */
	public static function normalise_title( string $title ): string {
		// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- Evaluate the WordPress charset once and preserve its existing falsey-value fallback.
		$title = html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, get_bloginfo( 'charset' ) ?: 'UTF-8' );
		$title = remove_accents( wp_strip_all_tags( $title ) );
		$title = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $title ) ?? '';

		return trim( mb_strtolower( $title ) );
	}

	/**
	 * Extracts meaningful words for a possible-title match.
	 *
	 * @param string $title Normalized title.
	 * @return list<string> Search tokens.
	 */
	private function tokens( string $title ): array {
		// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- Evaluate preg_split once; preserve the established false/empty-result fallback to an array.
		$tokens = preg_split( '/\s+/u', $title ) ?: array();
		$tokens = array_filter( $tokens, static fn( string $token ): bool => mb_strlen( $token ) >= 3 );

		return array_values( array_unique( $tokens ) );
	}
}
