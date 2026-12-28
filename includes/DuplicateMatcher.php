<?php
/**
 * Bounded title-only duplicate matching.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector;

defined( 'ABSPATH' ) || exit;

/** Finds safe, bounded exact and possible title matches. */
final class DuplicateMatcher {
	/** How many exact matches, and how many similar ones, to return. */
	private const MATCH_LIMIT = 20;

	/** How many exact titles, and how many of the closest titles, each search looks at. */
	private const CANDIDATE_LIMIT = 500;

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
	 * @return array{title: string, matches: list<array{id: int, title: string, type: string, status: string, details: string, match: string, edit_url: string, view_url: string}>, too_short: bool, truncated: bool} Match result.
	 */
	public function find( string $title, string $current_post_type, int $exclude_id = 0 ): array {
		$title            = sanitize_text_field( $title );
		$normalised_title = self::normalise_title( $title );
		$settings         = $this->settings->get();
		$post_types       = in_array( $current_post_type, $settings['isolated_post_types'], true ) ? array( $current_post_type ) : $settings['post_types'];
		$post_types       = array_values( array_filter( $post_types, array( self::class, 'can_see_type' ) ) );
		$tokens           = array_slice( $this->tokens( $normalised_title ), 0, 12 );
		$too_short        = mb_strlen( $normalised_title ) < 4 && strlen( $normalised_title ) < 9; // Three characters can be enough in Chinese or Korean, where each takes three bytes.
		if ( array() === $post_types ) {
			return array(
				'title'     => $title,
				'matches'   => array(),
				'too_short' => $too_short,
				'truncated' => false,
			);
		}

		$ids = array();
		// Search published posts on their own, so posts that the editor can't read never take their places.
		foreach ( array( array( 'publish' ), array_diff( $settings['statuses'], array( 'publish' ) ) ) as $statuses ) {
			$ids = array_merge( $ids, $this->query_exact_ids( $title, $post_types, $statuses, $exclude_id ) );
			if ( ! $too_short && array() !== $tokens ) {
				$ids = array_merge( $ids, $this->query_likely_ids( $title, $tokens, $post_types, $statuses, $exclude_id ) );
			}
		}
		$matches = $this->matches_from_ids( $ids, $normalised_title );

		/**
		 * Filters the matches for a title, to leave out posts that aren't duplicates on this site.
		 *
		 * The editor's warning and the publishing safeguard both use the result, so
		 * a match that is removed here never needs confirmation.
		 *
		 * @param array  $matches   Matches the current user can read, before the list is shortened. Each has an id, title,
		 *                          type, status, details, match ("exact" or "possible"), edit_url and view_url.
		 * @param string $title     Title being checked.
		 * @param string $post_type Post type being edited.
		 * @param int    $post_id   Post being edited, or zero for a new one.
		 */
		$matches = array_values( (array) apply_filters( 'ran_duplicate_detector_matches', $matches, $title, $current_post_type, $exclude_id ) );

		// Shorten the lists last, so posts that were left out can't hide a match.
		$exact_matches  = array_filter( $matches, static fn( array $candidate ): bool => 'exact' === $candidate['match'] );
		$likely_matches = array_diff_key( $matches, $exact_matches );
		$truncated      = count( $likely_matches ) > self::MATCH_LIMIT;
		$matches        = array_merge( array_slice( $exact_matches, 0, self::MATCH_LIMIT ), array_slice( $likely_matches, 0, self::MATCH_LIMIT ) );

		return array(
			'title'     => $title,
			'matches'   => $matches,
			'too_short' => $too_short && array() === $matches,
			'truncated' => $truncated,
		);
	}

	/**
	 * Tells whether the current user may see the titles of a post type.
	 *
	 * WordPress lets everyone who can log in read a published post, even if its
	 * type isn't public. Titles of those, such as coupon codes, are only for users
	 * who can open the type's list in the admin. Leaving the type out of the search
	 * also keeps its posts from taking the places of others.
	 *
	 * @param string $post_type Post type key.
	 * @return bool Whether to search the type.
	 */
	private static function can_see_type( string $post_type ): bool {
		$type = get_post_type_object( $post_type );

		return $type && ( $type->public || current_user_can( $type->cap->edit_posts ) );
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
		$sql = "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ({$type_placeholders}) AND post_status IN ({$status_placeholders}) AND ID != %d AND post_title = %s ORDER BY post_date DESC LIMIT " . self::CANDIDATE_LIMIT;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic fragments contain only generated placeholders and all values are passed to prepare().
		$query = $wpdb->prepare( $sql, ...$parameters );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The preceding statement prepares every value before execution.
		$ids = $wpdb->get_col( $query );

		return array_map( 'absint', is_array( $ids ) ? $ids : array() );
	}

	/**
	 * Finds titles that differ only in punctuation or accents, and similar titles.
	 *
	 * The database puts the titles that share the most words first, and those of
	 * a similar length first among them, so only a limited number are compared in
	 * PHP, however large the site is. All of those are checked for the same title,
	 * because the safeguard relies on it.
	 *
	 * @param string        $title       Candidate title.
	 * @param array<string> $tokens      Normalized search tokens.
	 * @param array<string> $post_types  Enabled post types.
	 * @param array<string> $statuses    Eligible statuses.
	 * @param int           $exclude_id  Current post ID to exclude.
	 * @return list<int> Post IDs, closest first.
	 */
	private function query_likely_ids( string $title, array $tokens, array $post_types, array $statuses, int $exclude_id ): array {
		global $wpdb;

		$type_placeholders   = implode( ', ', array_fill( 0, count( $post_types ), '%s' ) );
		$status_placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
		$shared_words        = implode( ' + ', array_fill( 0, count( $tokens ), '(post_title LIKE %s)' ) );
		// The start of a word finds most other spellings of it. A title needs one word that starts the same, which keeps the search quick.
		$patterns   = array_map( static fn( string $token ): string => '%' . $wpdb->esc_like( mb_substr( $token, 0, 4 ) ) . '%', $tokens );
		$parameters = array_merge( $patterns, $post_types, $statuses, array( $exclude_id, $title, mb_strlen( $title ) ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic fragments contain only generated placeholders and the WordPress posts table.
		$sql = "SELECT ID, post_title, ({$shared_words}) AS shared_words FROM {$wpdb->posts} WHERE post_type IN ({$type_placeholders}) AND post_status IN ({$status_placeholders}) AND ID != %d AND post_title != '' AND post_title != %s HAVING shared_words > 0 ORDER BY shared_words DESC, ABS( CHAR_LENGTH( post_title ) - %d ), post_date DESC LIMIT " . self::CANDIDATE_LIMIT;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Dynamic fragments contain only generated placeholders and all values are passed to prepare().
		$query = $wpdb->prepare( $sql, ...$parameters );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The preceding statement prepares every value before execution.
		$rows = $wpdb->get_results( $query );

		$comparison       = new TitleComparison( $title );
		$normalised_title = self::normalise_title( $title );
		$found            = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$candidate = (string) $row->post_title;
			if ( self::normalise_title( $candidate ) === $normalised_title || $comparison->is_similar_to( $candidate ) ) {
				$found[] = absint( $row->ID );
			}
		}

		return $found;
	}

	/**
	 * Builds permitted match records from post IDs.
	 *
	 * @param array<int> $ids              Candidate IDs.
	 * @param string     $normalised_title Normalized requested title.
	 * @return list<array{id: int, title: string, type: string, status: string, details: string, match: string, edit_url: string, view_url: string}> Match records.
	 */
	private function matches_from_ids( array $ids, string $normalised_title ): array {
		$matches = array();
		// Load the posts in one query, not one each.
		_prime_post_caches( $ids, false, false );
		foreach ( $ids as $id ) {
			if ( ! current_user_can( 'read_post', $id ) ) {
				continue;
			}

			// The displayed title can have "Private:" in front, or other changes that hide an exact match.
			$match_title = (string) get_post_field( 'post_title', $id, 'raw' );
			$type        = (string) get_post_type( $id );
			$status      = (string) get_post_status( $id );
			$matches[]   = array(
				'id'       => $id,
				'title'    => html_entity_decode( wp_strip_all_tags( $match_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'type'     => $type,
				'status'   => $status,
				'details'  => sprintf(
					/* translators: 1: post type, 2: post status. */
					__( '(%1$s, %2$s)', 'ran-duplicate-detector' ),
					get_post_type_object( $type )->labels->singular_name ?? $type,
					get_post_status_object( $status )->label ?? $status
				),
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
		// Drop accents that are characters of their own, and invisible joiners next to a sign. Keep vowel signs, which are part of the word in Hindi or Thai.
		$title = preg_replace( array( '/(?<=\p{M})[\x{200C}\x{200D}]|[\x{200C}\x{200D}](?=\p{M})|(?=\p{M})\p{Inherited}/u', '/[^\p{L}\p{M}\p{N}]+/u' ), array( '', ' ' ), $title ) ?? '';

		// Only PHP 8.3 and newer writes a capital sigma at the end of a Greek word as a final one, so always use the other.
		return trim( str_replace( 'ς', 'σ', mb_strtolower( $title ) ) );
	}

	/**
	 * Extracts the words and numbers to search for.
	 *
	 * Two characters make a word in Chinese or Korean, where each takes three bytes.
	 *
	 * @param string $title Normalized title.
	 * @return list<string> Search tokens.
	 */
	private function tokens( string $title ): array {
		// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- Evaluate preg_split once; preserve the established false/empty-result fallback to an array.
		$tokens = preg_split( '/\s+/u', $title ) ?: array();
		$tokens = array_filter( $tokens, static fn( string $token ): bool => mb_strlen( $token ) >= 3 || strlen( $token ) >= 6 || is_numeric( $token ) );

		return array_values( array_unique( $tokens ) );
	}
}
