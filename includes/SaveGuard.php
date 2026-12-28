<?php
/**
 * Exact-duplicate save safeguards and short-lived overrides.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector;

use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Issues and consumes editor-scoped approvals for intentional exact duplicates.
 *
 * The guard applies only to the block editor's ordinary REST saves. Classic
 * Editor handling stays client-side so a direct form submission can never lose
 * entered content or change a post's status unexpectedly.
 */
final class SaveGuard {
	private const OVERRIDE_LIFETIME = 300;

	private const TOKEN_PREFIX = 'ran_duplicate_detector_override_';

	/**
	 * Creates the save safeguard.
	 *
	 * @param Settings         $settings Plugin settings.
	 * @param DuplicateMatcher $matcher  Duplicate matcher service.
	 */
	public function __construct( private Settings $settings, private DuplicateMatcher $matcher ) {}

	/** Registers WordPress hooks. */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'add_save_filters' ) );
	}

	/**
	 * Adds a save filter for each selected post type.
	 *
	 * Runs on rest_api_init because settings leave out post types that aren't
	 * registered yet, and most custom post types are registered on init.
	 */
	public function add_save_filters(): void {
		foreach ( $this->settings->get()['post_types'] as $post_type ) {
			add_filter(
				"rest_pre_insert_{$post_type}",
				fn( mixed $prepared_post, WP_REST_Request $request ): mixed => $this->validate_rest_save( $prepared_post, $request, $post_type ),
				10,
				2
			);
		}
	}

	/**
	 * Issues a one-time approval after rechecking the exact conflict.
	 *
	 * @param string $title     Proposed title.
	 * @param string $post_type Edited post type.
	 * @param int    $post_id   Existing post ID, or zero for a new post.
	 * @return array{token: string, expires_in: int}|WP_Error Token payload or a conflict error.
	 */
	public function issue_override( string $title, string $post_type, int $post_id ): array|WP_Error {
		$exact_ids = $this->exact_match_ids( $title, $post_type, $post_id );
		if ( array() === $exact_ids ) {
			return new WP_Error(
				'ran_duplicate_detector_no_exact_match',
				__( 'There is no exact duplicate title to confirm.', 'ran-duplicate-detector' ),
				array( 'status' => 409 )
			);
		}

		$token = wp_generate_password( 64, false, false );
		set_transient(
			$this->token_key( $token ),
			array(
				'user_id'          => get_current_user_id(),
				'post_id'          => $post_id,
				'post_type'        => $post_type,
				'normalised_title' => DuplicateMatcher::normalise_title( $title ),
				'exact_ids'        => $exact_ids,
			),
			self::OVERRIDE_LIFETIME
		);

		return array(
			'token'      => $token,
			'expires_in' => self::OVERRIDE_LIFETIME,
		);
	}

	/**
	 * Validates a normal block-editor REST save before WordPress writes it.
	 *
	 * A save with no title to check is let through, as an empty title would match
	 * every other untitled post.
	 *
	 * @param mixed           $prepared_post Sanitized post data prepared by core.
	 * @param WP_REST_Request $request       Save request.
	 * @param string          $post_type     Post type from the registered REST filter.
	 * @return mixed|WP_Error Prepared data, or a conflict response.
	 */
	public function validate_rest_save( mixed $prepared_post, WP_REST_Request $request, string $post_type ): mixed {
		if ( ! $this->is_enabled() || ! is_object( $prepared_post ) ) {
			return $prepared_post;
		}

		$post_id     = absint( $request->get_param( 'id' ) );
		$is_autosave = $this->is_autosave_request( $request );
		if ( $is_autosave && ! $this->goes_live( $prepared_post, $post_id ) ) {
			return $prepared_post;
		}

		$title = $this->title_to_check( $prepared_post, $post_id );
		if ( '' === trim( $title ) ) {
			return $prepared_post;
		}

		$exact_ids = $this->exact_match_ids( $title, $post_type, $post_id );

		if ( array() === $exact_ids || $this->consume_override( $request, $title, $post_type, $post_id, $exact_ids ) ) {
			return $prepared_post;
		}

		if ( $is_autosave ) {
			// WordPress ignores an error here and loses the content, so save it without publishing.
			unset( $prepared_post->post_status );
			return $prepared_post;
		}

		return new WP_Error(
			'ran_duplicate_detector_exact_duplicate',
			__( 'Whoa there — an exact duplicate exists. Review it, or confirm that it is intentional.', 'ran-duplicate-detector' ),
			array( 'status' => 409 )
		);
	}

	/**
	 * Finds the title that a save needs checked.
	 *
	 * Clients only send what changed, so a save can publish or schedule a draft
	 * without its title. The stored title is checked then. Other saves without a
	 * title, or with the stored one, leave it as it was, so there's nothing to
	 * check. Nor is there for a new post whose title was never sent, which
	 * WordPress stores as "Auto Draft".
	 *
	 * @param object $prepared_post Sanitized post data prepared by core.
	 * @param int    $post_id       Current post ID, or zero for a new post.
	 * @return string Title to check, or an empty string.
	 */
	private function title_to_check( object $prepared_post, int $post_id ): string {
		$title = (string) ( $prepared_post->post_title ?? '' );
		if ( 0 === $post_id || 'auto-draft' === get_post_status( $post_id ) ) {
			return $title;
		}

		$stored_title = (string) get_post_field( 'post_title', $post_id, 'raw' );
		if ( ! isset( $prepared_post->post_title ) ) {
			$title = $stored_title;
		}

		// WordPress can store a title differently from how it was sent, such as with "&amp;" for "&".
		$decode       = static fn( string $value ): string => trim( html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$is_unchanged = $decode( $title ) === $decode( $stored_title );

		return $is_unchanged && ! $this->goes_live( $prepared_post, $post_id ) ? '' : $title;
	}

	/**
	 * Tells whether a save publishes or schedules a post that wasn't already.
	 *
	 * WordPress accepts a status on an autosave too, so an autosave can do this.
	 *
	 * @param object $prepared_post Sanitized post data prepared by core.
	 * @param int    $post_id       Current post ID, or zero for a new post.
	 * @return bool Whether the save takes the post live.
	 */
	private function goes_live( object $prepared_post, int $post_id ): bool {
		$live_statuses = array( 'publish', 'future' );

		return in_array( $prepared_post->post_status ?? '', $live_statuses, true )
			&& ! in_array( get_post_status( $post_id ), $live_statuses, true );
	}

	/**
	 * Returns exact, readable candidate IDs in stable order.
	 *
	 * @param string $title     Proposed title.
	 * @param string $post_type Edited post type.
	 * @param int    $post_id   Current post ID.
	 * @return list<int> Exact match IDs.
	 */
	private function exact_match_ids( string $title, string $post_type, int $post_id ): array {
		$result = $this->matcher->find( $title, $post_type, $post_id );
		$ids    = array_map(
			'absint',
			array_column(
				array_filter(
					$result['matches'],
					static fn( array $candidate ): bool => 'exact' === $candidate['match']
				),
				'id'
			)
		);
		sort( $ids, SORT_NUMERIC );

		return $ids;
	}

	/**
	 * Consumes a matching one-time override from the next REST save.
	 *
	 * @param WP_REST_Request $request   Save request.
	 * @param string          $title     Proposed title.
	 * @param string          $post_type Edited post type.
	 * @param int             $post_id   Current post ID.
	 * @param array<int>      $exact_ids Current exact match IDs.
	 * @return bool Whether the request had an approval for this exact save.
	 */
	private function consume_override( WP_REST_Request $request, string $title, string $post_type, int $post_id, array $exact_ids ): bool {
		$token = $request->get_header( 'X-RAN-Duplicate-Detector-Override' );
		if ( ! is_string( $token ) || '' === $token ) {
			return false;
		}

		$key     = $this->token_key( $token );
		$payload = get_transient( $key );
		delete_transient( $key );
		if ( ! is_array( $payload ) ) {
			return false;
		}

		return (int) ( $payload['user_id'] ?? 0 ) === get_current_user_id()
			&& (int) ( $payload['post_id'] ?? -1 ) === $post_id
			&& (string) ( $payload['post_type'] ?? '' ) === $post_type
			&& hash_equals( (string) ( $payload['normalised_title'] ?? '' ), DuplicateMatcher::normalise_title( $title ) )
			&& ( $payload['exact_ids'] ?? array() ) === $exact_ids;
	}

	/**
	 * Determines whether the configured safeguard is enabled.
	 *
	 * @return bool Whether the configured safeguard is enabled.
	 */
	private function is_enabled(): bool {
		return ! empty( $this->settings->get()['pre_save_guard'] );
	}

	/**
	 * Determines whether the request targets an autosave route.
	 *
	 * @param WP_REST_Request $request Save request.
	 * @return bool Whether this request is an autosave route.
	 */
	private function is_autosave_request( WP_REST_Request $request ): bool {
		return str_contains( $request->get_route(), '/autosaves' );
	}

	/**
	 * Builds the transient key for an opaque token.
	 *
	 * @param string $token Override token.
	 * @return string Transient key for an opaque token.
	 */
	private function token_key( string $token ): string {
		return self::TOKEN_PREFIX . hash( 'sha256', $token );
	}
}
