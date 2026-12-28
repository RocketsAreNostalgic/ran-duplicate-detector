<?php
/**
 * Authenticated REST API for the editor clients.
 *
 * @package RAN_Duplicate_Detector
 */

declare(strict_types = 1);

namespace RAN\DuplicateDetector;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/** Registers and serves the authenticated duplicate-check API. */
final class RestController {
	/**
	 * Creates the REST integration.
	 *
	 * @param Settings         $settings Plugin settings.
	 * @param DuplicateMatcher $matcher  Duplicate matcher service.
	 * @param SaveGuard        $guard    One-time save override service.
	 */
	public function __construct( private Settings $settings, private DuplicateMatcher $matcher, private SaveGuard $guard ) {}

	/** Registers WordPress hooks. */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/** Registers the duplicate-check route. */
	public function register_routes(): void {
		register_rest_route(
			'ran-duplicate-detector/v1',
			'/check',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'check' ),
				'permission_callback' => array( $this, 'can_check' ),
				'args'                => $this->request_args(),
			)
		);

		register_rest_route(
			'ran-duplicate-detector/v1',
			'/override',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'override' ),
				'permission_callback' => array( $this, 'can_check' ),
				'args'                => $this->request_args(),
			)
		);
	}

	/**
	 * Returns the shared title-check request argument schema.
	 *
	 * @return array<string, array<string, mixed>> REST argument definitions.
	 */
	private function request_args(): array {
		return array(
			'title'     => array(
				'required'          => true,
				'type'              => 'string',
				'minLength'         => 1,
				'maxLength'         => 255,
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => array( $this, 'validate_title' ),
				'schema'            => array(
					'type'      => 'string',
					'minLength' => 1,
					'maxLength' => 255,
				),
			),
			'post_type' => array(
				'required'          => true,
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_key',
				'schema'            => array(
					'type' => 'string',
				),
			),
			'post_id'   => array(
				'default' => 0,
				'type'    => 'integer',
				'minimum' => 0,
				'schema'  => array(
					'type'    => 'integer',
					'minimum' => 0,
				),
			),
		);
	}

	/**
	 * Validates an editor-supplied title before duplicate matching.
	 *
	 * @param mixed           $value   Candidate title value.
	 * @param WP_REST_Request $request REST request.
	 * @param string          $param   Parameter name.
	 * @return bool|WP_Error Whether the title is valid or a client error.
	 */
	public function validate_title( mixed $value, WP_REST_Request $request, string $param ): bool|WP_Error {
		unset( $request, $param );

		if ( ! is_string( $value ) ) {
			return new WP_Error( 'ran_duplicate_detector_invalid_title', __( 'Enter a title of 255 characters or fewer before checking for duplicates.', 'ran-duplicate-detector' ), array( 'status' => 400 ) );
		}

		$title = sanitize_text_field( $value );
		if ( '' === trim( $title ) || mb_strlen( $title ) > 255 ) {
			return new WP_Error( 'ran_duplicate_detector_invalid_title', __( 'Enter a title of 255 characters or fewer before checking for duplicates.', 'ran-duplicate-detector' ), array( 'status' => 400 ) );
		}

		return true;
	}

	/**
	 * Checks whether the current user may inspect duplicates for a post.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return bool|WP_Error Whether access is allowed or an authorization error.
	 */
	public function can_check( WP_REST_Request $request ): bool|WP_Error {
		$post_type = (string) $request->get_param( 'post_type' );
		$settings  = $this->settings->get();
		if ( ! post_type_exists( $post_type ) || ! in_array( $post_type, $settings['post_types'], true ) ) {
			return new WP_Error( 'ran_duplicate_detector_invalid_post_type', __( 'Duplicate checking is not enabled for this post type.', 'ran-duplicate-detector' ), array( 'status' => 400 ) );
		}

		$post_id = absint( $request->get_param( 'post_id' ) );
		if ( $post_id > 0 ) {
			if ( get_post_type( $post_id ) !== $post_type || ! current_user_can( 'edit_post', $post_id ) ) {
				return new WP_Error( 'ran_duplicate_detector_forbidden', __( 'You cannot check duplicates for this post.', 'ran-duplicate-detector' ), array( 'status' => 403 ) );
			}
			return true;
		}

		$object = get_post_type_object( $post_type );
		// phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- Preserve the existing null/falsey external capability fallback with a single property read.
		$capability = $object?->cap->create_posts ?: 'edit_posts';
		if ( ! current_user_can( $capability ) ) {
			return new WP_Error( 'ran_duplicate_detector_forbidden', __( 'You cannot create this post type.', 'ran-duplicate-detector' ), array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * Returns duplicate-match data for an authorized request.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response Match result payload.
	 */
	public function check( WP_REST_Request $request ): WP_REST_Response {
		$result = $this->matcher->find(
			(string) $request->get_param( 'title' ),
			(string) $request->get_param( 'post_type' ),
			absint( $request->get_param( 'post_id' ) )
		);

		return new WP_REST_Response( $result );
	}

	/**
	 * Rechecks an exact conflict and issues a one-time save approval.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error Override token payload or conflict error.
	 */
	public function override( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$result = $this->guard->issue_override(
			(string) $request->get_param( 'title' ),
			(string) $request->get_param( 'post_type' ),
			absint( $request->get_param( 'post_id' ) )
		);

		return $result instanceof WP_Error ? $result : new WP_REST_Response( $result );
	}
}
