<?php
/**
 * PHPUnit bootstrap.
 *
 * @package RanDuplicateDetector
 */

declare(strict_types = 1);

// phpcs:disable -- This bootstrap deliberately provides minimal WordPress global API doubles.

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
require_once dirname( __DIR__ ) . '/includes/Settings.php';
require_once dirname( __DIR__ ) . '/includes/TitleComparison.php';
require_once dirname( __DIR__ ) . '/includes/DuplicateMatcher.php';
require_once dirname( __DIR__ ) . '/includes/SaveGuard.php';
require_once dirname( __DIR__ ) . '/includes/RestController.php';

if ( ! class_exists( 'WP_Error' ) ) {
	/** Minimal REST error double for plugin unit tests. */
	class WP_Error {
		/** @var string */
		private $code;

		/** @var string */
		private $message;

		/** @var mixed */
		private $data;

		/**
		 * Creates an error double.
		 *
		 * @param string $code    Error code.
		 * @param string $message Error message.
		 * @param mixed  $data    Error data.
		 */
		public function __construct( $code = '', $message = '', $data = null ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}

		/** @return string Error code. */
		public function get_error_code() {
			return $this->code;
		}

		/** @return string Error message. */
		public function get_error_message() {
			return $this->message;
		}

		/** @return mixed Error data. */
		public function get_error_data() {
			return $this->data;
		}
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	/** Minimal REST request double for plugin unit tests. */
	class WP_REST_Request {
		/** @var array<string, mixed> */
		private $params = array();

		/** @var array<string, string> */
		private $headers = array();

		/** @var string */
		private $method;

		/** @var string */
		private $route;

		/**
		 * Creates a request double.
		 *
		 * @param string $method HTTP method.
		 * @param string $route  REST route.
		 */
		public function __construct( $method = '', $route = '' ) {
			$this->method = $method;
			$this->route  = $route;
		}

		/**
		 * Sets one request parameter.
		 *
		 * @param string $key   Parameter key.
		 * @param mixed  $value Parameter value.
		 */
		public function set_param( $key, $value ) {
			$this->params[ $key ] = $value;
		}

		/**
		 * Gets one request parameter.
		 *
		 * @param string $key Parameter key.
		 * @return mixed Parameter value.
		 */
		public function get_param( $key ) {
			return $this->params[ $key ] ?? null;
		}

		/**
		 * Sets one request header.
		 *
		 * @param string $key   Header name.
		 * @param string $value Header value.
		 */
		public function set_header( $key, $value ) {
			$this->headers[ $key ] = $value;
		}

		/** @return string Request header value. */
		public function get_header( $key ) {
			return $this->headers[ $key ] ?? '';
		}

		/** @return string HTTP method. */
		public function get_method() {
			return $this->method;
		}

		/** @return string Matched REST route. */
		public function get_route() {
			return $this->route;
		}
	}
}

if ( ! class_exists( 'WP_REST_Response' ) ) {
	/** Minimal REST response double for plugin unit tests. */
	class WP_REST_Response {
		/** @var mixed */
		private $data;

		/**
		 * Creates a response double.
		 *
		 * @param mixed $data Response data.
		 */
		public function __construct( $data = null ) {
			$this->data = $data;
		}

		/** @return mixed Response data. */
		public function get_data() {
			return $this->data;
		}
	}
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- These doubles deliberately use WordPress global function names.
if ( ! function_exists( '__' ) ) {
	/** @return string Translated string. */
	function __( $text ) {
		return $text;
	}
}

/** Returns the site's language. */
function get_locale(): string {
	return $GLOBALS['ran_duplicate_detector_test_locale'] ?? 'en_US';
}

$GLOBALS['wp_locale'] = (object) array(
	'month'          => array( '06' => 'junio', '07' => 'julio' ),
	'month_genitive' => array( '06' => 'июня', '07' => 'июля' ),
);

if ( ! function_exists( 'get_translations_for_domain' ) ) {
	/** @return object Translations double that returns the configured common words. */
	function get_translations_for_domain() {
		return new class() {
			/** @return string Translated string. */
			public function translate( $text ) {
				return $GLOBALS['ran_duplicate_detector_test_common_words'] ?? $text;
			}
		};
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/** @return string Sanitized text. */
	function sanitize_text_field( $text ) {
		return trim( wp_strip_all_tags( (string) $text ) );
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	/** @return string Sanitized key. */
	function sanitize_key( $key ) {
		return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $key ) ?? '' );
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	/** @return string Plain text. */
	function wp_strip_all_tags( $text ) {
		return strip_tags( (string) $text );
	}
}

if ( ! function_exists( 'remove_accents' ) ) {
	/** @return string Accent-normalized text. */
	function remove_accents( $text ) {
		return strtr( (string) $text, array( 'é' => 'e', 'É' => 'E' ) );
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	/** @return string Site information. */
	function get_bloginfo() {
		return 'UTF-8';
	}
}

if ( ! function_exists( 'get_option' ) ) {
	/** @return mixed Configured test option. */
	function get_option( $option, $default = false ) {
		return $GLOBALS['ran_duplicate_detector_test_options'][ $option ] ?? $default;
	}
}

if ( ! function_exists( 'add_option' ) ) {
	/** @return bool Whether a new test option was stored. */
	function add_option( $option, $value ) {
		if ( isset( $GLOBALS['ran_duplicate_detector_test_options'][ $option ] ) ) {
			return false;
		}

		$GLOBALS['ran_duplicate_detector_test_options'][ $option ] = $value;

		return true;
	}
}

if ( ! function_exists( 'get_post_types' ) ) {
	/** @return array<string, string> Names of the test post types that have every requested property. */
	function get_post_types( $args = array(), $output = 'names' ) {
		$types = array_filter(
			array_map( 'get_post_type_object', array_values( $GLOBALS['ran_duplicate_detector_test_post_types'] ?? array( 'post', 'page', 'herstory', 'attachment', 'booking', 'untitled', 'hidden', 'wp_block' ) ) ),
			static fn( $type ) => array() === array_diff_assoc( $args, get_object_vars( $type ) )
		);

		return array_column( $types, 'name', 'name' );
	}
}

if ( ! function_exists( 'post_type_supports' ) ) {
	/** @return bool Whether a test post type has a title. */
	function post_type_supports( $type, $feature ) {
		return 'title' === $feature && 'untitled' !== $type;
	}
}

if ( ! function_exists( 'is_post_type_viewable' ) ) {
	/** @return bool Whether a test post type has pages on the site. */
	function is_post_type_viewable( $type ) {
		return $type->public;
	}
}

if ( ! function_exists( 'wp_parse_args' ) ) {
	/** @return array<string, mixed> Parsed arguments. */
	function wp_parse_args( $args, $defaults = array() ) {
		return array_merge( $defaults, is_array( $args ) ? $args : array() );
	}
}

if ( ! function_exists( 'absint' ) ) {
	/** @return int Absolute integer. */
	function absint( $value ) {
		return abs( (int) $value );
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	/** @return bool Whether the test user has a requested capability. */
	function current_user_can( $capability, $post_id = 0 ) {
		if ( 'edit_bookings' === $capability ) {
			return $GLOBALS['ran_duplicate_detector_test_edits_bookings'] ?? true;
		}
		if ( 'read_post' === $capability ) {
			return $GLOBALS['ran_duplicate_detector_test_readable'][ $post_id ] ?? true;
		}

		return $GLOBALS['ran_duplicate_detector_test_editable'][ $post_id ] ?? true;
	}
}

if ( ! function_exists( 'get_post_field' ) ) {
	/** @return string Stored test post title, the only field the plugin reads. */
	function get_post_field( $field, $post_id ) {
		return 'post_title' === $field ? ( $GLOBALS['ran_duplicate_detector_test_posts'][ $post_id ]['title'] ?? '' ) : '';
	}
}

if ( ! function_exists( 'get_post_type' ) ) {
	/** @return string Test post type. */
	function get_post_type( $post_id ) {
		return $GLOBALS['ran_duplicate_detector_test_posts'][ $post_id ]['type'] ?? 'post';
	}
}

if ( ! function_exists( 'get_post_status' ) ) {
	/** @return string Test post status. */
	function get_post_status( $post_id ) {
		return $GLOBALS['ran_duplicate_detector_test_posts'][ $post_id ]['status'] ?? 'publish';
	}
}

if ( ! function_exists( '_prime_post_caches' ) ) {
	/** Records which posts were loaded together. */
	function _prime_post_caches( $ids ) {
		$GLOBALS['ran_duplicate_detector_test_primed'] = $ids;
	}
}

if ( ! function_exists( 'get_post_type_object' ) ) {
	/** @return object Test post type. Only posts have a name. */
	function get_post_type_object( $type ) {
		return (object) array(
			'name'     => $type,
			'public'   => ! in_array( $type, array( 'booking', 'untitled', 'hidden', 'wp_block' ), true ),
			'show_ui'  => 'hidden' !== $type,
			'_builtin' => in_array( $type, array( 'post', 'page', 'attachment', 'wp_block' ), true ),
			'cap'      => (object) array( 'edit_posts' => 'edit_' . $type . 's' ),
			'labels'   => (object) ( 'post' === $type ? array( 'singular_name' => 'Post' ) : array() ),
		);
	}
}

if ( ! function_exists( 'get_post_status_object' ) ) {
	/** @return object|null Test status with a label, for scheduled posts only. */
	function get_post_status_object( $status ) {
		return 'future' === $status ? (object) array( 'label' => 'Scheduled' ) : null;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	/** @return mixed Value after the test's callback for this filter, if it set one. */
	function apply_filters( $hook_name, $value, ...$args ) {
		$callback = $GLOBALS['ran_duplicate_detector_test_callbacks'][ $hook_name ] ?? null;

		return $callback ? $callback( $value, ...$args ) : $value;
	}
}

if ( ! function_exists( 'get_edit_post_link' ) ) {
	/** @return string Test edit link. */
	function get_edit_post_link( $post_id ) {
		return 'https://example.test/edit/' . (int) $post_id;
	}
}

if ( ! function_exists( 'get_permalink' ) ) {
	/** @return string Test permalink. */
	function get_permalink( $post_id ) {
		return 'https://example.test/post/' . (int) $post_id;
	}
}

if ( ! function_exists( 'register_rest_route' ) ) {
	/** Captures registered REST route arguments for unit tests. */
	function register_rest_route( $namespace, $route, $args ) {
		$GLOBALS['ran_duplicate_detector_test_routes'][] = array(
			'namespace' => $namespace,
			'route'     => $route,
			'args'      => $args,
		);

		return true;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	/** Captures registered filters for unit tests. */
	function add_filter( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) {
		$GLOBALS['ran_duplicate_detector_test_filters'][] = array(
			'hook_name'     => $hook_name,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);

		return true;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	/** Captures registered actions for unit tests. */
	function add_action( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) {
		return add_filter( $hook_name, $callback, $priority, $accepted_args );
	}
}

if ( ! function_exists( 'get_current_user_id' ) ) {
	/** @return int Current test user ID. */
	function get_current_user_id() {
		return $GLOBALS['ran_duplicate_detector_test_user_id'] ?? 1;
	}
}

if ( ! function_exists( 'wp_generate_password' ) ) {
	/** @return string Opaque, deterministic test token. */
	function wp_generate_password() {
		$GLOBALS['ran_duplicate_detector_test_token_count'] = ( $GLOBALS['ran_duplicate_detector_test_token_count'] ?? 0 ) + 1;

		return 'test-token-' . $GLOBALS['ran_duplicate_detector_test_token_count'];
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	/** @return bool Stores a test transient. */
	function set_transient( $key, $value ) {
		$GLOBALS['ran_duplicate_detector_test_transients'][ $key ] = $value;

		return true;
	}
}

if ( ! function_exists( 'get_transient' ) ) {
	/** @return mixed Reads a test transient. */
	function get_transient( $key ) {
		return $GLOBALS['ran_duplicate_detector_test_transients'][ $key ] ?? false;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	/** @return bool Deletes a test transient. */
	function delete_transient( $key ) {
		unset( $GLOBALS['ran_duplicate_detector_test_transients'][ $key ] );

		return true;
	}
}
// phpcs:enable
